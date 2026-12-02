# PFConnect — starting specification

## Confirmed requirements

- Build from scratch using Laravel and MySQL.
- Deliver a Windows installer for fully offline operation on each PC.
- Each installation owns its local data; shared databases and synchronization are outside the initial scope.
- Preserve familiar NewBoss workflows and terminology while improving the interface.
- Implement effective-dated PF rules and preserve historical payroll calculations.
- Treat supporting-docs as references; do not execute their scripts or import their SQL automatically.

## Proposed offline architecture

Electron desktop window → loopback Caddy HTTP server → bundled PHP-CGI/Laravel runtime → local MySQL.

The installer must provision the application and its dependencies without requiring the user to install XAMPP, Composer, Node, or a development environment. Compile frontend assets before packaging. Package MySQL subject to a distribution/license review before release.

Use Electron as the desktop shell, bundling its Chromium and Node runtime. Package Caddy, the Windows PHP distribution (including php.exe, php-cgi.exe, required extensions and configuration), MySQL, and the matching offline Visual C++ Redistributable prerequisite. Target machines need no separate PHP, MySQL, Composer, Node, Chrome, or WebView2 installation. Composer dependencies and frontend assets are built before packaging. Use electron-builder/NSIS as the proposed installer toolchain and validate the complete bundle on a clean offline Windows machine.

The Electron main process supervises startup, health checks, and graceful shutdown of local processes. Keep renderer Node integration disabled, context isolation and sandboxing enabled, and expose only narrowly scoped preload APIs. Restrict navigation to the application origin. Caddy serves only Laravel public/ and forwards PHP requests to the local PHP-CGI FastCGI listener. Bind HTTP, FastCGI, MySQL, and any Caddy administration endpoint to loopback; disable unused administration endpoints.

The launcher starts and checks the local application services, opens the application window, and handles service failures and shutdown. Bind HTTP and MySQL to loopback only. Provision installation-specific credentials and application keys. Store writable data separately from installed application files in an appropriate Windows application-data directory, with restrictive access permissions. Avoid a fixed port assumption and prevent simultaneous conflicting launches.

Do not expose database credentials to frontend code. Laravel performs authentication, authorization, calculations, imports, and exports. Local administrator access remains a trust boundary: application roles do not prevent an operating-system administrator from accessing local data.

NativePHP is an alternative if SQLite is accepted later. Its documented built-in desktop database is SQLite; it does not provide a ready-made bundled MySQL installation.

## Interface direction

- Retain File, Transactions, Reports, Utilities, Setup, and Help as the primary menu groups, based on the inspected screenshot.
- Keep Employee Master, Browse Employee Master, UAN, and other verified legacy labels searchable and recognizable.
- Show company and payroll month consistently in the application header.
- Use readable typography, clear grouping, compact data grids, visible validation, keyboard navigation, and consistent action buttons.
- Preserve verified field order and operator workflows where practical. Confirm shortcuts from the actual application before assigning them.
- Start with company selection, employee list, employee master, and monthly PF entry. Confirm other menus against the remaining screenshots before claiming parity.

Initial Laravel UI: Blade with locally served CSS/JavaScript. Livewire may be added when richer interactive workflows require it. No CDN resources, remote fonts, analytics, or online login dependency in the offline product.

## Initial modules and sequence

1. Packaging proof: clean offline Windows installation, local Laravel/MySQL startup, restart, and persistent data.
2. Foundation: local administrator setup, company access, company/location masters, employees, and audit history.
3. Payroll inputs: effective-dated salary components, attendance/NCP days, imports, and validation.
4. PF calculation: reviewed rule versions, employee membership/eligibility history, contribution breakdowns, and reconciliation.
5. Approval and outputs: draft/calculated/reviewed/approved/closed states, locked result snapshots, PF register, and versioned ECR export.
6. Expand payroll, payslips, bank exports, ESIC, PT, LWF, loans, and other verified NewBoss workflows.
7. Pilot legacy-data import, reconciliation, installer upgrade, and backup/restore verification.

Each phase must deliver working behavior. Menu placeholders are not completed modules.

## PF rules and evidence

Government PIB release dated 16 September 2026 confirms the mandatory EPFO coverage ceiling increase from Rs 15,000 to Rs 25,000 effective 17 September 2026:
https://www.pib.gov.in/PressReleaseIframePage.aspx?PRID=2310973&lang=2&reg=48

User-supplied article:
https://sbshr.com/new-pf-deduction-rules-2026/

The article is a discovery source, not the calculation specification. Its table labels EPS and employer EPF/charges as employee-paid, so do not copy its table directly into the implementation.

Before activating calculation rules, obtain and review the official notification, scheme provisions, wage-definition guidance, transition treatment, contribution rounding, and current ECR specification. A coverage-ceiling announcement alone does not establish every EPS, EDLI, proration, or higher-wage rule.

Model EPF, EPS, and EDLI wage bases separately. Record employee membership history, pension eligibility, applicable exceptions, VPF, employer contribution policy, and establishment exemptions. Version wage-component classification rather than assuming PF wages are always half of CTC.

Store effective dates, source references, review status, rates, ceilings, rounding policy, and calculation-version identifiers. Preserve inputs and applied rule versions with approved results. Handle historical corrections as traceable adjustments. Test the September transition using independently reviewed examples before enabling it.

## Data design

Use normalized company-scoped tables rather than one table or folder per month. Start with companies, users/company access, employees, employment periods, salary components/rates, statutory status history, pay periods, payroll inputs, rule versions, payroll runs/results, contributions, exports, and audit events.

Use fixed-precision database amounts and decimal-safe calculation code. Store UAN, account numbers, and other identifiers as text. Keep approved results immutable and prevent duplicate finalization with transactions and constraints.

The supplied SQL is a design reference requiring review, not an approved migration. Legacy DBF inventories establish possible fields and modules, not verified business behavior. Import from consistent read-only snapshots with source mappings, exception logs, and reconciled control totals.

## Offline operations and acceptance

- Fresh installation and normal operation succeed with internet disconnected.
- Restart preserves data and recovers safely from interrupted startup or calculations.
- Upgrade backs up data, runs controlled migrations, and preserves historical outputs.
- User can create an encrypted backup and restore database plus private files on a clean PC.
- Uninstall offers an explicit data-retention choice; application updates do not remove data.
- Reports, print layouts, and export files work without external services.
- Payroll boundary cases, rounding, membership exceptions, company isolation, approval locking, and duplicate exports are verified.
- Reconcile a masked closed period against NewBoss, separately identifying approved statutory differences.
- ECR generation works offline; submission to government portals requires connectivity outside the offline calculation workflow.

## Current workspace status

The Laravel 13 application is scaffolded in app/ with locked Composer dependencies. Company creation/editing, Employee Master creation/editing/search, local first-run administrator setup, sign-in/sign-out, and company ownership checks are implemented. No real payroll records were imported. Employee register reports (filtered screen, masked UAN, CSV and browser print) and monthly attendance/earned-wage input entry are implemented. The demo account has 90 monthly inputs across October and November 2026.

The initial UI uses Blade and local CSS/JavaScript, with familiar File, Transactions, Reports, Utilities, Setup, and Help labels. Unimplemented areas are visibly marked as upcoming.

The desktop/ project contains an Electron development shell, local PHP process supervision, application health checks, restricted navigation, an NSIS configuration, and a Caddy production configuration template. Release packaging is intentionally blocked until Windows runtime provisioning and data-preserving upgrade behavior are implemented and tested. The development launcher connects to the configured development MySQL server; it does not yet provision or bundle MySQL.

PHP CLI 8.3.36 and Composer are available; PHP 8.4 is also installed. Node 24 was downloaded and verified into temporary tooling storage for this session. The application dependencies currently support PHP 8.3. The original guide’s PHP 8.4 target can still be selected for the Windows bundle.

Standard capped PF review calculations from October 2026 are now available with explicit wage-base and EPS eligibility review, saved snapshots, source hashes and stale-result detection. The demo seeder adds 18 illustrative calculation snapshots. PF month approval/locking, immutable approval revisions and reasoned reopen events are now implemented. Approval checks completeness and freshness; application edits and employee roster changes affecting locked months are blocked. A fourth demo company (Demo Approval Workflow) provides three complete October examples without automatically approving them. Extended PF rules, automatic wage classification, establishment charges, ECR exports, attendance import, net-pay payroll, general audit coverage, backup/restore, and legacy import remain future milestones. Manual monthly attendance/wage entry is available with calendar and employment-date validation. No Windows installer or production-ready payroll engine has been produced.

The first validation pass used isolated development and test MySQL databases. The Laravel feature suite and desktop supervisor tests passed, including starting and stopping the local PHP process. See the root README for setup and commands.

## Technical reference

NativePHP desktop database behavior:
https://nativephp.com/docs/desktop/2/digging-deeper/databases
