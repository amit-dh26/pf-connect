# PFConnect

A Laravel/MySQL application with an Electron desktop shell, intended for fully offline Windows installations. This is the first development milestone, not a production payroll release.

## Available now

- Local first-run administrator setup and sign-in/out; no default account or password.
- Company creation and editing, scoped to the signed-in account.
- Employee Master: add/edit, search, employment-status filters and pagination.
- Basic wage, joining/leaving dates, UAN and PF membership data entry.
- Employee register with filters, masked UAN, CSV download, and browser printing/Save PDF.
- Monthly attendance and earned-wage entry with calendar and employment-date validation.
- Standard capped PF contribution review from October 2026, with explicit wage-base/EPS eligibility review, saved snapshots, and stale-result detection.
- Demo account with 4 companies, 51 employees, 93 monthly entries, and 21 review snapshots, including a ready-to-approve October example.
- PF month approval, immutable signed revisions, edit locks, reasoned reopening and period activity history.
- NewBoss-inspired menus and locally served assets without CDN dependencies.
- Electron development launcher with PHP startup/shutdown supervision and application identity checks.

## Development setup

Prerequisites: PHP 8.3+ with Laravel's required extensions and PDO MySQL, Composer, MySQL, and Node 24/npm for the desktop tooling. These are developer requirements; the planned Windows distribution will bundle its own runtimes.

From `app/`:

```sh
composer install
cp .env.example .env
php artisan key:generate
```

Create a dedicated MySQL database and database user, then configure `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `app/.env`. Do not use a production database. Defaults use `pfconnect` as the database/user name and port 3306. The local `.env` uses an isolated MySQL server on port 13367 with persistent data under `.local/mysql/data` (ignored by Git). Back up this directory while MySQL is stopped, together with `app/.env`; the application key is required to read encrypted ECR exports. After restarting the computer, start this local database from the project root:

```bash
.local/mysql/bin/mysqld --no-defaults --basedir=/usr --datadir="$PWD/.local/mysql/data" --socket="$PWD/.local/mysql/run/mysql.sock" --pid-file="$PWD/.local/mysql/run/mysql.pid" --port=13367 --bind-address=127.0.0.1 --mysqlx=OFF --log-error="$PWD/.local/mysql/server.log" --daemonize
```

Then run `php artisan serve --host=127.0.0.1 --port=8765 --no-reload` from `app/`. This local Linux setup is for development; Windows runtime provisioning remains separate.

```sh
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8765
```

Open http://127.0.0.1:8765 and create your own local administrator account. Application time is Asia/Kolkata. No email delivery or online verification is used. Password recovery is not implemented yet; keep the local password safe.

The current UI uses plain local CSS/JavaScript in `app/public`; it does not require Vite or an asset build. Laravel's original frontend tooling remains available for later development.

## Electron development

From `desktop/`:

```sh
npm ci
node node_modules/electron/install.js
npm start
```

The explicit install command fetches Electron’s official development binary if npm has skipped package install scripts.

The launcher starts its own development PHP HTTP process on an available loopback port. It uses the existing `app/.env` database configuration. It does not start MySQL in this milestone. Set `PFCONNECT_PHP` to a PHP executable path if PHP is not on PATH. The session's verified Node runtime is `/tmp/node-v24.22.2-linux-x64/bin`; install Node normally for ongoing development.

PHP's built-in server is used only by the development shell. The planned Windows distribution uses Caddy and PHP-CGI instead. Renderer Node integration is disabled; permissions, external navigation and external network requests are denied. No remote assets are required.

## Verification

Create a separate MySQL database named `pfconnect_test`, accessible to the development database user. `app/phpunit.xml` selects this database explicitly. Never point it at business data: migration tests rebuild their configured database. To use a different test database name, edit the test configuration first.

```sh
cd app
php artisan test --compact
```

From `desktop/`:

```sh
npm run check
npm test
```

Set `PFCONNECT_INTEGRATION=1` to also exercise real PHP startup, MySQL readiness and shutdown; configure the development database first. For example on Linux/macOS: `PFCONNECT_INTEGRATION=1 npm test`. In PowerShell: `$env:PFCONNECT_INTEGRATION='1'; npm test`.

The latest Laravel pass completed 50 tests / 347 assertions. The desktop supervisor previously passed 6 tests, including its runtime integration check. The Electron GUI and Windows packaging have not been validated on Windows.

## Demo data

For local/testing environments only:

```sh
cd app
php artisan db:seed --class=DemoPfApprovalSeeder
```

This creates demo records without duplicates or resetting edits on reruns. Sign in with `demo@pfconnect.test` / `PFConnect-Demo-2026!`. All data and identifiers are fictional. The original three companies contain 48 October inputs and 42 November inputs. Demo Approval Workflow adds three complete October inputs. These are illustrative inputs, not verified statutory calculations.

Open a company, then use **Employee register** or **Monthly transactions** in the sidebar or top menus. Report filters also apply to CSV and print. Printing uses the browser print dialog, including Save as PDF where available; no server PDF generator is installed. Monthly inputs are editable while their PF month is open. PF approval locks the inputs and contribution reviews; statutory export is not implemented yet.

## PF calculation review

Open a company and choose **PF contribution review** in the sidebar or Transactions menu. Select October or November 2026 to see demo data. The demo seeder adds 18 illustrative review snapshots (three employees per company for each month); other employees remain unreviewed so that incomplete totals can be tested.

For each employee with monthly inputs, enter the independently reviewed EPF, EPS and EDLI wage bases, explicitly select membership and EPS eligibility, and record a review note. Saving applies the standard 12% employee/employer profile, allocating 8.33% of reviewed EPS wages to pension and the remainder of the rounded employer total to EPF. Per-member EDLI estimates use 0.5%. Contributions are rounded to whole rupees with halves rounded up. The calculator matches the EPFO FAQ’s October examples at wages of Rs 10,000, 15,000, 20,000 and 25,000.

The profile supports capped wage bases up to Rs 25,000 from October 2026. Membership, wage classification, statutory remuneration/50% test, ceilings for partial months, and EPS eligibility must be reviewed manually. Earlier months, September transition, 10% establishments, exemptions, higher-wage contributions, higher pension, VPF and international workers are not supported. Admin charges and establishment-level aggregation/rounding/minimums are not included. Outputs are review calculations, not approved payroll or ECR filing totals.

Each changed calculation creates a new snapshot with its input values, review note, reviewer account and rule version. Repeating an unchanged submission reuses the current snapshot. Changing relevant monthly inputs, employee master values or rule configuration makes the result stale; stale or missing rows are excluded from displayed totals. Previous snapshots remain visible in the employee’s calculation history. PF month approval and locking are available as described below. Net-pay payroll approval is not implemented.

Reference: https://pmvbry-cdn.epfindia.gov.in/wp-content/uploads/2026/09/EPFO_Wage_Ceiling_FAQs.pdf (questions 12–13 and September transition guidance). Rules are recorded in app/config/pf.php and snapshotted with each saved review. A compliance review is still required before any production release.

## PF month approval and correction

Open **Demo Approval Workflow**, select October 2026, then choose **PF month approval**. Its three employees have complete attendance and current PF reviews; the other demo companies intentionally retain incomplete reviews. No month is automatically approved by the seeder.

Approval requires an explicit confirmation and note. All employed employees must have current review calculations, and paid plus NCP days must account for all calendar days within their employment dates. Inputs outside the current roster block approval. Missing, stale, unsupported and incomplete periods cannot be signed off. The signed-in company owner performs this local-account sign-off; a separate maker/checker role is not available yet.

A successful approval saves the company details, employee roster, input/review snapshots, totals, rule version, approving account, note and revision, and locks that company/month. Application edit routes reject monthly input and PF review changes while locked. Employee Master changes and backdated new employees that would affect an approved month are also blocked. New employees whose dates start after the locked month are allowed. Company detail changes do not rewrite previously captured company information.

Reopen with a reason to correct a month. The previous approval remains readable and printable as a historical revision. Corrections must pass the readiness checks again before a new revision can be approved. Approval/reopen events retain the actor, reason and time. Duplicate submissions do not create duplicate approvals; stale forms cannot approve changed reviews or re-lock a reopened period. Mutation routes serialize on the company row to coordinate approval and edits.

This approves only the supported PF review. It does not include net pay, payment release, establishment charges or ECR submission. Reopening does not reverse a payment or withdraw a filing. Future import and bulk-edit operations must use the same company-lock and period-state guards; raw database administration is outside application edit protection.

## Next milestones

1. Windows runtime provisioning: bundled PHP/PHP-CGI, Caddy, MySQL and offline VC++ prerequisite, with persistent data paths and credentials.
2. Installer lifecycle: first launch, graceful service shutdown, port conflicts, upgrade, backup/restore and clean Windows testing.
3. Extend rule profiles, wage-component classification, establishment charges, net-pay payroll and ECR exports. PF review approval/locking is now available. Manual attendance entry and standard capped PF review calculations are now available.
4. Approval controls, audit history, broader payroll modules and legacy-data migration.

`npm run dist:win` deliberately stops with a readiness error. The NSIS configuration is a starting point, not a usable installer. It must not ship until local runtime provisioning and upgrade/restore behavior are complete.

The initial npm audit reported six moderate findings in the electron-builder development dependency chain, rooted in minimatch glob-pattern denial of service. Resolve or review these before enabling release packaging; no automatic major-version override has been applied. Composer's install audit reported no vulnerabilities. Third-party runtime licensing and redistribution requirements must also be checked before distribution.

See [PROJECT-PLAN.md](PROJECT-PLAN.md) for the agreed architecture and the references in `supporting-docs/` for the legacy inventory. Do not use this development build for live payroll or real statutory filing yet.
