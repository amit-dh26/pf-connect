-- Synthetic data for a fresh development database after NewBoss-schema.sql.
-- Run once. No login credentials, personal identifiers, bank details or statutory rates.
-- Demo PF remains PENDING so payroll approval and PF export should be blocked.
START TRANSACTION;

INSERT INTO companies (id, code, name) VALUES
    (1, 'DEMO', 'Demo Engineering'), (2, 'SECOND', 'Second Demo Company');

INSERT INTO roles (id, code, label) VALUES
    (1, 'PAYROLL_OPERATOR', 'Payroll Operator'),
    (2, 'PAYROLL_APPROVER', 'Payroll Approver'),
    (3, 'AUDITOR', 'Auditor');

INSERT INTO permissions (id, code, label) VALUES
    (1, 'employees.read', 'View employee records'),
    (2, 'employees.write', 'Maintain employee records'),
    (3, 'payroll.calculate', 'Calculate payroll'),
    (4, 'payroll.approve', 'Approve payroll'),
    (5, 'filings.export', 'Export statutory filings'),
    (6, 'audit.read', 'View audit events');

INSERT INTO role_permissions (role_id, permission_id) VALUES
    (1,1),(1,2),(1,3),(2,1),(2,4),(2,5),(3,1),(3,6);

INSERT INTO establishments (id, company_id, code, name, state_code) VALUES
    (11, 1, 'UNIT-01', 'Demo Head Office', 'MH'),
    (21, 2, 'UNIT-01', 'Second Demo Office', 'MH');

INSERT INTO locations (id, company_id, code, name) VALUES
    (11, 1, 'HO', 'Head Office'), (21, 2, 'HO', 'Head Office');

INSERT INTO employees (id, company_id, employee_code, display_name) VALUES
    (101, 1, '0001', 'Asha Demo'),
    (102, 1, '0002', 'Ravi Demo'),
    (201, 2, '0001', 'Neha Demo');

INSERT INTO employment_periods
    (company_id, employee_id, establishment_id, location_id, designation, grade_code, starts_on)
VALUES
    (1, 101, 11, 11, 'Office Assistant', 'G1', '2024-06-01'),
    (1, 102, 11, 11, 'Stores Assistant', 'G1', '2025-01-10'),
    (2, 201, 21, 21, 'Office Assistant', 'G1', '2024-06-01');

INSERT INTO employee_statutory_status
    (company_id, employee_id, establishment_id, scheme, eligibility, valid_from, review_note)
VALUES
    (1,101,11,'EPF','PENDING','2025-01-01','Synthetic record for approval-block test'),
    (1,101,11,'EPS','PENDING','2025-01-01','Synthetic record for approval-block test'),
    (1,101,11,'EDLI','PENDING','2025-01-01','Synthetic record for approval-block test'),
    (1,102,11,'EPF','PENDING','2025-01-10','Synthetic record for approval-block test'),
    (1,102,11,'EPS','PENDING','2025-01-10','Synthetic record for approval-block test'),
    (1,102,11,'EDLI','PENDING','2025-01-10','Synthetic record for approval-block test');

INSERT INTO pay_components (id, company_id, code, label, kind) VALUES
    (11,1,'BASIC','Basic Pay','EARNING'),
    (12,1,'ALLOWANCE','Demo Allowance','EARNING'),
    (13,1,'LOAN_DED','Loan Recovery','DEDUCTION');

INSERT INTO employee_pay_rates (company_id, employee_id, component_id, amount, valid_from) VALUES
    (1,101,11,18000.00,'2025-01-01'),
    (1,101,12,2000.00,'2025-01-01'),
    (1,102,11,16000.00,'2025-01-10');

INSERT INTO pay_periods (id, company_id, establishment_id, wage_month, starts_on, ends_on) VALUES
    (301,1,11,'2025-01-01','2025-01-01','2025-01-31');

INSERT INTO attendance_entries (company_id, employee_id, work_date, day_code, day_units) VALUES
    (1,101,'2025-01-02','PRESENT',1.00),
    (1,101,'2025-01-03','UNPAID_LEAVE',1.00),
    (1,102,'2025-01-10','PRESENT',1.00);

INSERT INTO leave_transactions (company_id, employee_id, leave_code, effective_on, quantity_days, kind)
VALUES (1,101,'CASUAL','2025-01-01',5.00,'OPENING');

INSERT INTO loans (id, company_id, employee_id, loan_code, kind, principal, issued_on)
VALUES (401,1,101,'DEMO-ADV-1','ADVANCE',2000.00,'2025-01-02');

INSERT INTO loan_transactions (company_id, loan_id, posted_on, kind, amount, source_ref)
VALUES (1,401,'2025-01-02','ISSUE',2000.00,'DEMO-ISSUE-1');

INSERT INTO payroll_inputs (company_id, period_id, employee_id, component_id, amount, source_ref)
VALUES (1,301,101,13,500.00,'DEMO-RECOVERY-1');

INSERT INTO payroll_runs (id, company_id, period_id, sequence_no, kind, request_key)
VALUES (501,1,301,1,'REGULAR','DEMO-2025-01-REGULAR');

COMMIT;

-- Expected 2 companies, 3 employees, 1 draft payroll run, 0 statutory rule versions.
SELECT (SELECT COUNT(*) FROM companies) AS companies,
       (SELECT COUNT(*) FROM employees) AS employees,
       (SELECT COUNT(*) FROM payroll_runs WHERE status = 'DRAFT') AS draft_runs,
       (SELECT COUNT(*) FROM statutory_rule_versions) AS statutory_rule_versions;

