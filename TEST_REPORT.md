# Automated Test Report - Pathology LIMS

- Generated: 2026-11-26 19:10:50 IST
- Runner: PHPUnit 11.5.58 on PHP 8.2.35, MySQL test database `pathology_lims_test` (dropped and re-created for every run)
- External integrations (WhatsApp Cloud API, SMS gateways, SMTP) were exercised against in-memory mocks - no real messages were sent and only synthetic data was used.
- Result: **75 tests, 75 passed, 0 failed, 0 errors, 0 skipped, 713 assertions** in 21.6 s (exit code 0)

| # | Suite | Test | Expected result | Actual result | Pass/Fail | Error details |
|---|---|---|---|---|---|---|
| 1 | Unit | `FormulaEvaluatorTest::testAbsoluteCount` | Absolute neutrophil count {WBC} * {NEUT} / 100 evaluates to 4.5 for WBC 7.5, NEUT 60 | Behaved as expected (1 assertions, 0.01 s) | PASS | - |
| 2 | Unit | `FormulaEvaluatorTest::testPrecedence` | Operator precedence, parentheses and unary minus are respected (Friedewald LDL) | Behaved as expected (3 assertions, 0.00 s) | PASS | - |
| 3 | Unit | `FormulaEvaluatorTest::testNullCases` | Missing variables, non-numeric input and division by zero return null (no crash) | Behaved as expected (3 assertions, 0.00 s) | PASS | - |
| 4 | Unit | `FormulaEvaluatorTest::testRejectsInjection` | Code injection attempts are rejected - only arithmetic tokens are accepted | Behaved as expected (6 assertions, 0.00 s) | PASS | - |
| 5 | Unit | `ReferenceRangeTest::testGenderSpecific` | Gender-specific range is selected for an adult male (13.0-17.0) and female (12.0-15.0) | Behaved as expected (2 assertions, 0.00 s) | PASS | - |
| 6 | Unit | `ReferenceRangeTest::testAgeSpecific` | Age-specific paediatric range (0-12 years) is selected for a 6-year-old of any gender | Behaved as expected (1 assertions, 0.00 s) | PASS | - |
| 7 | Unit | `ReferenceRangeTest::testFallback` | Gender "other" falls back to the generic "any" range | Behaved as expected (1 assertions, 0.00 s) | PASS | - |
| 8 | Unit | `ReferenceRangeTest::testFlags` | Numeric flags: L, H, critical LL / HH; qualitative mismatch flagged A | Behaved as expected (8 assertions, 0.00 s) | PASS | - |
| 9 | Unit | `ReferenceRangeTest::testDisplayText` | Display text uses configured precision, "< max", "> min" or custom text | Behaved as expected (5 assertions, 0.00 s) | PASS | - |
| 10 | Unit | `SecurityPrimitivesTest::testCrypto` | Secrets are encrypted with AES-256-GCM and decrypt back; ciphertext never contains the plaintext | Behaved as expected (4 assertions, 0.00 s) | PASS | - |
| 11 | Unit | `SecurityPrimitivesTest::testTokens` | Download tokens are 256-bit URL-safe random strings, stored only as SHA-256 | Behaved as expected (3 assertions, 0.00 s) | PASS | - |
| 12 | Unit | `SecurityPrimitivesTest::testCsrf` | CSRF token verification uses constant-time comparison and rejects missing/wrong tokens | Behaved as expected (3 assertions, 0.00 s) | PASS | - |
| 13 | Unit | `SecurityPrimitivesTest::testEscape` | Output escaping helper neutralises XSS payloads | Behaved as expected (2 assertions, 0.00 s) | PASS | - |
| 14 | Unit | `SecurityPrimitivesTest::testTemplateEscaping` | Email templates HTML-escape placeholder values; SMS keeps plain text | Behaved as expected (3 assertions, 0.00 s) | PASS | - |
| 15 | Unit | `SecurityPrimitivesTest::testValidator` | Validator enforces required, email, mobile, numeric ranges and password strength | Behaved as expected (3 assertions, 0.00 s) | PASS | - |
| 16 | Integration | `BillingSampleAuditTest::testInvoiceAndPayments` | 23. Billing: invoice totals with package pricing, % discount and tax; payments, receipts, dues | Behaved as expected (11 assertions, 0.04 s) | PASS | - |
| 17 | Integration | `BillingSampleAuditTest::testRefundAndCancel` | Refunds are capped at the amount collected; cancellation requires a full refund first | Behaved as expected (2 assertions, 0.02 s) | PASS | - |
| 18 | Integration | `BillingSampleAuditTest::testCollectionReports` | Daily and monthly collection reports aggregate payments by method, net of refunds | Behaved as expected (5 assertions, 0.02 s) | PASS | - |
| 19 | Integration | `BillingSampleAuditTest::testSampleFlow` | Sample tracking enforces the status flow and requires a rejection reason | Behaved as expected (4 assertions, 0.05 s) | PASS | - |
| 20 | Integration | `BillingSampleAuditTest::testAuditLogs` | 24. Audit logs record who did what, before/after values, and redact secrets | Behaved as expected (6 assertions, 0.49 s) | PASS | - |
| 21 | Integration | `BillingSampleAuditTest::testSecretsEncrypted` | API secrets are stored encrypted in laboratory_settings | Behaved as expected (3 assertions, 0.00 s) | PASS | - |
| 22 | Integration | `BillingSampleAuditTest::testBackup` | Database backup creates a gzip SQL dump that can be listed and contains the schema | Behaved as expected (5 assertions, 0.05 s) | PASS | - |
| 23 | Integration | `DatabaseAndAuthTest::testDatabaseConnection` | 1. Database connection works (MySQL 8, utf8mb4) and all schema tables exist | Behaved as expected (34 assertions, 0.00 s) | PASS | - |
| 24 | Integration | `DatabaseAndAuthTest::testSeedData` | Seed data: 7 roles, permissions, 40+ tests with parameters and configurable reference ranges | Behaved as expected (8 assertions, 0.00 s) | PASS | - |
| 25 | Integration | `DatabaseAndAuthTest::testAdminLogin` | 2. Admin login succeeds with correct password (bcrypt hash) and is logged in login_logs | Behaved as expected (5 assertions, 0.06 s) | PASS | - |
| 26 | Integration | `DatabaseAndAuthTest::testLoginFailures` | Login with wrong password or inactive account is rejected with a generic message | Behaved as expected (4 assertions, 0.22 s) | PASS | - |
| 27 | Integration | `DatabaseAndAuthTest::testRateLimiting` | Login rate limiting locks the account after the configured number of failures | Behaved as expected (2 assertions, 0.33 s) | PASS | - |
| 28 | Integration | `DatabaseAndAuthTest::testPasswordFlows` | Password change enforces current password, confirmation and strength; reset tokens are single-use | Behaved as expected (5 assertions, 0.55 s) | PASS | - |
| 29 | Integration | `NotificationTest::testWhatsApp` | 20. WhatsApp Cloud API: finalization sends an approved-template message with a secure link (mocked) | Behaved as expected (12 assertions, 0.45 s) | PASS | - |
| 30 | Integration | `NotificationTest::testWhatsAppFailureAndRetry` | WhatsApp failure is logged with provider error, the unused link revoked, and manual retry succeeds | Behaved as expected (7 assertions, 0.46 s) | PASS | - |
| 31 | Integration | `NotificationTest::testWebhookStatuses` | WhatsApp webhook delivery receipts update status to delivered/read | Behaved as expected (3 assertions, 0.49 s) | PASS | - |
| 32 | Integration | `NotificationTest::testEmail` | 21. SMTP email: report-ready email sent via PHPMailer transport (mocked) with HTML-escaped values | Behaved as expected (7 assertions, 0.46 s) | PASS | - |
| 33 | Integration | `NotificationTest::testSmsProviders` | 22. SMS gateway adapters build correct requests: MSG91, Fast2SMS, Textlocal, Twilio, Generic HTTP | Behaved as expected (17 assertions, 0.55 s) | PASS | - |
| 34 | Integration | `NotificationTest::testOtp` | OTP SMS is sent but the code is never stored in clear text; OTP resets the portal password | Behaved as expected (6 assertions, 0.27 s) | PASS | - |
| 35 | Integration | `NotificationTest::testAutoNotifyOptOut` | Auto-notification on finalize respects patient opt-outs and unconfigured channels | Behaved as expected (1 assertions, 0.33 s) | PASS | - |
| 36 | Integration | `PatientAndCatalogTest::testRegistration` | 4. Patient registration creates a unique PT-YYYY-NNNNNN ID and records DPDP consent | Behaved as expected (5 assertions, 0.01 s) | PASS | - |
| 37 | Integration | `PatientAndCatalogTest::testRegistrationValidation` | Registration is refused without consent, invalid mobile, or missing age/DOB | Behaved as expected (4 assertions, 0.00 s) | PASS | - |
| 38 | Integration | `PatientAndCatalogTest::testEdit` | 5. Patient editing updates the record, derives age from DOB and writes an audit diff | Behaved as expected (4 assertions, 0.01 s) | PASS | - |
| 39 | Integration | `PatientAndCatalogTest::testArchiveAnonymize` | Archive hides patient and disables portal; anonymize erases identifiers irreversibly | Behaved as expected (6 assertions, 0.07 s) | PASS | - |
| 40 | Integration | `PatientAndCatalogTest::testCreateTest` | 6. Test creation via catalogue service (no PHP changes) with unique code validation | Behaved as expected (2 assertions, 0.01 s) | PASS | - |
| 41 | Integration | `PatientAndCatalogTest::testParametersAndRanges` | 7. Test parameters & reference ranges are configurable; ranges resolve by gender/age | Behaved as expected (5 assertions, 0.02 s) | PASS | - |
| 42 | Integration | `PdfAndDownloadTest::testPdfGeneration` | 13. PDF generation produces a valid A4 PDF (combined, individual test, letterhead, draft watermark) | Behaved as expected (8 assertions, 0.84 s) | PASS | - |
| 43 | Integration | `PdfAndDownloadTest::testPrintView` | 14. Print view renders the same template with a print button and print-friendly CSS | Behaved as expected (5 assertions, 0.40 s) | PASS | - |
| 44 | Integration | `PdfAndDownloadTest::testInvoicePdf` | Invoice and receipt PDFs render | Behaved as expected (2 assertions, 0.21 s) | PASS | - |
| 45 | Integration | `PdfAndDownloadTest::testOneTimeLink` | 15. One-time link: random token, only SHA-256 stored, downloads exactly once | Behaved as expected (7 assertions, 0.40 s) | PASS | - |
| 46 | Integration | `PdfAndDownloadTest::testExpiredLink` | 16. Expired link is refused | Behaved as expected (2 assertions, 0.41 s) | PASS | - |
| 47 | Integration | `PdfAndDownloadTest::testReusedAndRevokedLink` | 17. Reused link is refused; amendment/cancellation revokes outstanding links; wrong mobile digits revoke after 5 tries | Behaved as expected (12 assertions, 0.43 s) | PASS | - |
| 48 | Integration | `PdfAndDownloadTest::testForgedToken` | Invalid / forged tokens are rejected without database errors | Behaved as expected (3 assertions, 0.00 s) | PASS | - |
| 49 | Integration | `PermissionTest::testRoleMatrix` | 3. Role-based permissions: each role only gets its permitted modules | Behaved as expected (34 assertions, 0.28 s) | PASS | - |
| 50 | Integration | `PermissionTest::testPatientCannotBeStaff` | Patient accounts can never authenticate as staff (separate guard) | Behaved as expected (2 assertions, 0.12 s) | PASS | - |
| 51 | Integration | `PermissionTest::testMiddlewareDenies` | Permission middleware returns 403 and writes a security audit entry when access is denied | Behaved as expected (3 assertions, 0.06 s) | PASS | - |
| 52 | Integration | `PermissionTest::testRevocationImmediate` | Revoking a permission takes effect immediately (no stale session permissions) | Behaved as expected (2 assertions, 0.06 s) | PASS | - |
| 53 | Integration | `ReportWorkflowTest::testCbcCreation` | 8. CBC report creation snapshots all 20 parameters with gender-specific ranges and creates the EDTA sample | Behaved as expected (9 assertions, 0.05 s) | PASS | - |
| 54 | Integration | `ReportWorkflowTest::testMultiTest` | 9. Multiple-test report (CBC + LFT + Lipid + TSH) groups samples by type and keeps test order | Behaved as expected (3 assertions, 0.04 s) | PASS | - |
| 55 | Integration | `ReportWorkflowTest::testDraftSave` | 10. Draft saving stores values, computes calculated parameters and H/L flags, and audits changes | Behaved as expected (9 assertions, 0.04 s) | PASS | - |
| 56 | Integration | `ReportWorkflowTest::testQualitative` | Select / Positive-Negative results only accept configured options; qualitative abnormal is flagged | Behaved as expected (4 assertions, 0.03 s) | PASS | - |
| 57 | Integration | `ReportWorkflowTest::testSubmitVerify` | 11. Submission requires mandatory results; verification moves report to "verified" | Behaved as expected (5 assertions, 0.10 s) | PASS | - |
| 58 | Integration | `ReportWorkflowTest::testFinalizeAndLock` | 12. Finalization locks results, stores an immutable version snapshot + archived PDF (SHA-256) | Behaved as expected (9 assertions, 0.41 s) | PASS | - |
| 59 | Integration | `ReportWorkflowTest::testAmendment` | Amendment creates version 2, preserves v1 (snapshot + PDF) and requires re-verification | Behaved as expected (10 assertions, 0.76 s) | PASS | - |
| 60 | Integration | `ReportWorkflowTest::testCancel` | Report cancellation requires a reason, is audited, and blocks further edits | Behaved as expected (3 assertions, 0.02 s) | PASS | - |
| 61 | Integration | `ReportWorkflowTest::testEditDraftAndSnapshotIsolation` | Draft reports allow adding/removing tests; config changes never alter existing report ranges | Behaved as expected (3 assertions, 0.03 s) | PASS | - |
| 62 | Feature (HTTP) | `HttpFlowTest::testSecurityHeaders` | Login page is served with security headers (CSP, X-Frame-Options, nosniff, no-store) | Behaved as expected (6 assertions, 0.03 s) | PASS | - |
| 63 | Feature (HTTP) | `HttpFlowTest::testCsrf` | State-changing requests without a valid CSRF token are rejected with 419 | Behaved as expected (1 assertions, 0.06 s) | PASS | - |
| 64 | Feature (HTTP) | `HttpFlowTest::testLoginAndRedirects` | 2. Staff login over HTTP redirects to the dashboard; unauthenticated access redirects to /login | Behaved as expected (9 assertions, 0.33 s) | PASS | - |
| 65 | Feature (HTTP) | `HttpFlowTest::testRbacHttp` | 3. RBAC over HTTP: technician gets 403 on billing, 200 on reports; accountant cannot open reports | Behaved as expected (5 assertions, 0.48 s) | PASS | - |
| 66 | Feature (HTTP) | `HttpFlowTest::testPatientHttpAndXss` | Patient registration over HTTP stores the record and escapes HTML in output (XSS) | Behaved as expected (4 assertions, 0.18 s) | PASS | - |
| 67 | Feature (HTTP) | `HttpFlowTest::testPdfAndPrintHttp` | 13/14. Report PDF (application/pdf) and print view are served to authorised staff and access is logged | Behaved as expected (7 assertions, 0.59 s) | PASS | - |
| 68 | Feature (HTTP) | `HttpFlowTest::testPatientPortal` | 18. Patient portal: login with mobile + password, list own reports, download own PDF | Behaved as expected (6 assertions, 0.61 s) | PASS | - |
| 69 | Feature (HTTP) | `HttpFlowTest::testUnauthorizedAccess` | 19. Unauthorized report access is blocked: other patient's report (404), staff PDF without login, sequential ids | Behaved as expected (6 assertions, 0.68 s) | PASS | - |
| 70 | Feature (HTTP) | `HttpFlowTest::testOneTimeLinkHttp` | 15/16/17. One-time link over HTTP: landing page (GET does not consume), verified download, reuse and expiry refused | Behaved as expected (13 assertions, 0.67 s) | PASS | - |
| 71 | Feature (HTTP) | `HttpFlowTest::testQrVerification` | QR verification page confirms authenticity without exposing results or full name | Behaved as expected (5 assertions, 0.41 s) | PASS | - |
| 72 | Feature (HTTP) | `HttpFlowTest::testWebhook` | WhatsApp webhook: verify-token handshake and HMAC-SHA256 signature check | Behaved as expected (5 assertions, 0.09 s) | PASS | - |
| 73 | Feature (HTTP) | `HttpFlowTest::testResponsiveMarkup` | 25. Mobile responsiveness: viewport meta, collapsible sidebar, responsive tables and breakpoints are present | Behaved as expected (21 assertions, 0.29 s) | PASS | - |
| 74 | Feature (HTTP) | `HttpFlowTest::testRegistrationFlowHttp` | Full registration flow over HTTP: report + invoice + payment in one transaction | Behaved as expected (6 assertions, 0.25 s) | PASS | - |
| 75 | Feature (HTTP) | `HttpFlowTest::testAllPagesRender` | Smoke test: every staff screen renders (HTTP 200, no PHP errors) for a super admin | Behaved as expected (263 assertions, 3.59 s) | PASS | - |

## Manual verification (performed in a Chromium-based browser against the local dev server)

These checks complement the automated suite above. They were performed by hand in this build session; results are recorded honestly, including the defects they uncovered.

| # | Check | Expected | Actual | Result |
|---|---|---|---|---|
| M1 | Mobile responsiveness (375x812 emulation): login, report view, off-canvas sidebar | Layout fits the screen, menu opens from the hamburger, tables scroll horizontally inside cards | As expected | PASS |
| M2 | Desktop (1366x900): registration builder, result entry, report designer | Two-column layouts, sticky order summary and action bar | As expected | PASS |
| M3 | Registration order maths (CBC+LFT+TFT+URM, 10% discount, full payment) | Subtotal 1700.00, discount 170.00, total 1530.00, payment pre-filled 1530.00 | As expected | PASS |
| M4 | Result entry live behaviour | Calculated fields (ANC/ALC/AMC/AEC/ABC, indirect bilirubin, globulin, A/G ratio) update while typing; H/L badges and red highlighting appear | As expected (18 abnormal values flagged) | PASS |
| M5 | AJAX quick save (Ctrl+S / Quick save) | Toast "Saved (n changes)" | Initially 404 - submit buttons named `action` shadowed `form.action`. Fixed to use `getAttribute('action')`; re-tested: "Saved (38 changes)" | PASS after fix |
| M6 | Confirm dialogs for submit / approve & finalize | Bootstrap modal, action runs only after "Yes, continue" | As expected; report moved draft -> pending verification -> finalized | PASS |
| M7 | Report PDF visual check (rendered with PDF.js) | Professional A4 layout, repeating header + patient block, QR, flags, page numbers, signature block | First render: patient block overlapped first test. Fixed (fixed table layout, larger reserved header). Re-rendered: correct | PASS after fix |
| M8 | Invoice PDF visual check | Clean A4 invoice with PAID stamp and payment history | First render showed on-screen grey background (Dompdf used `screen` media). Fixed (`print` media). Re-rendered: correct | PASS after fix |
| M9 | Report designer live preview | Changing a colour refreshes the iframe preview without saving | Preview src updated and header colour changed to the chosen value | PASS |
| M10 | Locked (finalized) report edit attempt | Friendly redirect with explanation | Initially a bare 409 page; changed to redirect to the report with an "Amend report" hint | PASS after fix |
| M11 | Browser console on dashboard / builder / designer | No JavaScript or Content-Security-Policy errors | None (other than the intentional 409 from M10 before the fix) | PASS |
| M12 | Session hardening | Changing the browser User-Agent mid-session invalidates the session | Switching to mobile emulation (different UA) forced a fresh login | PASS |

### Not verified in this environment (requires the lab's own accounts / infrastructure)

- **Real WhatsApp / SMS / SMTP delivery** - no live credentials were available. Request formats are covered by mocked tests; perform the "Send test" checks in Settings once real credentials are entered.
- **Apache deployment** - the app was exercised with PHP's built-in server. The provided `.htaccess` rules and virtual-host example were not executed here; verify on your XAMPP / Linux host.
- **Physical printers / pre-printed letterhead alignment** - adjust template margins in the Report Designer with a test print.
- **Browsers other than Chromium** (Firefox / Safari) were not tested.
