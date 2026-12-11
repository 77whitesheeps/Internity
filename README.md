# Internity — Automated Internship & Capstone Tracking System (OJT Manager)

## Project Summary

Internity is a centralized web portal for tracking student OJT (On-the-Job Training). Student trainees clock in/out with server-verified timestamps, submit daily accomplishment logs, upload weekly PDF reports, submit milestones, and monitor live hour-completion progress. Faculty advisors and industry mentors manage placements and supervisor assignments, approve rendered hours, review logs and weekly PDFs, grade milestones with a weighted rubric, and filter students by automated risk status via AJAX tables.

Developed for **ICT 07: Web Design and Development (4BSCS)** — **Option C**, with two Honors / Extra Credit modules (**Automated PDF/CSV Reporting Engine** and **Web API Rate Limiting & Audit Logging Middleware**).

---

## File Structure

```
Internity/
│── backend/                 # Laravel 13 application (OOP PHP 8.x MVC)
│   ├── app/                 # Controllers, Models, Middleware, Requests, Services
│   ├── config/              # Settings, DB config, view path -> ../templates
│   ├── database/            # 3NF migrations, seeders, factories
│   ├── routes/              # Web & JSON API routes (web.php)
│   ├── storage/             # Logs & private PDF uploads (outside public/)
│   ├── public/index.php     # Front controller / web root
│   └── artisan              # Laravel CLI
│── static/                  # Static assets (served directly, no bundler)
│   ├── css/                 # Custom CSS overriding Bootstrap (app.css)
│   ├── js/                  # Vanilla ES6+ Fetch & Chart.js modules
│   └── vendor/              # Local copies: Bootstrap 5, Bootstrap Icons, Chart.js
│── templates/               # HTML5 responsive Blade layout templates
│── docs/                    # ERD diagram, SRS document, API spec
│── .env.example             # Environment template (no real secrets)
│── .gitignore               # Ignored files (vendor, .env, cache, etc.)
│── database_seed.sql        # Reference SQL seed data
└── README.md
```

---

## Libraries Used (Strict ICT 07 Approved Stack)

| Layer | Library / Framework | Version |
|-------|---------------------|---------|
| Backend | Laravel (OOP PHP 8.3+ MVC / Eloquent ORM) | 13.x |
| Backend (Extra Credit) | `barryvdh/laravel-dompdf` (PDF generation) | 3.1 |
| Database | MySQL | 8.x |
| Frontend UI | HTML5, CSS3, Bootstrap | 5.3.9 |
| Frontend Icons | Bootstrap Icons | 1.13.2 |
| Frontend Logic | Vanilla JavaScript (ES6+ Native Modules, Fetch API) | — |
| Data Visualization | Chart.js | 4.6.1 |

All frontend assets are stored locally in `static/vendor/` and loaded natively by the browser — **no Node.js, Vite, or frontend build step is required**, and the application runs completely offline.

---

## Setup

### Prerequisites

- PHP 8.3+ (extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `dom`, `curl`)
- Composer 2.x
- MySQL 8.x (e.g. XAMPP or Laragon)
- Git

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/77whitesheeps/Internity.git
cd Internity/backend

# 2. Install PHP dependencies
composer install

# 3. Create the environment file (backend/.env) and generate the app key
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate

# 4. Create a MySQL database named "internity", then update backend/.env:
#      - DB_USERNAME / DB_PASSWORD for your MySQL server
#      - INTERNITY_ADMIN_NAME / INTERNITY_ADMIN_EMAIL / INTERNITY_ADMIN_PASSWORD
#        (the initial administrator account created by the seeder)

# 5. Run migrations and seed roles, rubric criteria, admin, and local demo data
php artisan migrate --seed

# 6. Start the development server
php artisan serve
```

Open **http://127.0.0.1:8000** in your browser (automatically redirects to `/login`).

---

## Local Demo Credentials (`APP_ENV=local`)

| Role | Email | Password |
|------|-------|----------|
| Administrator | `INTERNITY_ADMIN_EMAIL` (from `backend/.env`) | `INTERNITY_ADMIN_PASSWORD` (from `backend/.env`) |
| Faculty Advisor | `faculty.test@usm.edu.ph` | `faculty123` |
| Industry Mentor | `mentor.test@company.com` | `mentor123` |
| Student Trainee | `student.test@usm.edu.ph` | `student123` |

---

## Key JSON / Async Endpoints

| Method | Endpoint | Role | Purpose |
|--------|----------|------|---------|
| `POST` | `/student/attendance/clock-in` | Student | Server-timestamped clock-in (prevents duplicates) |
| `POST` | `/student/attendance/clock-out` | Student | Server-calculated rendered minutes (`pending`) |
| `PATCH` | `/faculty/attendance/{session}/approve` | Faculty / Mentor | Transactional hour approval (audited) |
| `PATCH` | `/faculty/attendance/{session}/reject` | Faculty / Mentor | Reject with mandatory reason (audited) |
| `GET` | `/faculty/students/search` | Faculty / Mentor | AJAX search by name/number & status filter |
| `GET` | `/faculty/logs/search` | Faculty / Mentor | AJAX daily log filter (student, status, date) |
| `PATCH` | `/faculty/logs/{log}/review` | Faculty / Mentor | Approve or request revisions with feedback |
| `PATCH` | `/faculty/placements/{placement}/status` | Faculty | Inline AJAX placement status update |
| `GET` | `/faculty/risk-monitoring/data` | Faculty | AJAX risk classification filter (`low`/`moderate`/`high`/`critical`) |
| `GET` | `/api/dashboard/charts` | All authenticated | Role-aware JSON datasets for Chart.js |
| `GET` | `/reports/students/{student}/summary.pdf` | Owner / Supervisor / Admin | Dompdf OJT Progress & DTR PDF (Extra Credit) |
| `GET` | `/reports/attendance.csv`, `/reports/risk-summary.csv` | Supervisor / Admin | Streamed CSV exports (Extra Credit) |
