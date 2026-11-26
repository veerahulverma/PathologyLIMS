# Pathology LIMS

A complete Pathology Laboratory Management System built with **PHP 8.2 + MySQL 8**, Bootstrap 5, vanilla JS, Dompdf and PHPMailer. No framework - a small, auditable MVC core that installs on XAMPP or any standard Linux PHP host.

> **Medical disclaimer** - the bundled reference intervals are common *adult starter values* only. They live in the database (never in PHP code) and **must be reviewed and validated by your laboratory's qualified pathologist** for your analysers, methods and population before reporting patient results.

## Features

| Area | What is included |
|---|---|
| Users & security | 7 roles (Super Admin, Lab Admin, Receptionist, Pathologist, Technician, Accountant, Patient), editable permission matrix, bcrypt passwords, forgot/reset (email, single-use hashed tokens), forced password change, activate/deactivate, login rate-limiting + lockout, login activity log, idle & absolute session timeouts, UA-bound sessions, CSRF on every POST, strict CSP & security headers, audit trail with before/after values (secrets redacted) |
| Dashboard | Patients, reports, today's registrations, pending samples/reports, awaiting verification, completed, delivered, today's & monthly revenue, outstanding, failed notifications, 12-month report & revenue charts, recent patients/reports/activity - all permission-aware |
| Patients | Auto IDs (`PT-YYYY-NNNNNN`), DOB or age (Y/M/D), WhatsApp/email, referring doctor, medical history, DPDP consent capture (versioned), notification opt-outs, search, archive/restore, print, data export (right of access), anonymisation (right to erasure), result trends across reports, portal access management |
| Test catalogue | 44 seeded tests in Hematology, Biochemistry, Thyroid, Serology, Clinical Pathology and Other; categories, packages; every test has code, department, sample/container, requirements, TAT, price, method, description, default interpretation, status; parameters with numeric / text / paragraph / dropdown / positive-negative / **calculated (safe formula engine)** types; reference ranges by gender and age band (days/months/years) with critical limits and qualitative normals |
| Report builder | Search or quick-add patient → pick tests/packages → unique report no. → samples auto-created per tube type → invoice + payment in the same transaction. Result entry with live calculation, H/L/critical/abnormal flags, keyboard flow, AJAX save, per-test remarks & interpretation, clinical notes |
| Workflow | Draft → Submit → Verify → Finalize (or "Approve & finalize"), send-back with reason, **finalized reports are locked**; corrections only via **amendment** which preserves every previous version (JSON snapshot + archived PDF + SHA-256) |
| PDF & printing | A4 Dompdf reports with repeating lab header/patient block, QR verification code, flags, signature, stamp, page numbers, draft/cancelled watermarks; combined or individual-test PDFs; letterhead mode; browser print view; invoice & receipt PDFs |
| Report designer | Multiple templates (fonts, size, colours, margins, table style, header/footer/logo/QR/signature/stamp/page-number toggles), live preview, per-category and per-test assignment |
| Patient portal | Login by mobile or Patient ID, OTP password reset by SMS, own reports only (random public IDs, never sequential IDs), status, date search, PDF download, profile |
| One-time links | 256-bit random token, only SHA-256 stored, expiry (configurable), single use (atomic), optional "last 4 digits of mobile" check, GET landing page (link previews can't burn it), revoked on amend/cancel, full access log |
| Notifications | WhatsApp Cloud API (approved templates, webhook delivery receipts with signature check), SMS adapters (MSG91, Fast2SMS, Textlocal, Twilio, generic HTTP - DLT aware), SMTP via PHPMailer; templates, logs, retry, resend; secrets never stored in message history |
| Billing | Invoices from tests/packages/extra charges, fixed or % discount, configurable tax, payments (cash/UPI/card/bank), receipts, refunds, cancellation rules, daily & monthly collection (CSV), doctor-wise revenue (commission tracking off by default) |
| Samples | Pending → Collected → Received → Processing → Completed / Rejected (with reasons), re-collection, tube labels with QR |
| Settings | Lab profile/logo/stamp, currency/date/time/timezone, numbering prefixes, report & link settings, invoice/tax, WhatsApp, SMS, SMTP (with "send test"), security & privacy/retention, backups |

## Quick start (local development)

```bash
composer install
cp .env.example .env          # set DB_* and APP_URL
php bin/keygen.php            # generates APP_KEY (encrypts API secrets at rest)
php bin/install.php --create-db
php -S 127.0.0.1:8085 -t public public/router.php
```

Open `http://127.0.0.1:8085/login`.

**Default local-development credentials** - `admin@lims.local` / `Admin@12345` (you are forced to change it at first login). Use `php bin/install.php --admin-email=... --admin-password=...` for any real installation.

Full instructions (XAMPP, Linux/Apache, cron, HTTPS, backups, production checklist): **[INSTALL.md](INSTALL.md)**. WhatsApp / SMS / SMTP setup: **[docs/API_CONFIGURATION.md](docs/API_CONFIGURATION.md)**.

## Tests

```bash
vendor/bin/phpunit            # 75 tests (unit, integration, HTTP feature) on a throw-away `pathology_lims_test` DB
php bin/test-report.php       # runs the suite and regenerates TEST_REPORT.md
```

The suite drops and re-creates `pathology_lims_test` (the name must end in `_test`). All external APIs are mocked. See **[TEST_REPORT.md](TEST_REPORT.md)** for the latest results.

## Project structure

```
app/
  Core/          Kernel, Router, Request/Response, Session, Csrf, Auth, Database (PDO), View, Validator, Paginator
  Controllers/   One controller per module (+ Portal/)
  Middleware/    Authenticate, RequirePermission, PatientAuthenticate, VerifyCsrfToken, ThrottleRequests, ...
  Services/      ReportService, PdfService, DownloadTokenService, BillingService, SampleService, PatientService,
                 TestService, ReferenceRangeService, FormulaEvaluator, Settings, Crypto, AuditService, BackupService ...
    Notifications/  NotificationService, WhatsAppChannel, SmsChannel (+ Sms/ provider adapters), SMTP/log/fake transports
  Helpers/       functions.php (escaping, formatting, url helpers)
bin/             install, keygen, cron, backup, restore, build-seed-sql, test-report
config/          app.php, database.php (read from .env)
database/        schema.sql, seed.sql (generated), seeds/base.php + seeds/catalog.php (source of truth)
public/          index.php (front controller), router.php (dev server), assets/
resources/       views/ (Bootstrap UI), templates/ (PDF report, invoice, receipt)
routes/web.php   all routes with middleware / permissions
storage/         logs, uploads, reports (archived PDFs), backups, cache, sessions  - never web-accessible
tests/           Unit, Integration, Feature (HTTP) + bootstrap
```

## Security design (summary)

- PDO prepared statements everywhere, emulated prepares off, strict SQL mode; dynamic identifiers validated.
- Output escaped with `e()`; strict Content-Security-Policy (no inline scripts), `X-Frame-Options`, `nosniff`, HSTS on HTTPS, no-store caching for pages.
- CSRF token on every state-changing request; logout is POST-only.
- Sessions: strict mode, HttpOnly, SameSite=Lax, Secure on HTTPS, ID regeneration at login, idle + absolute timeouts, User-Agent binding.
- RBAC checked by route middleware **and** in services/controllers; patients use a completely separate guard.
- Uploads: size/extension/MIME/`getimagesize` checks, re-encoded by GD, random names, stored outside the web root.
- Secrets (.env) and API tokens (AES-256-GCM encrypted in DB) are never echoed back; audit log redacts secrets.
- PDFs: Dompdf with remote resources and PHP disabled, chroot to the app.

## Known limitations

- Notifications are sent synchronously during the request; failed messages are retried by `bin/cron.php` (no separate queue worker).
- Real WhatsApp/SMS/SMTP delivery was not tested with live credentials (mocked tests only). Provider payloads follow the providers' public APIs - confirm with your account (especially DLT template variable mapping for MSG91 flows).
- WhatsApp business-initiated messages require a template approved in Meta Business Manager; the default `report_ready` template must be created and approved by you.
- Adding tests to an already-billed report does not change the invoice (bill the extra tests separately); invoices cannot be edited after creation (cancel & re-create).
- Single laboratory / single branch; no analyser (LIS/ASTM/HL7) interface, no ABDM/FHIR integration, no barcode-scanner driver (labels carry QR codes that any keyboard-wedge scanner can read into search fields).
- The login/URL rate limiter is file-based (per server). Behind a load balancer use sticky sessions or replace `RateLimiter` with a shared store.
- PDF fonts are DejaVu (full Latin + many symbols incl. ₹); Indic scripts would need an additional Unicode font.
- Database restore is CLI-only by design.
- Mobile responsiveness was verified manually in Chromium emulation plus automated markup checks; other browsers were not tested.

## Compliance notes (India)

The system provides technical controls that support - but do not by themselves guarantee - compliance with the **Digital Personal Data Protection Act, 2023** and health-data norms: explicit, versioned consent at registration; purpose-limited access by role; access/audit logs; data export (access), anonymisation (erasure, subject to statutory medical-record retention); configurable log retention; encrypted secrets; secure delivery links. Your organisation remains responsible for its privacy notice, grievance officer, retention schedule, breach procedures, NABL/clinical-establishment requirements and pre-test counselling/consent for tests such as HIV.
