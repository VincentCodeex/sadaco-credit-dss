# SADACO QA Test Cases & Objective 8 Evaluation Matrix

## 1. Automated Verification Summary
- **Laravel PHPUnit Suite:** `21 passed, 0 failed` (`303 assertions`) — `php artisan test --compact`
- **Python FastAPI `pytest` Suite:** `4 passed, 0 failed` — `python -m pytest tests -v`
- **Code Style (`Laravel Pint`):** `passed`
- **Frontend Production Bundle (`Vite`):** `passed`

---

## 2. Functional, Integration & Security Test Cases

| TC ID | Category | Test Case Description | Automated Test Reference | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-01** | Schema & Seeders | All 35 SADACO & Laravel tables migrate cleanly; default seeders are idempotent and seed zero fake transactions. | `Phase3DatabaseSchemaTest` | PASS |
| **TC-02** | Domain Models | All 33 Eloquent models, Enum casts, and foreign key relationships persist and resolve accurately. | `Phase3DatabaseSchemaTest` | PASS |
| **TC-03** | Public Landing | Landing page displays live active loan products (Microfinance, Agricultural, RELOD) and all 5 facilities. | `Phase4WebPortalsAndAuthTest` | PASS |
| **TC-04** | Non-Member Onboarding | Non-Member registration requires RA 10173 privacy consent, creates `pending` user, blocks portal access until Admin approves, and displays `/registration-status`. | `Phase4WebPortalsAndAuthTest`, `Phase8And9SecurityQaTest` | PASS |
| **TC-05** | Auth & Rate Limiting | Login redirects all 5 roles to their respective portals, logs `auth.login`, and rate-limits after 5 failed attempts. | `Phase4WebPortalsAndAuthTest` | PASS |
| **TC-06** | Server-Side RBAC | Every role gets `200 OK` on its own portal routes and `403 Forbidden` on every other role's portal. | `Phase4WebPortalsAndAuthTest` | PASS |
| **TC-07** | Super Admin Config | Super Admin creates accounts, edits membership fee, updates loan product rates/methods, and edits facility rates with audit logs. | `Phase5WorkflowsAndApiTest` | PASS |
| **TC-08** | Membership & PMES | Full flow: Non-Member approval → Membership app + private doc upload → missing-item notice → PMES scheduling & attendance → payment verification → Member upgrade. | `Phase5WorkflowsAndApiTest` | PASS |
| **TC-09** | e-Passbook & Share Cert | Manual CBU/share/savings posting updates balances atomically; fully paid annual share pledge generates downloadable Share Certificate PDF. | `Phase5WorkflowsAndApiTest` | PASS |
| **TC-10** | Lending & Demand Letters | Outside loan requires commitment form; Admin verifies & decides; deductions & schedule computed; disbursement credits CBU retention; late penalty & 1st Demand Letter PDF generated; full payoff advances loan cycle. | `Phase5WorkflowsAndApiTest` | PASS |
| **TC-11** | Facilities & Operators | Role-based pricing (Member vs Non-Member), daily capacity conflict prevention, Admin approval/payment/dispatch, Operator status & output recording, maintenance reporting & resolution. | `Phase5WorkflowsAndApiTest` | PASS |
| **TC-12** | Livelihood Reward | Algorithm identifies eligible Members against configurable criteria (advisory only); Admin submits final approval. | `Phase5WorkflowsAndApiTest` | PASS |
| **TC-13** | Sanctum API Sync | API blocks Super Admin/Admin login (`403`), issues Bearer tokens for Member/Non-Member/Operator, and syncs live transactions with Web via shared MySQL. | `Phase5WorkflowsAndApiTest` | PASS |
| **TC-14** | ML Security & Policy Math | FastAPI rejects missing/invalid `X-Internal-API-Key` (`401`); policy limit combines risk tier, CBU multiplier, and cycle cap. | `sadaco-ml/tests/test_ml_service.py` | PASS |
| **TC-15** | ML Part A & Part B | SMOTE + CV-tuned XGBoost + Logistic Regression baseline metrics + Global & Local TreeSHAP returned accurately; `advisory_only: true` enforced. | `sadaco-ml/tests/test_ml_service.py` | PASS |
| **TC-16** | Laravel ↔ FastAPI & SHAP UI | Admin runs XGBoost + SHAP assessment, loan is NEVER auto-approved, SHAP diverging chart renders on Admin & Super Admin dashboards. | `Phase7DssIntegrationTest` | PASS |
| **TC-17** | FastAPI-Down Resilience | When FastAPI is unreachable, Laravel catches `DssUnavailableException`, flashes a clear error banner, and never crashes. | `Phase7DssIntegrationTest` | PASS |
| **TC-18** | CSV Upload Retraining | Super Admin downloads CSV template, uploads historical CSV, persists active `MlModelRun`, and views updated metrics/Global SHAP; Admin & Member blocked (`403`). | `Phase7DssIntegrationTest` | PASS |
| **TC-19** | Security & IDOR Defense | HTTP security headers present; cross-user file downloads, foreign membership doc uploads, and cross-operator job updates return `403`; `.php` uploads rejected; SQLi search payloads neutralized. | `Phase8And9SecurityQaTest` | PASS |

---

## 3. Objective 8.1 & 8.2 Capstone Evaluation Worksheets (For Field Testing with SADACO Personnel)

### A. ISO/IEC 25010 Software Quality Checklist (Objective 8.1)
Evaluate with Super Admin, Admin, Member, Non-Member, and Machine Operator respondents on a 5-point Likert scale across:
1. Functional Suitability
2. Performance Efficiency
3. Compatibility
4. Usability (including SHAP explanation clarity & usefulness — Objective 8.4)
5. Reliability
6. Security
7. Maintainability
8. Portability

### B. Manual vs. Developed System Comparison Worksheet (Objective 8.2)

| Operational Metric | Manual SADACO Process (Baseline) | Developed System (Measured) | Improvement (%) |
| :--- | :---: | :---: | :---: |
| Record Retrieval Time | *(record baseline seconds/minutes)* | *(record system seconds)* | *(compute)* |
| Loan Application Processing Time | *(record baseline)* | *(record system)* | *(compute)* |
| Record Accuracy (%) | *(record baseline)* | *(record system)* | *(compute)* |
| Record Completeness (%) | *(record baseline)* | *(record system)* | *(compute)* |
| Report Generation Time | *(record baseline)* | *(record system)* | *(compute)* |
