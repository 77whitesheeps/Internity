# Entity-Relationship Diagram (3NF Schema) — Internity

Internity uses a **Third Normal Form (3NF)** relational database implemented via Laravel migrations in `backend/database/migrations/`. All foreign keys, unique constraints, and composite indexes are explicitly declared, and derived metrics (total rendered OJT hours, completion percentages, weighted rubric scores, and risk classifications) are computed dynamically via Eloquent ORM queries rather than stored redundantly.

---

## Visual ERD

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    USERS ||--o| STUDENT_PROFILES : has_profile
    USERS ||--o| SUPERVISOR_PROFILES : has_profile
    USERS ||--o{ SUPERVISOR_ASSIGNMENTS : supervises
    USERS ||--o{ MILESTONES : creates
    USERS ||--o{ EVALUATIONS : evaluates
    USERS ||--o{ AUDIT_LOGS : triggers

    STUDENT_PROFILES ||--o{ INTERNSHIP_PLACEMENTS : enrolled_in
    COMPANIES ||--o{ INTERNSHIP_PLACEMENTS : hosts
    INTERNSHIP_PLACEMENTS ||--o{ SUPERVISOR_ASSIGNMENTS : managed_by

    STUDENT_PROFILES ||--o{ ATTENDANCE_SESSIONS : logs
    INTERNSHIP_PLACEMENTS ||--o{ ATTENDANCE_SESSIONS : tracks

    STUDENT_PROFILES ||--o{ DAILY_LOGS : writes
    INTERNSHIP_PLACEMENTS ||--o{ DAILY_LOGS : records

    STUDENT_PROFILES ||--o{ WEEKLY_REPORTS : uploads
    INTERNSHIP_PLACEMENTS ||--o{ WEEKLY_REPORTS : collects

    MILESTONES ||--o{ MILESTONE_SUBMISSIONS : receives
    STUDENT_PROFILES ||--o{ MILESTONE_SUBMISSIONS : submits
    INTERNSHIP_PLACEMENTS ||--o{ MILESTONE_SUBMISSIONS : contextualizes

    EVALUATION_CRITERIA ||--o{ EVALUATIONS : defines_weight
    INTERNSHIP_PLACEMENTS ||--o{ EVALUATIONS : assessed_on
    STUDENT_PROFILES ||--o{ EVALUATIONS : receives

    ROLES {
        bigint id PK
        varchar name UK
        varchar description
    }

    USERS {
        bigint id PK
        bigint role_id FK
        varchar name
        varchar email UK
        varchar password
        timestamp email_verified_at
    }

    STUDENT_PROFILES {
        bigint id PK
        bigint user_id FK,UK
        varchar student_number UK
        varchar program
        tinyint year_level
        varchar contact_number
    }

    SUPERVISOR_PROFILES {
        bigint id PK
        bigint user_id FK,UK
        varchar employee_number UK
        varchar department
        varchar contact_number
    }

    COMPANIES {
        bigint id PK
        varchar company_name
        text address
        varchar contact_email
        varchar contact_number
    }

    INTERNSHIP_PLACEMENTS {
        bigint id PK
        bigint student_id FK
        bigint company_id FK
        date start_date
        date end_date
        decimal required_hours
        varchar status
    }

    SUPERVISOR_ASSIGNMENTS {
        bigint id PK
        bigint placement_id FK
        bigint supervisor_id FK
        varchar assignment_type
        timestamp assigned_at
    }

    ATTENDANCE_SESSIONS {
        bigint id PK
        bigint student_id FK
        bigint placement_id FK
        timestamp clock_in
        timestamp clock_out
        int rendered_minutes
        varchar status
        text rejection_reason
        bigint approved_by FK
        timestamp approved_at
    }

    DAILY_LOGS {
        bigint id PK
        bigint student_id FK
        bigint placement_id FK
        date log_date
        text tasks_completed
        text challenges
        text learnings
        varchar status
        text feedback
        bigint reviewed_by FK
        timestamp reviewed_at
    }

    WEEKLY_REPORTS {
        bigint id PK
        bigint student_id FK
        bigint placement_id FK
        smallint week_number
        date reporting_period_start
        date reporting_period_end
        varchar file_path
        varchar original_filename
        varchar mime_type
        bigint file_size
        varchar status
        text comments
        timestamp submitted_at
        bigint reviewed_by FK
        timestamp reviewed_at
    }

    MILESTONES {
        bigint id PK
        bigint created_by FK
        varchar title
        text description
        date due_date
        decimal max_score
    }

    MILESTONE_SUBMISSIONS {
        bigint id PK
        bigint milestone_id FK
        bigint student_id FK
        bigint placement_id FK
        text notes
        varchar file_path
        varchar original_filename
        decimal score
        text feedback
        varchar status
        timestamp submitted_at
        bigint graded_by FK
        timestamp graded_at
    }

    EVALUATION_CRITERIA {
        bigint id PK
        varchar name UK
        varchar description
        tinyint weight
        boolean is_active
    }

    EVALUATIONS {
        bigint id PK
        bigint placement_id FK
        bigint student_id FK
        bigint evaluator_id FK
        bigint criterion_id FK
        decimal score
        text comments
        timestamp evaluated_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar method
        varchar path
        varchar auditable_type
        bigint auditable_id
        varchar ip_address
        varchar user_agent
        json metadata
        timestamp created_at
    }
```

---

## Schema Summary & 3NF Justification

| Table | Primary Key | Foreign Keys & Delete Rules | Unique / Composite Indexes | 3NF Normalization Notes |
|---|---|---|---|---|
| `roles` | `id` | — | `UK(name)` | Eliminates repeated role strings on `users`. |
| `users` | `id` | `role_id -> roles.id` (`RESTRICT`) | `UK(email)` | Stores only core authentication identity; role-specific fields live in profile tables. |
| `student_profiles` | `id` | `user_id -> users.id` (`CASCADE`) | `UK(user_id)`, `UK(student_number)` | 1:1 student attributes separated so non-students have no nullable student columns. |
| `supervisor_profiles` | `id` | `user_id -> users.id` (`CASCADE`) | `UK(user_id)`, `UK(employee_number)` | 1:1 faculty/mentor attributes separated cleanly from `users`. |
| `companies` | `id` | — | — | Partner HTE metadata normalized into its own entity; placements reference `company_id`. |
| `internship_placements` | `id` | `student_id -> student_profiles.id` (`RESTRICT`), `company_id -> companies.id` (`RESTRICT`) | `IDX(student_id, status)` | Decouples student & company; derived totals (approved hours, %) are not stored. |
| `supervisor_assignments` | `id` | `placement_id -> internship_placements.id` (`CASCADE`), `supervisor_id -> users.id` (`RESTRICT`) | `UK(placement_id, supervisor_id, assignment_type)`, `IDX(supervisor_id, assignment_type)` | Resolves many-to-many placement–supervisor relationships cleanly. |
| `attendance_sessions` | `id` | `student_id`, `placement_id` (`CASCADE`), `approved_by -> users.id` (`SET NULL`) | `IDX(student_id, status)`, `IDX(placement_id, status)`, `IDX(clock_in)` | Stores atomic sessions (supports multiple shifts/day); totals computed via `SUM(rendered_minutes)`. |
| `daily_logs` | `id` | `student_id`, `placement_id` (`CASCADE`), `reviewed_by -> users.id` (`SET NULL`) | `UK(placement_id, log_date)`, `IDX(student_id, status)`, `IDX(log_date)` | One daily log per placement per date. |
| `weekly_reports` | `id` | `student_id`, `placement_id` (`CASCADE`), `reviewed_by -> users.id` (`SET NULL`) | `UK(placement_id, week_number)`, `IDX(student_id, status)` | One weekly PDF report per placement per week number; files stored outside `public/`. |
| `milestones` | `id` | `created_by -> users.id` (`RESTRICT`) | `IDX(due_date)` | Milestone definitions separated from student submissions. |
| `milestone_submissions` | `id` | `milestone_id`, `student_id` (`CASCADE`), `placement_id`, `graded_by` (`SET NULL`) | `UK(milestone_id, student_id)`, `IDX(student_id, status)` | One submission per student per milestone. |
| `evaluation_criteria` | `id` | — | `UK(name)` | Configurable rubric weights (Technical Skills 30%, Work Quality 25%, Communication 20%, Professionalism 15%, Initiative 10% = 100%). |
| `evaluations` | `id` | `placement_id`, `student_id` (`CASCADE`), `evaluator_id`, `criterion_id` (`RESTRICT`) | `UK(placement_id, evaluator_id, criterion_id)`, `IDX(student_id, evaluated_at)` | Stores atomic criterion scores; weighted totals computed dynamically. |
| `audit_logs` | `id` | `user_id -> users.id` (`SET NULL`) | `IDX(user_id, created_at)`, `IDX(action, created_at)` | Append-only security trail for sensitive actions and report exports. |
