# Software Requirements Specification (SRS) — Internity

**Project:** Internity — Automated Internship & Capstone Tracking System (OJT Manager)  
**Course:** ICT 07: Web Design and Development (4BSCS Senior Project)  
**Selected Theme:** Option C + Honors / Extra Credit (2 Advanced Challenges)

---

## 1. Introduction

### 1.1 Purpose
Internity digitizes On-the-Job Training (OJT) monitoring for university computer science programs. It replaces paper Daily Time Records (DTRs), email-attached weekly reports, and manual spreadsheet tracking with a centralized, role-based, security-hardened web portal.

### 1.2 Scope
The platform supports four distinct user roles (**Student Trainee**, **Faculty Advisor**, **Industry Mentor**, and **Administrator**), automating hour aggregation, supervisor review workflows, milestone grading, rubric-based evaluations, rule-based risk monitoring, PDF/CSV reporting, and security audit logging.

### 1.3 Approved Technology Stack
- **Backend:** PHP 8.3+ / Laravel 13 (OOP MVC, Eloquent ORM, custom middleware)
- **Database:** MySQL 8 / MariaDB (3NF schema with FKs and indexes)
- **Frontend UI:** HTML5, CSS3, Bootstrap 5.3.9, Bootstrap Icons 1.13.2 (vendored locally in `static/vendor/`)
- **Frontend Logic:** Vanilla JavaScript (ES6+ Native Modules, Fetch API), Chart.js 4.6.1 (vendored locally)
- **Reporting Engine:** `barryvdh/laravel-dompdf` (PDF) + Laravel streamed CSV responses
- **Build Policy:** Zero Node.js, zero Vite, zero external CDN dependencies required for core styles/scripts (100% offline-capable).

---

## 2. User Roles & Permissions (RBAC)

| Role | Access Scope |
|---|---|
| **Student Trainee** (`student`) | Manage own profile, view own placement/supervisors, clock in/out, create/edit own daily logs, upload/replace own weekly PDFs, submit milestones, view grades/evaluations, export own OJT summary PDF. |
| **Faculty Advisor** (`faculty_advisor`) | Manage placements & supervisor assignments, search/filter assigned students via AJAX, approve/reject assigned students' attendance, review daily logs & weekly PDFs, create & grade milestones, submit weighted rubric evaluations, filter assigned students by risk status via AJAX, export Attendance/Risk CSVs & student PDFs. |
| **Industry Mentor** (`industry_mentor`) | View/search assigned interns (read-only on placements), approve/reject assigned interns' attendance, review daily logs & weekly PDFs, submit weighted rubric performance evaluations, export assigned Attendance CSV & intern PDFs. |
| **Administrator** (`administrator`) | View system-wide KPIs & Chart.js analytics, inspect automated security audit logs, download system-wide Attendance/Risk CSVs and any student PDF summary. |

Unauthorized role access strictly returns **HTTP 403 Forbidden** via `App\Http\Middleware\RoleMiddleware`. Unauthenticated users are redirected to `/login` (or receive **HTTP 401** on JSON endpoints).

---

## 3. Functional Requirements

### 3.1 Authentication & Account Lifecycle
- **FR-01:** Users sign in with email and salted bcrypt-hashed password; login regenerates the session ID and redirects based on `User::dashboardRoute()`.
- **FR-02:** Students self-register with an institutional `@usm.edu.ph` email; `User` and `StudentProfile` are created atomically in a database transaction.
- **FR-03:** Password reset flow supports tokenized recovery with normalized emails and throttled POST requests.
- **FR-04:** Logout invalidates the session and rotates the CSRF token.

### 3.2 Student Trainee Modules (Option C — Role 1)
- **FR-05 (Profile & Placement):** View and update personal details (`name`, `contact_number`, `program`, `year_level`); view assigned company, dates, required hours, Faculty Advisor, and Industry Mentor.
- **FR-06 (Attendance & Time Tracking):** Clock in and clock out asynchronously via `fetch()`. Timestamps and `rendered_minutes` are computed strictly on the backend. Duplicate/overlapping active sessions are blocked (`409 Conflict`). Completed sessions enter `pending` status.
- **FR-07 (Daily Accomplishment Logs):** Create daily logs (one per date per placement) as `draft` or `submitted`. Logs remain editable only while `draft` or `revision_requested`; drafts may be deleted.
- **FR-08 (Weekly PDF Report Submission):** Upload weekly PDF reports validated for MIME type (`application/pdf`), `.pdf` extension, and 5 MB max size. Stored in private storage (`storage/app/private/`) with randomized UUID filenames. Replaceable when `revision_requested` or `rejected`.
- **FR-09 (OJT Progress Monitoring):** Live completion percentage, approved hours, pending hours, remaining hours, and weekly Chart.js visualization fed asynchronously from `/api/dashboard/charts`. Only `approved` attendance sessions count toward official OJT totals.
- **FR-10 (Milestones & Evaluations):** View milestone deadlines, submit notes + optional PDF attachments, and view milestone grades and rubric-weighted evaluation scores.

### 3.3 Faculty Advisor & Industry Mentor Modules (Option C — Role 2)
- **FR-11 (Student Management & Assignment):** View assigned students/interns strictly scoped via `supervisor_assignments`. Search by name or student number and filter by placement status via AJAX. Faculty Advisors can create placements (with existing or inline new companies), toggle placement status via AJAX, and transactionally assign/reassign Faculty Advisors and Industry Mentors with role validation.
- **FR-12 (Attendance Review & Approval):** View assigned students' attendance sessions. Transactionally approve (`status = approved`) or reject (`status = rejected` with mandatory rejection reason) via AJAX. Supervisors receive `403` for unassigned students.
- **FR-13 (Daily Log Review):** Filter daily logs via AJAX by student, status, and date. Inspect full log entries in a Bootstrap modal and approve or request revisions with written feedback.
- **FR-14 (Weekly Report Review):** Preview/download uploaded PDFs through the shared authorized controller and approve, request revisions, or reject with comments.
- **FR-15 (Milestone & Rubric Evaluation Management):** Faculty Advisors create milestones and grade submissions; both Faculty Advisors and Industry Mentors score assigned students across 5 weighted rubric criteria totaling 100% (`Technical Skills 30%`, `Work Quality 25%`, `Communication 20%`, `Professionalism 15%`, `Initiative 10%`).
- **FR-16 (Student Risk Monitoring):** Automated rule engine (`StudentRiskService`) evaluates schedule pace (`approved_hours` vs. `expected_hours`), missing weekly reports, overdue milestones, incomplete logs, and inactivity to classify students into `Low`, `Moderate`, `High`, or `Critical` risk with explicit reasons, filterable via AJAX table.
- **FR-17 (Dashboard & Analytics):** Role-aware dashboards display live KPIs and interactive Chart.js charts (weekly approved hours + risk/completion/role distribution).

### 3.4 Honors & Extra Credit Modules (+10 Points)
- **FR-18 (Automated PDF / CSV Reporting Engine):** Dynamically generate downloadable Student OJT Progress & Attendance PDFs (`barryvdh/laravel-dompdf`) and streamed Attendance / Risk Summary CSV files, authorized by role.
- **FR-19 (Web API Rate Limiting & Audit Logging Middleware):** Throttle authentication (`5–10 req/min`) and JSON API/report endpoints (`internity-api` limiter, default `60 req/min` per user/IP). Automatically log sensitive actions (approvals, rejections, grading, assignments, exports) with actor, IP, user agent, route, and timestamp to `audit_logs`, viewable by Administrators.

---

## 4. Non-Functional Requirements

- **NFR-01 (Security):**
  - *SQL Injection:* Strict Eloquent ORM / PDO prepared statements; zero raw SQL string concatenation.
  - *XSS:* Blade `{{ }}` auto-escaping across all templates; `escapeHtml()` helper / `textContent` for every JS DOM injection.
  - *CSRF:* `@csrf` on all HTML forms; `<meta name="csrf-token">` + `X-CSRF-TOKEN` header on all mutating `fetch()` calls.
  - *Password Hashing:* Salted bcrypt (`BCRYPT_ROUNDS=12`).
  - *Path Traversal & Private Storage:* Uploaded PDFs live outside `public/`; `StaticAssetController` validates canonical `realpath()` inside `static/`.
  - *Secrets Isolation:* All credentials kept in gitignored `backend/.env`.
- **NFR-02 (Responsiveness):** Bootstrap 5 mobile-first grid adapting cleanly across Desktop (`1200px+`), Tablet (`768px`), and Mobile (`375px`) viewports without horizontal page scrollbars, with dark-mode toggle persisted in `localStorage`.
- **NFR-03 (Dual Validation):** HTML5/JS client-side validation paired with Laravel server-side `FormRequest` / controller validation.
- **NFR-04 (Testability):** Automated PHPUnit feature tests covering auth, RBAC, static asset serving, student workflows, supervisor approvals, risk monitoring, Chart.js endpoints, PDF/CSV exports, and audit logging.
