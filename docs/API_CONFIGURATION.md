# API Configuration Guide - WhatsApp, SMS, Email

All credentials are entered in **Settings** (Super Admin / Lab Admin). Tokens, API keys and passwords are encrypted in the database with AES-256-GCM using `APP_KEY` and are never shown again after saving (leave the field blank to keep the saved value).

Until you set `NOTIFICATION_DRIVER=live` and `MAIL_DRIVER=smtp` in `.env`, every message is only written to `storage/logs/` - convenient for training and testing without contacting real patients.

**Features that need real credentials:** WhatsApp delivery and delivery receipts, SMS (report-ready, registration, OTP for patient password reset), email (report-ready, staff password reset, registration). Everything else works without any external account.

---

## 1. WhatsApp Cloud API (Meta)

1. Create a Meta Business account and an app at <https://developers.facebook.com> → *Create app* → type *Business* → add **WhatsApp**.
2. Add and verify your business phone number. Note the **Phone number ID** and **WhatsApp Business Account ID** (WhatsApp → API Setup).
3. Create a **System User** in Business Settings, assign the app & WhatsApp account, and generate a **permanent access token** with `whatsapp_business_messaging` and `whatsapp_business_management` permissions.
4. Create a message template in WhatsApp Manager (category *Utility*), e.g. name `report_ready`, language `en`, body:
   ```
   Dear {{1}},
   Your pathology report is ready.
   Report ID: {{2}}
   Click below to securely access your report:
   {{3}}
   Thank you,
   {{4}}
   ```
   Wait for approval.
5. In LIMS → **Settings → WhatsApp**: enable, enter Graph API version (e.g. `v21.0`), Phone number ID, Business Account ID, access token, default country code (`91`), keep *Send approved template messages* ON.
6. In **Message Templates → Report ready (WhatsApp)** set *Approved template name* = `report_ready`, *Lang* = `en`, *Variables in order* = `patient_name,report_number,secure_download_link,lab_name` (must match {{1}}..{{4}}).
7. **Delivery receipts (webhook)** - in the Meta app → WhatsApp → Configuration:
   - Callback URL: `https://YOUR-DOMAIN/webhooks/whatsapp` (shown on the settings page)
   - Verify token: any random string; enter the same value in LIMS *Webhook verify token*.
   - Subscribe to the `messages` field.
   - Enter the app's **App Secret** in LIMS so every webhook call is verified with `X-Hub-Signature-256`.
8. Use **Send test** (uses Meta's pre-approved `hello_world` template) to confirm.

Notes: business-initiated messages outside the 24-hour customer window must use approved templates (Meta policy). Each notification creates its own one-time link; if delivery fails the link is revoked and a new one is generated on retry.

## 2. SMS (India - DLT)

TRAI rules require: a registered **Principal Entity (PE) ID**, a 6-character **Header / Sender ID**, and every message text registered as a **DLT content template** (with variables as `{#var#}`). Register them on your operator's DLT portal (Jio, Airtel, Vodafone Idea, BSNL ...) first, then with your SMS provider.

Map each LIMS SMS template (Settings → Message Templates) to its DLT template:

| LIMS template | Suggested DLT text | Placeholders sent (in order) |
|---|---|---|
| Report ready | `Dear {#var#}, your report {#var#} is ready. Download securely: {#var#} - {#var#}` | patient_name, report_number, secure_download_link, lab_name |
| Registration | `Dear {#var#}, you are registered at {#var#}. Patient ID: {#var#}. View reports online at {#var#}` | patient_name, lab_name, patient_code, portal_url |
| OTP | `{#var#} is your OTP for {#var#} patient portal. Valid for 10 minutes. Do not share it with anyone.` | otp, lab_name |

The LIMS template text must match the DLT text exactly (only the variables differ). Enter the **DLT template ID** on each template.

### Provider settings (Settings → SMS)

| Provider | API key field | API secret | Sender ID | Other |
|---|---|---|---|---|
| **MSG91** (Flow API) | Auth key | - | (configured in the MSG91 flow) | Create a *Flow* per template; set the flow ID as the template's "DLT template ID"; flow variables must be named `var1`, `var2`, ... in placeholder order |
| **Fast2SMS** | API authorization key | - | DLT header | Route `dlt_manual` (default); enter DLT Entity ID |
| **Textlocal** | API key | - | Sender | - |
| **Twilio** | Account SID | Auth token | From number (E.164) | International / non-DLT use |
| **Generic HTTP** | (used as `{api_key}`) | - | `{sender}` | URL template e.g. `https://api.provider.in/send?apikey={api_key}&to={mobile10}&sender={sender}&msg={message}&template_id={template_id}&entity_id={entity_id}`; optional JSON/form POST body with the same placeholders; optional success marker text |

Mobile numbers are normalised to 10 digits (`{mobile10}`) or with country code (`{mobile}`, default 91).

## 3. Email (SMTP via PHPMailer)

Settings → **Email (SMTP)**:

| Field | Gmail / Google Workspace | Microsoft 365 | Amazon SES (Mumbai) | Zoho Mail |
|---|---|---|---|---|
| Host | `smtp.gmail.com` | `smtp.office365.com` | `email-smtp.ap-south-1.amazonaws.com` | `smtp.zoho.in` |
| Port / encryption | 587 / STARTTLS | 587 / STARTTLS | 587 / STARTTLS | 465 / SSL |
| Username | full address | full address | SES SMTP username | full address |
| Password | **App password** (2-step verification required) | account / app password | SES SMTP password | app password |

Then set *Sender email* (must be allowed by the provider; configure SPF, DKIM and DMARC for your domain), *Sender name*, enable email notifications, set `MAIL_DRIVER=smtp` in `.env`, and use **Send test**.

*Attach the PDF* is OFF by default - the secure one-time link is preferred so health data is not left in mailboxes.

## 4. Message templates & placeholders

| Placeholder | Available in |
|---|---|
| `{patient_name}` `{report_number}` `{secure_download_link}` `{link_expires_at}` `{lab_name}` `{lab_phone}` `{portal_url}` | Report ready |
| `{patient_name}` `{patient_code}` `{lab_name}` `{portal_url}` | Registration |
| `{otp}` `{lab_name}` | OTP |
| `{user_name}` `{reset_link}` `{lab_name}` | Staff password reset (email) |

## 5. Troubleshooting

- **Notifications → History** shows every attempt with the provider's HTTP status and error message; failed report notifications can be retried (a new link is generated each time).
- WhatsApp `(#132001) Template name does not exist` → template name/language mismatch or not approved.
- WhatsApp `Invalid OAuth access token` → token expired or wrong; use a System User permanent token.
- SMS delivered but text rejected by operator → LIMS text differs from the registered DLT template.
- SMTP `Could not authenticate` → use an app password; check port/encryption combination.
- Patients receive links that say "already used" immediately → a link-scanner opened them via POST? (LIMS only consumes on the explicit download button, so this indicates the patient already downloaded; resend from the report page.)
