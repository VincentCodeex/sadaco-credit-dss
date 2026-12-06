# SADACO System Documentation & Objective 8 Evaluation Report

**Project Title:** An Integrated Web and Mobile Credit Decision Support System for SADACO Using XGBoost Risk Prediction and SHAP Explanations  
**Beneficiary:** San Agustin DAVSUR Agriculture Cooperative (SADACO), Digos City, Davao del Sur  
**Proponents:** Micko James A. Amolo & Vincent Anthony P. Dela Cruz (DSSC – CIDS)

---

## 1. System Architecture Overview

The SADACO platform consists of three decoupled layers sharing a single authoritative MySQL 8.0 database (`sadaco_db`):

1. **Web Application & REST API (`sadaco-web`, Laravel 13.45 / PHP 8.4 / Livewire 4.4 / Tailwind CSS 4):**
   - Hosts 5 role-based web portals (**Super Admin, Admin, Member, Non-Member, Machine Operator**).
   - Provides a versioned **Laravel Sanctum REST API (`/api/v1/*`)** for Member, Non-Member, and Machine Operator mobile synchronization (strictly rejecting Super Admin & Admin mobile login with HTTP `403`).
   - Renders printable DomPDF documents (**Share Certificates**, **1st/2nd/3rd Demand Letters**) using the official SADACO seal (`public/images/sadaco-logo.jpg`).
2. **Internal Machine Learning Microservice (`sadaco-ml`, Python 3.12 / FastAPI 0.115 / XGBoost 2.1 / SHAP 0.46):**
   - Binds strictly to `127.0.0.1:8001` (internal network only) and enforces `X-Internal-API-Key` header authentication on `/predict`, `/retrain`, and `/metrics`.
   - Implements **Part A** (preprocessing, imputation, encoding, stratified split, SMOTE on training split, `StratifiedKFold` CV-tuned XGBoost, Logistic Regression baseline, global TreeSHAP) and **Part B** (real-time `/predict` returning default probability, risk tier, configurable policy-based recommended loan limit, and per-borrower SHAP contributions).
3. **Centralized MySQL 8.0 Database (`sadaco_db`):**
   - 35 normalized tables across 6 ordered domain migrations covering users/RBAC, configurable policies, audit trails, membership/PMES, e-Passbook, lending/DSS/repayments/demand letters, Pre- & Post-Harvest facilities/operators, and Livelihood Rewards.

---

## 2. Hard Rules & Scope Compliance Matrix

| Concept Paper Constraint | Implementation Proof |
| :--- | :--- |
| **DSS never auto-approves or auto-rejects loans** | `DssClientService::assessLoanApplication()` only sets status to `assessed`; Admin explicitly submits final approval/rejection via `AdminLoanController::decideApplication()`. |
| **SHAP only explains factors** | Per-borrower `<x-shap-local-chart>` and global `<x-shap-global-chart>` display transparent log-odds contributions alongside advisory notice; never drives automated decisions. |
| **Livelihood Reward Algorithm is advisory only** | `LivelihoodRewardService` flags candidates as `identified`; Admin records final cooperative approval/deferral/rejection in `AdminLivelihoodController::reviewCandidate()`. |
| **No online banking / e-wallet integration** | All membership fees, share capital, passbook deposits/withdrawals, disbursements, repayments, and facility fees are recorded manually with Official Receipt (`OR#`) numbers. |
| **Configurable policies (not hardcoded)** | All membership fees, share par value, loan product rates/deductions/penalties/limits, facility rates/capacities, and livelihood criteria live in MySQL and are editable by Super Admin. |
| **No Super Admin / Admin mobile access** | `AuthApiController::login()` enforces `$user->role->canAccessMobile()` and returns `403 Forbidden` for Super Admin and Admin. |

---

## 3. Specific Objectives Traceability (Objectives 1–8)

- **Objective 1 (Super Admin):** `SuperAdminPortalController`, `SuperAdminActionController`, `DssController` — user/role/status CRUD, dynamic policy configuration, DSS & SHAP oversight, CSV/DB/Dev model retraining, Livelihood Reward configuration, analytics, and immutable audit trails.
- **Objective 2 (Admin):** `AdminPortalController`, `AdminMembershipController`, `AdminLoanController`, `AdminFacilityController`, `AdminLivelihoodController`, `DssController` — Non-Member approvals, Membership review/missing notices, PMES schedules & attendance, Member upgrade, e-Passbook ledger, Annual Share Pledges & Share Certificate PDFs, Loan verification/outside loans/commitments, XGBoost+SHAP review, loan calculations, disbursements, repayments, penalties, 1st/2nd/3rd Demand Letter PDFs, Facility approvals/payments/operator dispatch, Livelihood Reward review, and Reports.
- **Objective 3 (Member):** `MemberPortalController`, `MemberLoanController`, `FacilityBookingController`, `MemberProfileController` — profile, membership/PMES/pledge status, e-Passbook, Microfinance/Agricultural/RELOD applications with private uploads/outside loans/commitment form, repayment schedules & penalties, facility bookings, current loan limit, Livelihood Reward status, and in-app notifications.
- **Objective 4 (Non-Member):** `AuthController`, `NonMemberPortalController`, `NonMemberActionController`, `FacilityBookingController` — registration & status tracker, booking all 5 facilities, membership application + private doc uploads + PMES schedules.
- **Objective 5 (Machine Operator):** `OperatorPortalController`, `OperatorActionController` — assigned machinery/schedules/locations/client names, job status progression (`Scheduled` → `In Progress` → `Completed`), work outputs (`hectares_tilled`, `sacks_threshed`, `sacks_sun_dried`, `kg_rice_milled`, `trips_completed`), job history, and maintenance reporting.
- **Objective 6 (Lending DSS):** `sadaco-ml/` (Part A + Part B) + `DssClientService` + `<x-shap-local-chart>` / `<x-shap-global-chart>`.
- **Objective 7 (Mobile Backend Sync):** `/api/v1/*` Sanctum REST API sharing identical services, policies, and MySQL database. *(Native Flutter Android UI deferred per Option A selection; backend API is live and tested.)*
- **Objective 8 (System Evaluation):** Automated PHPUnit & pytest verification + Section 5 below + `docs/TEST_CASES.md`.

---

## 4. Security Architecture

- **Authentication & Rate Limiting:** Bcrypt password hashing, session regeneration on login, CSRF tokens, rate limiting on web login/register (`RateLimiter` + `throttle`) and Sanctum API routes.
- **Server-Side RBAC & IDOR Prevention:** `EnsureUserHasRole`, `EnsureAccountIsActive`, ownership verification in `PrivateFileController`, `OperatorActionController`, and `NonMemberActionController`.
- **Private Document Storage:** All uploaded IDs, collaterals, commitment forms, Share Certificates, and Demand Letters are stored in `storage/app/private` (`local` disk) and streamed exclusively via authenticated `/files/*` routes.
- **HTTP Security Headers:** `SecurityHeadersMiddleware` sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, and `Permissions-Policy`.
- **Data Privacy (RA 10173):** Explicit consent required during registration; immutable `audit_logs` track authentication, approvals, lending decisions, financial postings, configuration changes, and model retraining.

---

## 5. Objective 8.3 — Model Evaluation Results (Development Baseline)

> **IMPORTANT DISCLOSURE:** The metrics below were generated on the clearly labeled **development-only synthetic dataset (`synthetic_dev`, 600 records: 480 train / 120 test, SMOTE applied on training split)** to validate the ML pipeline prior to receiving SADACO's real historical loan dataset. **Do NOT present synthetic metrics as real SADACO empirical findings.** Once SADACO provides its historical CSV, upload it via **Super Admin → Lending DSS & SHAP → Train on Real SADACO CSV** and replace this table with the real `sadaco_historical` run metrics.

### Model Comparison on Held-Out Test Set (`xgb-dev-20261203075937`, `synthetic_dev`)

| Model | Accuracy | Precision | Recall | F1-Score | ROC-AUC |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **XGBoost (StratifiedKFold CV-Tuned)** | `0.9583` | `0.9000` | `0.6923` | `0.7826` | `0.9626` |
| **Logistic Regression (Baseline)** | `0.9500` | `0.7333` | `0.8462` | `0.7857` | `0.9698` |

### Global SHAP Feature Importance Ranking (`synthetic_dev`)

| Rank | Cooperative Feature | Mean \|SHAP\| |
| :---: | :--- | :---: |
| 1 | Past Late Payments (`past_late_payments`) | `1.8371` |
| 2 | Monthly Income (`monthly_income`) | `1.1487` |
| 3 | Debt-to-Income Ratio (`debt_to_income_ratio`) | `1.1071` |
| 4 | Requested Loan Amount (`requested_amount`) | `1.0896` |
| 5 | Land Tenure (`land_tenure`) | `1.0356` |
| 6 | Completed Past Loans (`past_completed_loans`) | `0.9811` |
| 7 | Capital Build-Up / CBU (`cbu_balance`) | `0.6894` |
| 8 | Declared Outside Loans (`outside_loans_balance`) | `0.6405` |
| 9 | Savings Balance (`savings_balance`) | `0.3810` |
| 10 | Loan Cycle (`loan_cycle`) | `0.3407` |
