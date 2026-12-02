-- NewBoss replacement baseline for MySQL 8.4.
-- Run in a fresh, selected development database. See the build guide.
-- Laravel owns production migrations. Keep framework session and job tables in framework migrations.
-- created_at is database-managed where present. Configure Eloquent timestamps per table.
SET NAMES utf8mb4;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE companies (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(24) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Kolkata',
    currency_code CHAR(3) NOT NULL DEFAULT 'INR',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE roles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE permissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(80) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE role_permissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    role_id BIGINT UNSIGNED NOT NULL,
    permission_id BIGINT UNSIGNED NOT NULL,
    FOREIGN KEY (role_id) REFERENCES roles (id),
    FOREIGN KEY (permission_id) REFERENCES permissions (id),
    UNIQUE (role_id, permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE company_memberships (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users (id),
    FOREIGN KEY (role_id) REFERENCES roles (id),
    UNIQUE (company_id, user_id),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE establishments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(32) NOT NULL,
    name VARCHAR(160) NOT NULL,
    state_code VARCHAR(12) NOT NULL,
    UNIQUE (company_id, code),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE statutory_registrations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    establishment_id BIGINT UNSIGNED NOT NULL,
    scheme ENUM('PF','ESIC','PT','LWF') NOT NULL,
    reference_encrypted TEXT NOT NULL,
    profile_code VARCHAR(40) NOT NULL,
    valid_from DATE NOT NULL,
    valid_to DATE NULL,
    FOREIGN KEY (company_id, establishment_id) REFERENCES establishments (company_id, id),
    UNIQUE (company_id, establishment_id, scheme, valid_from),
    CHECK (valid_to IS NULL OR valid_to >= valid_from),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(32) NOT NULL,
    name VARCHAR(120) NOT NULL,
    UNIQUE (company_id, code),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE employees (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_code VARCHAR(32) NOT NULL,
    display_name VARCHAR(160) NOT NULL,
    birth_date DATE NULL,
    status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (company_id, employee_code),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE employment_periods (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    establishment_id BIGINT UNSIGNED NOT NULL,
    location_id BIGINT UNSIGNED NULL,
    designation VARCHAR(120) NULL,
    grade_code VARCHAR(32) NULL,
    cost_centre_code VARCHAR(32) NULL,
    starts_on DATE NOT NULL,
    ends_on DATE NULL,
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    FOREIGN KEY (company_id, establishment_id) REFERENCES establishments (company_id, id),
    FOREIGN KEY (company_id, location_id) REFERENCES locations (company_id, id),
    UNIQUE (company_id, employee_id, starts_on),
    CHECK (ends_on IS NULL OR ends_on >= starts_on),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE employee_private_details (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    bank_details_encrypted TEXT NULL,
    statutory_ids_encrypted TEXT NULL,
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    UNIQUE (company_id, employee_id),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE employee_related_people (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    record_type ENUM('DEPENDANT','NOMINEE') NOT NULL,
    scheme_code VARCHAR(20) NULL,
    details_encrypted TEXT NOT NULL,
    valid_from DATE NOT NULL,
    valid_to DATE NULL,
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    CHECK (valid_to IS NULL OR valid_to >= valid_from),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE employee_statutory_status (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    establishment_id BIGINT UNSIGNED NOT NULL,
    scheme ENUM('EPF','EPS','EDLI','ESIC','PT','LWF') NOT NULL,
    eligibility ENUM('PENDING','ELIGIBLE','INELIGIBLE','EXEMPT') NOT NULL DEFAULT 'PENDING',
    classification_code VARCHAR(40) NULL,
    review_note VARCHAR(255) NULL,
    valid_from DATE NOT NULL,
    valid_to DATE NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    FOREIGN KEY (company_id, establishment_id) REFERENCES establishments (company_id, id),
    FOREIGN KEY (approved_by) REFERENCES users (id),
    UNIQUE (company_id, employee_id, establishment_id, scheme, valid_from),
    CHECK (valid_to IS NULL OR valid_to >= valid_from),
    CHECK (eligibility = 'PENDING' OR (approved_by IS NOT NULL AND approved_at IS NOT NULL)),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE pay_components (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(32) NOT NULL,
    label VARCHAR(100) NOT NULL,
    kind ENUM('EARNING','DEDUCTION','EMPLOYER_COST') NOT NULL,
    UNIQUE (company_id, code),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE employee_pay_rates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    component_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(16,2) NOT NULL,
    valid_from DATE NOT NULL,
    valid_to DATE NULL,
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    FOREIGN KEY (company_id, component_id) REFERENCES pay_components (company_id, id),
    UNIQUE (company_id, employee_id, component_id, valid_from),
    CHECK (valid_to IS NULL OR valid_to >= valid_from),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE pay_periods (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    establishment_id BIGINT UNSIGNED NOT NULL,
    wage_month DATE NOT NULL,
    starts_on DATE NOT NULL,
    ends_on DATE NOT NULL,
    status ENUM('OPEN','LOCKED','CLOSED') NOT NULL DEFAULT 'OPEN',
    FOREIGN KEY (company_id, establishment_id) REFERENCES establishments (company_id, id),
    UNIQUE (company_id, establishment_id, wage_month),
    CHECK (DAYOFMONTH(wage_month) = 1),
    CHECK (ends_on >= starts_on),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE attendance_entries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    work_date DATE NOT NULL,
    day_code ENUM('PRESENT','ABSENT','PAID_LEAVE','UNPAID_LEAVE','HOLIDAY','REST_DAY') NOT NULL,
    day_units DECIMAL(5,2) NOT NULL DEFAULT 1,
    overtime_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    UNIQUE (company_id, employee_id, work_date),
    CHECK (day_units >= 0 AND day_units <= 1),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE leave_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    leave_code VARCHAR(20) NOT NULL,
    effective_on DATE NOT NULL,
    quantity_days DECIMAL(7,2) NOT NULL,
    kind ENUM('OPENING','ACCRUAL','TAKEN','ADJUSTMENT') NOT NULL,
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE loans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    loan_code VARCHAR(32) NOT NULL,
    kind ENUM('LOAN','ADVANCE') NOT NULL,
    principal DECIMAL(16,2) NOT NULL,
    issued_on DATE NOT NULL,
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    UNIQUE (company_id, loan_code),
    CHECK (principal > 0),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE payroll_inputs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    component_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(16,2) NOT NULL,
    source_ref VARCHAR(120) NOT NULL,
    FOREIGN KEY (company_id, period_id) REFERENCES pay_periods (company_id, id),
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    FOREIGN KEY (company_id, component_id) REFERENCES pay_components (company_id, id),
    UNIQUE (company_id, period_id, employee_id, component_id, source_ref),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE statutory_rule_versions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    establishment_id BIGINT UNSIGNED NOT NULL,
    scheme ENUM('EPF','EPS','EDLI','ESIC','PT','LWF') NOT NULL,
    profile_code VARCHAR(40) NOT NULL,
    version_no INT UNSIGNED NOT NULL,
    valid_from DATE NOT NULL,
    valid_to DATE NULL,
    source_url VARCHAR(1024) NOT NULL,
    parameters JSON NOT NULL,
    status ENUM('DRAFT','APPROVED','RETIRED') NOT NULL DEFAULT 'DRAFT',
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    FOREIGN KEY (company_id, establishment_id) REFERENCES establishments (company_id, id),
    FOREIGN KEY (approved_by) REFERENCES users (id),
    UNIQUE (company_id, establishment_id, scheme, profile_code, version_no),
    UNIQUE (company_id, id, scheme),
    INDEX (company_id, establishment_id, scheme, profile_code, valid_from, valid_to),
    CHECK (valid_to IS NULL OR valid_to >= valid_from),
    CHECK (status = 'DRAFT' OR (approved_by IS NOT NULL AND approved_at IS NOT NULL)),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE payroll_runs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,
    sequence_no INT UNSIGNED NOT NULL,
    kind ENUM('REGULAR','ADJUSTMENT','LEGACY') NOT NULL,
    original_run_id BIGINT UNSIGNED NULL,
    request_key VARCHAR(96) NOT NULL,
    status ENUM('DRAFT','CALCULATED','REVIEWED','APPROVED','CLOSED','FAILED') NOT NULL DEFAULT 'DRAFT',
    input_snapshot_hash CHAR(64) NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id, period_id) REFERENCES pay_periods (company_id, id),
    FOREIGN KEY (company_id, period_id, original_run_id) REFERENCES payroll_runs (company_id, period_id, id),
    FOREIGN KEY (approved_by) REFERENCES users (id),
    UNIQUE (company_id, period_id, sequence_no),
    UNIQUE (company_id, period_id, id),
    UNIQUE (company_id, request_key),
    CHECK (kind <> 'ADJUSTMENT' OR original_run_id IS NOT NULL),
    CHECK (kind = 'LEGACY' OR status NOT IN ('APPROVED','CLOSED') OR (approved_by IS NOT NULL AND approved_at IS NOT NULL AND input_snapshot_hash IS NOT NULL)),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE payroll_results (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    run_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    input_snapshot JSON NOT NULL,
    gross_pay DECIMAL(16,2) NOT NULL,
    employee_deductions DECIMAL(16,2) NOT NULL,
    net_pay DECIMAL(16,2) NOT NULL,
    FOREIGN KEY (company_id, run_id) REFERENCES payroll_runs (company_id, id),
    FOREIGN KEY (company_id, employee_id) REFERENCES employees (company_id, id),
    UNIQUE (company_id, run_id, employee_id),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE payroll_result_lines (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    result_id BIGINT UNSIGNED NOT NULL,
    component_id BIGINT UNSIGNED NOT NULL,
    line_no SMALLINT UNSIGNED NOT NULL,
    amount DECIMAL(16,2) NOT NULL,
    FOREIGN KEY (company_id, result_id) REFERENCES payroll_results (company_id, id),
    FOREIGN KEY (company_id, component_id) REFERENCES pay_components (company_id, id),
    UNIQUE (company_id, result_id, line_no),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE statutory_contributions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    result_id BIGINT UNSIGNED NOT NULL,
    rule_version_id BIGINT UNSIGNED NOT NULL,
    scheme ENUM('EPF','EPS','EDLI','ESIC','PT','LWF') NOT NULL,
    wage_basis DECIMAL(16,2) NOT NULL,
    employee_amount DECIMAL(16,2) NOT NULL,
    employer_amount DECIMAL(16,2) NOT NULL,
    FOREIGN KEY (company_id, result_id) REFERENCES payroll_results (company_id, id),
    FOREIGN KEY (company_id, rule_version_id, scheme) REFERENCES statutory_rule_versions (company_id, id, scheme),
    UNIQUE (company_id, result_id, scheme),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE legacy_statutory_amounts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    result_id BIGINT UNSIGNED NOT NULL,
    scheme_code VARCHAR(20) NOT NULL,
    wage_basis DECIMAL(16,2) NULL,
    employee_amount DECIMAL(16,2) NULL,
    employer_amount DECIMAL(16,2) NULL,
    source_ref VARCHAR(120) NOT NULL,
    review_status ENUM('UNREVIEWED','MATCHED','DISCREPANCY') NOT NULL DEFAULT 'UNREVIEWED',
    UNIQUE (company_id, result_id, scheme_code, source_ref),
    FOREIGN KEY (company_id, result_id) REFERENCES payroll_results (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE loan_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    loan_id BIGINT UNSIGNED NOT NULL,
    payroll_result_id BIGINT UNSIGNED NULL,
    posted_on DATE NOT NULL,
    kind ENUM('OPENING','ISSUE','REPAYMENT','ADJUSTMENT') NOT NULL,
    amount DECIMAL(16,2) NOT NULL,
    source_ref VARCHAR(120) NOT NULL,
    FOREIGN KEY (company_id, loan_id) REFERENCES loans (company_id, id),
    FOREIGN KEY (company_id, payroll_result_id) REFERENCES payroll_results (company_id, id),
    UNIQUE (company_id, loan_id, source_ref),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE statutory_filings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,
    original_filing_id BIGINT UNSIGNED NULL,
    scheme ENUM('PF','ESIC','PT','LWF') NOT NULL,
    kind ENUM('REGULAR','SUPPLEMENTARY','REVISED') NOT NULL,
    revision_no INT UNSIGNED NOT NULL,
    format_version VARCHAR(48) NOT NULL,
    status ENUM('DRAFT','EXPORTED','VALIDATED','SUBMITTED','REJECTED') NOT NULL DEFAULT 'DRAFT',
    private_file_key VARCHAR(255) NULL,
    file_sha256 CHAR(64) NULL,
    portal_reference VARCHAR(96) NULL,
    submitted_at DATETIME NULL,
    FOREIGN KEY (company_id, period_id) REFERENCES pay_periods (company_id, id),
    FOREIGN KEY (company_id, original_filing_id) REFERENCES statutory_filings (company_id, id),
    UNIQUE (company_id, period_id, scheme, revision_no),
    CHECK (kind = 'REGULAR' OR original_filing_id IS NOT NULL),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE filing_contributions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    filing_id BIGINT UNSIGNED NOT NULL,
    contribution_id BIGINT UNSIGNED NOT NULL,
    FOREIGN KEY (company_id, filing_id) REFERENCES statutory_filings (company_id, id),
    FOREIGN KEY (company_id, contribution_id) REFERENCES statutory_contributions (company_id, id),
    UNIQUE (company_id, filing_id, contribution_id),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE filing_payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    filing_id BIGINT UNSIGNED NOT NULL,
    challan_reference VARCHAR(96) NOT NULL,
    amount DECIMAL(16,2) NOT NULL,
    status ENUM('GENERATED','PAID','VOID') NOT NULL,
    paid_at DATETIME NULL,
    FOREIGN KEY (company_id, filing_id) REFERENCES statutory_filings (company_id, id),
    UNIQUE (company_id, challan_reference),
    CHECK (status <> 'PAID' OR paid_at IS NOT NULL),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE import_batches (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    dataset_code VARCHAR(64) NOT NULL,
    snapshot_sha256 CHAR(64) NOT NULL,
    mapping_version VARCHAR(32) NOT NULL,
    status ENUM('PENDING','RUNNING','COMPLETE','FAILED') NOT NULL DEFAULT 'PENDING',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (company_id, dataset_code, snapshot_sha256, mapping_version),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE legacy_key_map (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    batch_id BIGINT UNSIGNED NOT NULL,
    source_table VARCHAR(80) NOT NULL,
    source_key VARCHAR(140) NOT NULL,
    target_table VARCHAR(80) NOT NULL,
    target_id BIGINT UNSIGNED NOT NULL,
    FOREIGN KEY (company_id, batch_id) REFERENCES import_batches (company_id, id),
    UNIQUE (company_id, batch_id, source_table, source_key, target_table),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE import_issues (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    batch_id BIGINT UNSIGNED NOT NULL,
    source_table VARCHAR(80) NOT NULL,
    source_key VARCHAR(140) NULL,
    issue_code VARCHAR(48) NOT NULL,
    is_resolved BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id, batch_id) REFERENCES import_batches (company_id, id),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE audit_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT UNSIGNED NULL,
    event_code VARCHAR(80) NOT NULL,
    subject_type VARCHAR(64) NOT NULL,
    subject_id BIGINT UNSIGNED NULL,
    event_context JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor_id) REFERENCES users (id),
    INDEX (company_id, subject_type, subject_id, created_at),
    UNIQUE (company_id, id),
    FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

