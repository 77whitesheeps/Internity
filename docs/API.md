# REST / JSON & Reporting API Specification — Internity

All authenticated endpoints use Laravel session cookies (`credentials: 'same-origin'`). Every state-changing `POST`, `PUT`, `PATCH`, or `DELETE` request **must** include:

- `X-CSRF-TOKEN: <token from meta[name="csrf-token"]>`
- `Accept: application/json`
- `X-Requested-With: XMLHttpRequest`

The shared ES6 helper `apiFetch()` in `static/js/app.js` attaches these headers automatically.

---

## Standard HTTP Status Codes

| Code | Meaning |
|---|---|
| `200 OK` | Request succeeded |
| `201 Created` | New resource created (e.g., clock-in session, daily log) |
| `401 Unauthorized` | Session missing or expired |
| `403 Forbidden` | Authenticated user lacks required role or is not assigned to the target student |
| `404 Not Found` | Target record or file does not exist |
| `409 Conflict` | Business-rule conflict (e.g., duplicate active clock-in session) |
| `419 Page Expired` | Missing or invalid CSRF token |
| `422 Unprocessable Entity` | Validation error (`{ "message": "...", "errors": { "field": ["..."] } }`) |
| `429 Too Many Requests` | Rate limit exceeded (`throttle` / `internity-api` limiter) |

---

## 1. Dashboard Analytics (Chart.js)

### `GET /api/dashboard/charts`
- **Roles:** All authenticated roles (`student`, `faculty_advisor`, `industry_mentor`, `administrator`)
- **Middleware:** `auth`, `throttle:internity-api`
- **Response (`200 OK` — Student example):**
```json
{
  "role": "student",
  "weekly_hours": {
    "labels": ["Nov 02", "Nov 09", "Nov 16", "Nov 23", "Nov 30", "Dec 07"],
    "hours": [0, 0, 16, 16, 8, 12]
  },
  "completion": {
    "approved": 52,
    "pending": 7.5,
    "remaining": 434
  }
}
```
- **Faculty / Mentor response** includes `weekly_hours` and `risk_distribution` (`Low Risk`, `Moderate Risk`, `High Risk`, `Critical`).
- **Administrator response** includes `weekly_hours` and `users_by_role`.

---

## 2. Student Trainee Endpoints (`role:student`)

### `POST /student/attendance/clock-in`
- **Middleware:** `auth`, `role:student`, `throttle:internity-api`
- **Behavior:** Starts a new `active` session with server `now()`. Returns `409` if an active session already exists, or `422` if no active placement exists.
- **Response (`201 Created`):**
```json
{
  "message": "Clocked in successfully.",
  "session": {
    "id": 12,
    "clock_in": "Dec 11, 2026 08:00 AM",
    "clock_in_iso": "2026-12-11T08:00:00+08:00",
    "status": "active"
  }
}
```

### `POST /student/attendance/clock-out`
- **Middleware:** `auth`, `role:student`, `throttle:internity-api`
- **Behavior:** Closes active session with server `now()`, calculates `rendered_minutes` on the backend, and sets status to `pending`. Returns `409` if no active session exists.
- **Response (`200 OK`):**
```json
{
  "message": "Clocked out successfully. Session submitted for supervisor approval.",
  "session": {
    "id": 12,
    "clock_in": "Dec 11, 2026 08:00 AM",
    "clock_out": "Dec 11, 2026 04:30 PM",
    "rendered_minutes": 510,
    "formatted_duration": "8h 30m",
    "status": "pending"
  }
}
```

### `POST /student/logs`, `PUT /student/logs/{log}`, `DELETE /student/logs/{log}`
- Supports both standard HTML form posts and JSON AJAX requests (`Accept: application/json`).
- **Fields:** `log_date` (unique per placement), `tasks_completed` (min 10 chars), `challenges` (optional), `learnings` (optional), `submit_action` (`draft` | `submit`).
- Editing is restricted to `draft` or `revision_requested` (`403` otherwise); deleting is restricted to `draft`.

### `POST /student/reports` & `POST /student/reports/{report}/replace`
- **Content-Type:** `multipart/form-data`
- **Fields:** `week_number` (`1..52`), `reporting_period_start`, `reporting_period_end`, `report_file` (`application/pdf`, `.pdf`, max 5 MB).
- Stored privately under `storage/app/private/weekly_reports/{student_id}/{uuid}.pdf`.

---

## 3. Faculty Advisor & Industry Mentor Endpoints

*(Replace `/faculty/...` with `/mentor/...` where Industry Mentors have access.)*

### `GET /faculty/students/search` & `GET /mentor/interns/search`
- **Query Params:** `search` (student name or student number), `status` (`pending` | `active` | `completed` | `cancelled`)
- **Middleware:** `auth`, `role`, `throttle:internity-api`
- **Response (`200 OK`):**
```json
{
  "count": 1,
  "data": [
    {
      "placement_id": 1,
      "student_id": 1,
      "student_name": "Test Student",
      "student_number": "TEST-2026-001",
      "program": "BS Computer Science",
      "year_level": 4,
      "company_name": "Mindanao Tech Solutions Inc.",
      "status": "active",
      "progress": {
        "required_hours": 486,
        "approved_hours": 32,
        "remaining_hours": 454,
        "percentage": 6.6
      },
      "detail_url": "http://127.0.0.1:8000/faculty/students/1"
    }
  ]
}
```

### `PATCH /faculty/placements/{placement}/status`
- **Role:** `faculty_advisor` · **Middleware:** `throttle:internity-api`, `audit:update_placement_status`
- **Body:** `{ "status": "active" | "pending" | "completed" | "cancelled" }`
- **Response (`200 OK`):** `{ "message": "Internship status updated.", "placement_id": 1, "status": "active" }`

### `PUT /faculty/placements/{placement}/assign`
- **Role:** `faculty_advisor` · **Middleware:** `audit:assign_supervisors`
- **Body:** `{ "faculty_advisor_id": 2, "industry_mentor_id": 3 }` (each validated against its required role)

### `PATCH /faculty/attendance/{session}/approve` & `PATCH /mentor/attendance/{session}/approve`
- **Middleware:** `throttle:internity-api`, `audit:approve_attendance`
- **Behavior:** Verifies supervisor is assigned to `$session->placement` (`403` otherwise), locks row inside `DB::transaction()`, marks `approved`, returns updated `progress`.

### `PATCH /faculty/attendance/{session}/reject` & `PATCH /mentor/attendance/{session}/reject`
- **Middleware:** `throttle:internity-api`, `audit:reject_attendance`
- **Body:** `{ "rejection_reason": "Clock-out timestamp does not match company log." }` (min 5 chars)

### `GET /faculty/logs/search` & `GET /mentor/logs/search`
- **Query Params:** `student_id`, `status` (`submitted` | `under_review` | `approved` | `revision_requested`), `date` (`YYYY-MM-DD`)

### `PATCH /faculty/logs/{log}/review` & `PATCH /mentor/logs/{log}/review`
- **Middleware:** `throttle:internity-api`, `audit:review_daily_log`
- **Body:** `{ "status": "approved" | "revision_requested", "feedback": "..." }` (`feedback` required when requesting revision)

### `GET /faculty/risk-monitoring/data`
- **Role:** `faculty_advisor` · **Middleware:** `throttle:internity-api`
- **Query Params:** `risk` (`low` | `moderate` | `high` | `critical`), `search` (name, student number, or company)
- **Response (`200 OK`):** Returns evaluated placements sorted by risk score with explainable `risk.reasons[]`, `missing_reports`, `overdue_milestones`, and `completion_percentage`.

---

## 4. Private Downloads, Reports (Extra Credit #1) & Audit Trail (Extra Credit #2)

| Method | Endpoint | Allowed Roles | Middleware | Output |
|---|---|---|---|---|
| `GET` | `/weekly-reports/{report}/download` (`?preview=1` optional) | Student owner, assigned supervisor, Admin | `auth` | `application/pdf` (private disk) |
| `GET` | `/milestone-submissions/{submission}/download` | Student owner, assigned supervisor, Admin | `auth` | `application/pdf` (private disk) |
| `GET` | `/reports/students/{student}/summary.pdf` | Student owner, assigned supervisor, Admin | `auth`, `throttle:internity-api`, `audit:export_student_pdf` | Dompdf `application/pdf` |
| `GET` | `/reports/attendance.csv` | Faculty Advisor, Industry Mentor, Admin | `auth`, `throttle:internity-api`, `audit:export_attendance_csv` | Streamed `text/csv` |
| `GET` | `/reports/risk-summary.csv` | Faculty Advisor, Admin | `auth`, `throttle:internity-api`, `audit:export_risk_csv` | Streamed `text/csv` |
| `GET` | `/admin/audit-logs/search?search=` | Administrator | `auth`, `role:administrator`, `throttle:internity-api` | JSON list of security audit events |
