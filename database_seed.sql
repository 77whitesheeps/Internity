-- =============================================================================
-- Internity - Reference Sample Seed Data (MySQL 8)
-- -----------------------------------------------------------------------------
-- Run `cd backend && php artisan migrate --seed` for full automated seeding
-- (which runs RoleSeeder, EvaluationCriterionSeeder, AdminUserSeeder,
--  DemoUserSeeder, and DemoOjtSeeder with securely salted bcrypt hashes).
--
-- This SQL file mirrors the core reference rows (roles, rubric evaluation
-- criteria, and sample partner company) for standalone MySQL import after
-- migrations have been executed.
-- =============================================================================

INSERT IGNORE INTO `roles` (`name`, `description`, `created_at`, `updated_at`) VALUES
('student', 'Student trainee', NOW(), NOW()),
('faculty_advisor', 'Faculty internship advisor', NOW(), NOW()),
('industry_mentor', 'Industry internship mentor', NOW(), NOW()),
('administrator', 'System administrator', NOW(), NOW());

INSERT IGNORE INTO `evaluation_criteria` (`name`, `description`, `weight`, `is_active`, `created_at`, `updated_at`) VALUES
('Technical Skills', 'Application of computer science and software engineering fundamentals.', 30, 1, NOW(), NOW()),
('Work Quality', 'Accuracy, reliability, and thoroughness of completed deliverables.', 25, 1, NOW(), NOW()),
('Communication', 'Clarity in written logs, weekly reports, and team collaboration.', 20, 1, NOW(), NOW()),
('Professionalism', 'Punctuality, workplace ethics, and adherence to company standards.', 15, 1, NOW(), NOW()),
('Initiative', 'Proactive problem-solving and willingness to learn independently.', 10, 1, NOW(), NOW());

INSERT IGNORE INTO `companies` (`company_name`, `address`, `contact_email`, `contact_number`, `created_at`, `updated_at`) VALUES
('Mindanao Tech Solutions Inc.', 'Kabacan, Cotabato', 'hr@mindanaotech.test', '09171234567', NOW(), NOW());
