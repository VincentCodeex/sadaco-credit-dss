# SADACO Credit DSS & Facilities System — User Manual

## 1. Signing In (All 5 User Levels)
1. Open the web application at `http://127.0.0.1:8000` (or your deployed SADACO domain).
2. Click **Sign In to Portal** (`/login`) and enter your registered email and password.
3. The system automatically redirects you to your authorized role portal:
   - **Super Admin:** `/super-admin/dashboard`
   - **Admin:** `/admin/dashboard`
   - **Member:** `/member/dashboard`
   - **Non-Member:** `/non-member/dashboard` *(or `/registration-status` while awaiting approval)*
   - **Machine Operator:** `/operator/dashboard`

**Default Seeded Accounts (Change passwords immediately in production):**
- **Super Admin:** `superadmin@sadaco.coop` / `Sadaco@2026!`
- **Admin:** `admin@sadaco.coop` / `Sadaco@2026!`

---

## 2. Super Admin Guide
- **User Accounts & Roles (`/super-admin/users`):** Create accounts for Admins, Machine Operators, Members, or additional Super Admins; search/filter users; update roles, suspend/activate accounts, or reset passwords.
- **System Configuration (`/super-admin/config`):**
  - Edit membership fee, initial share capital, par value per share, annual share pledge minimum, required document checklist, demand letter day thresholds, and DSS probability cutoffs.
  - Configure all 3 loan products (**Microfinance, Agricultural, RELOD**): interest rate & method (diminishing/flat), processing fee, insurance, retention, late penalty rate & grace days, amount/term ranges, CBU multiplier, and collateral threshold.
  - Configure all 5 facilities (**Tiller, Bao-bao, Thresher, Rice Mill, Traditional Sun-Drying Floor**): Member rate, Non-Member rate, daily capacity, operator requirement, and availability status.
- **Lending DSS & SHAP Oversight (`/super-admin/dss`):**
  - Check live FastAPI ML service connectivity.
  - Click **Download Template** to obtain `sadaco_historical_template.csv`, fill in real SADACO historical borrower/repayment records, and click **Upload CSV & Train XGBoost** to train the production model (`sadaco_historical`).
  - Once at least 30 completed/defaulted loans accumulate in MySQL, click **Retrain from SADACO Database** to retrain directly from live cooperative records.
  - Review the **XGBoost vs. Logistic Regression** evaluation table, **Global SHAP Feature Importance** chart, and individual borrower SHAP explanations.
- **Livelihood Reward Config (`/super-admin/livelihood`):** Adjust eligibility rules (tenure, CBU, share capital, completed loans, max overdue installments) and trigger evaluation runs.
- **Financial Audit Trails (`/super-admin/audit`):** Search and inspect immutable logs of logins, approvals, loan decisions, financial postings, configuration changes, and model retraining.

---

## 3. Admin Guide
- **Non-Member Approvals (`/admin/registrations`):** Review pending Non-Member signups; click **Approve & Activate** or enter a reason and click **Reject**.
- **Membership & PMES (`/admin/membership`):**
  1. Create a PMES seminar schedule.
  2. Review each applicant's uploaded documents; if incomplete, enter missing items and click **Notify Missing**.
  3. Assign applicant to a PMES schedule, then record attendance (`Present`/`Absent`).
  4. Enter manual Membership Fee, Initial Share Capital, and `OR#` and click **Verify Payment**.
  5. Click **Approve & Upgrade Account to Member** to create their Member profile and initial e-Passbook entry.
- **Members & e-Passbooks (`/admin/members`):** Post manual Share Capital, CBU, and Savings deposits/withdrawals (`OR#`); manage Annual Share Pledges; click **Generate Share Certificate** on fully paid pledges to download the official PDF.
- **Loan Processing, Credit DSS & Demand Letters (`/admin/loans`):**
  1. Inspect uploaded documents, collateral declarations, declared outside loans, and commitment/undertaking form.
  2. Enter verified monthly income & liabilities and click **Mark Verified**.
  3. Click **Run XGBoost + SHAP** to generate risk level, default probability, recommended loan limit, and the **Per-Borrower SHAP Chart** *(red bars = factors increasing risk; green bars = factors lowering risk)*.
  4. Review the DSS output together with the documents and submit the **Admin Final Decision** (Approve or Reject).
  5. On approved loans, click **Record Manual Disbursement & Generate Schedule**, post monthly repayments (`OR#`), apply late penalties on overdue installments, and generate **1st, 2nd, or 3rd Demand Letter PDFs**.
- **Facilities & Operators (`/admin/facilities`):** Approve/reject facility bookings, record manual fee payments (`OR#`), assign Machine Operators to job orders, and resolve reported maintenance issues.
- **Livelihood Rewards (`/admin/livelihood`):** Click **Identify Eligible Members**, review each candidate's score/criteria, and record SADACO's final decision (`Approved`, `Deferred`, `Rejected`).

---

## 4. Member Guide
- **Dashboard & e-Passbook (`/member/dashboard`, `/member/passbook`):** Check real-time Share Capital, CBU, Savings balances, transaction history, current loan limit, loan cycle, and Livelihood Reward eligibility.
- **My Loans (`/member/loans`):** Apply for Microfinance, Agricultural, or RELOD loans; upload supporting/collateral documents; declare outside loans and attach the required Commitment/Undertaking Form; track approval decisions, net proceeds, deductions, schedules, and penalties.
- **Facility Bookings (`/member/facilities`):** Book any available Pre- or Post-Harvest facility at Member rates and track schedule, fees, and payment status.
- **Membership & Profile (`/member/membership`, `/member/profile`):** View Member Code, Annual Share Pledges, Share Certificates, update personal/farm profile, and read in-app notifications.

---

## 5. Non-Member Guide
1. Click **Register as Non-Member** (`/register`), complete personal details, accept the RA 10173 Data Privacy notice, and submit.
2. Track approval at `/registration-status`.
3. Once approved by Admin, sign in to book Pre- and Post-Harvest facilities (`/non-member/facilities`) at Non-Member rates or submit a Membership Application with required documents (`/non-member/membership`) and view upcoming PMES schedules.

---

## 6. Machine Operator Guide
- **Assigned Jobs (`/operator/jobs`):** View assigned machinery, schedule date, operating location, and client name; update job status (`Scheduled` → `In Progress` → `Completed`); record completed field outputs (`hectares tilled`, `sacks threshed`, `sacks sun-dried`, `kilograms milled`, `trips completed`).
- **Job History (`/operator/history`):** Review completed job orders and logged outputs.
- **Maintenance Reports (`/operator/maintenance`):** Report mechanical or facility maintenance needs (Low / Medium / High / Critical) directly to SADACO Admin.
