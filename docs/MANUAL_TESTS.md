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
