# SADACO Developer & Deployment Guide

## 1. Repository & Directory Structure
```text
sadacoS/
├── app/                     # Laravel 13 backend (Enums, Models, Controllers, Services, Middleware, Notifications)
├── config/sadaco.php        # Cooperative branding, private uploads, internal ML service config
├── database/                # 6 ordered domain migrations + idempotent default policy seeders
├── resources/views/         # Tailwind CSS 4 + Livewire 4 role portals, SHAP components, DomPDF templates
├── routes/web.php           # Server-side RBAC Web portal routes
├── routes/api.php           # Sanctum REST API v1 (/api/v1/*) ready for Flutter Android sync
├── tests/Feature/           # 21 PHPUnit feature/security/integration tests (303 assertions)
├── docs/                    # Capstone System Documentation, User Manual, Deployment Guide, Test Cases
└── sadaco-ml/               # Python 3.12 FastAPI + XGBoost + SHAP internal microservice + pytest suite
```

---

## 2. Local Development Startup (Windows)

### Prerequisites
- PHP `8.4+`, Composer `2.10+`, Node.js `20+`, MySQL `8.0+`, Python `3.12`.

### One-Time Setup
```powershell
# 1. Laravel dependencies, env, database & frontend build
composer install
npm install
npm run build
php artisan key:generate
# Ensure DB_DATABASE=sadaco_db and DB_PASSWORD are set in .env
php artisan migrate --seed

# 2. Python FastAPI ML Service setup
cd sadaco-ml
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
# Optional dev-only baseline artifact (or pass --csv path\to\sadaco_historical.csv):
.\.venv\Scripts\python.exe -m app.train_cli --synthetic-dev --samples 600
```

### Running Both Services Locally
- **Terminal 1 (Internal FastAPI ML Service):**
  ```powershell
  cd sadaco-ml
  .\.venv\Scripts\python.exe -m uvicorn app.main:app --host 127.0.0.1 --port 8001
  ```
- **Terminal 2 (Laravel Web & API Server):**
  ```powershell
  php artisan serve
  ```

### Running All Automated Verification Suites
```powershell
# Laravel code style & PHPUnit suite
vendor/bin/pint --format agent
php artisan test --compact

# Python FastAPI pytest suite
cd sadaco-ml
.\.venv\Scripts\python.exe -m pytest tests -v
```

---

## 3. Production Deployment Guide (Ubuntu 24.04 VPS + Nginx + systemd)

### 3.1 Security & Network Isolation Checklist
- Set `APP_ENV=production`, `APP_DEBUG=false`, strong `APP_KEY`, strong MySQL password, and a random 64-char `ML_SERVICE_API_KEY` matching in BOTH `.env` and `sadaco-ml/.env`.
- **Never expose port `8001` publicly.** Bind Uvicorn strictly to `127.0.0.1:8001` and block port `8001` in UFW (`ufw allow 80,443/tcp`).
- Serve Laravel strictly over HTTPS (Let's Encrypt Certbot) and set `SESSION_SECURE_COOKIE=true`.

### 3.2 Laravel Production Optimization
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 3.3 Internal FastAPI `systemd` Unit (`/etc/systemd/system/sadaco-ml.service`)
```ini
[Unit]
Description=SADACO Internal FastAPI XGBoost + SHAP Service
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/sadaco/sadaco-ml
EnvironmentFile=/var/www/sadaco/sadaco-ml/.env
ExecStart=/var/www/sadaco/sadaco-ml/.venv/bin/uvicorn app.main:app --host 127.0.0.1 --port 8001 --workers 2
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

---

## 4. Sanctum REST API v1 Reference (Mobile Sync Ready)
- `GET /api/v1/health` — API health check
- `POST /api/v1/auth/register` — Non-Member registration (`pending`)
- `POST /api/v1/auth/login` — Token login (**Member, Non-Member, Machine Operator only**; returns `403` for Admin/Super Admin)
- `GET /api/v1/auth/me` | `POST /api/v1/auth/logout`
- **Member:** `GET /api/v1/member/dashboard`, `GET /api/v1/member/passbook`, `GET|POST /api/v1/member/loans`, `GET /api/v1/member/facilities`, `POST /api/v1/member/bookings`, `GET /api/v1/member/notifications`, `POST /api/v1/member/notifications/{id}/read`
- **Non-Member:** `GET /api/v1/non-member/status`, `GET /api/v1/non-member/facilities`, `POST /api/v1/non-member/bookings`, `GET|POST /api/v1/non-member/membership`
- **Operator:** `GET /api/v1/operator/jobs`, `PATCH /api/v1/operator/jobs/{jobOrder}/status`, `POST /api/v1/operator/jobs/{jobOrder}/outputs`, `GET /api/v1/operator/history`, `POST /api/v1/operator/maintenance`
