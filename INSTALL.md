# Installation & Deployment Guide

## 1. Requirements

| Component | Version / notes |
|---|---|
| PHP | 8.2 or newer with extensions: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `gd`, `fileinfo`, `dom`, `zlib` |
| MySQL | 8.0+ (MariaDB 10.6+ generally works but is not tested) |
| Web server | Apache 2.4 with `mod_rewrite` (+ `mod_headers` recommended), or Nginx + PHP-FPM |
| Composer | 2.x (only needed on the machine where you build `vendor/`) |

## 2. Files and dependencies

```bash
cd /path/to/pathology-lims
composer install --no-dev --optimize-autoloader      # production
# composer install                                    # development (includes PHPUnit)
```

No Composer on the server? Run `composer install --no-dev` on your computer and upload the whole folder including `vendor/`.

## 3. Environment configuration

```bash
cp .env.example .env
php bin/keygen.php            # writes a random APP_KEY into .env
```

Edit `.env`:

| Key | Meaning |
|---|---|
| `APP_ENV` | `production` on live servers (`local` for development) |
| `APP_DEBUG` | **must be `false` in production** (true shows error details) |
| `APP_URL` | Public base URL **including** any sub-folder, no trailing slash, e.g. `https://lab.example.com` or `http://localhost/pathology-lims/public` |
| `APP_TIMEZONE` | Default timezone (can be overridden in Settings → General) |
| `APP_KEY` | 32-byte key used to encrypt API tokens/passwords stored in the DB. Back it up; if lost, re-enter all API secrets |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database connection |
| `SESSION_SECURE` | `true` when served over HTTPS (required in production) |
| `NOTIFICATION_DRIVER` | `log` = write WhatsApp/SMS calls to `storage/logs/notifications-*.log` (safe default) · `live` = call the real APIs |
| `MAIL_DRIVER` | `log` = write emails to `storage/logs/mail-*.log` · `smtp` = send through the SMTP settings |

## 4. Database setup & admin account

**Option A - installer (recommended)**

```bash
php bin/install.php --create-db --admin-email=you@yourlab.in --admin-password='Str0ngPassw0rd' --admin-name="Lab Director"
```

- `--create-db` creates the database if it does not exist (the DB user needs CREATE privilege).
- Without `--admin-*` options, the local-development admin `admin@lims.local` / `Admin@12345` is created and must change the password at first login.
- `--fresh` **drops all LIMS tables and data** and reinstalls - never use it on a live system.

**Option B - phpMyAdmin / mysql client**

1. Create an empty database (utf8mb4 / utf8mb4_unicode_ci).
2. Import `database/schema.sql`, then `database/seed.sql`.
3. Log in with `admin@lims.local` / `Admin@12345` and change the password immediately (you are forced to).

`database/seed.sql` is generated from `database/seeds/*.php` with `php bin/build-seed-sql.php`.

## 5. XAMPP (Windows) - step by step

1. Copy the folder to `C:\xampp\htdocs\pathology-lims`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. In `C:\xampp\php\php.ini` make sure these lines are **not** commented: `extension=gd`, `extension=intl` (optional), `extension=mbstring`, `extension=openssl`, `extension=curl`, `extension=fileinfo`, `extension=pdo_mysql`, `extension=zip`. Restart Apache.
4. Open a terminal in the folder:
   ```bat
   composer install
   copy .env.example .env
   php bin\keygen.php
   ```
5. Edit `.env`: `APP_URL=http://localhost/pathology-lims/public`, `DB_USERNAME=root`, `DB_PASSWORD=` (XAMPP default is empty), `APP_ENV=local`.
6. `php bin\install.php --create-db`
7. Browse to `http://localhost/pathology-lims/public/login`.

(Optional) clean URL: create a virtual host pointing the document root to `...\pathology-lims\public` and set `APP_URL` accordingly.

## 6. Linux / Apache (production)

```bash
sudo mkdir -p /var/www/pathology-lims && sudo chown $USER /var/www/pathology-lims
# upload or git clone the project into /var/www/pathology-lims
cd /var/www/pathology-lims
composer install --no-dev --optimize-autoloader
cp .env.example .env && php bin/keygen.php && nano .env
php bin/install.php --admin-email=... --admin-password='...'
sudo chown -R www-data:www-data storage
sudo find storage -type d -exec chmod 750 {} \; && sudo find storage -type f -exec chmod 640 {} \;
sudo chmod 640 .env && sudo chown root:www-data .env
```

Virtual host (`/etc/apache2/sites-available/lims.conf`):

```apache
<VirtualHost *:443>
    ServerName lab.example.com
    DocumentRoot /var/www/pathology-lims/public
    <Directory /var/www/pathology-lims/public>
        AllowOverride All
        Require all granted
    </Directory>
    # Everything outside /public is never served
    <Directory /var/www/pathology-lims>
        Require all denied
    </Directory>
    SSLEngine on
    SSLCertificateFile    /etc/letsencrypt/live/lab.example.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/lab.example.com/privkey.pem
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
    php_admin_value upload_max_filesize 4M
    php_admin_value post_max_size 8M
</VirtualHost>
<VirtualHost *:80>
    ServerName lab.example.com
    Redirect permanent / https://lab.example.com/
</VirtualHost>
```

```bash
sudo a2enmod rewrite headers ssl && sudo a2ensite lims && sudo systemctl reload apache2
sudo certbot --apache -d lab.example.com      # free TLS certificate
```

**Shared hosting without a configurable document root:** upload the whole project; the root `.htaccess` routes every request into `public/` and blocks `app/`, `storage/`, `vendor/`, `.env`, etc. Set `APP_URL` to the site URL (without `/public`). Verify after upload that `https://your-site/.env` and `https://your-site/storage/logs/` return **403**.

**Nginx:**

```nginx
server {
    listen 443 ssl http2;
    server_name lab.example.com;
    root /var/www/pathology-lims/public;
    index index.php;
    location / { try_files $uri /index.php?$query_string; }
    location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; fastcgi_pass unix:/run/php/php8.2-fpm.sock; }
    location ~ /\. { deny all; }
    client_max_body_size 8m;
}
```

## 7. Scheduled tasks (cron)

```cron
*/10 * * * *  www-data  php /var/www/pathology-lims/bin/cron.php   >> /var/www/pathology-lims/storage/logs/cron.log 2>&1
30 1 * * *    www-data  php /var/www/pathology-lims/bin/backup.php >> /var/www/pathology-lims/storage/logs/backup.log 2>&1
```

`cron.php` retries failed report notifications (max 3 attempts within 24 h), purges expired one-time links / OTPs / reset tokens and applies the log-retention settings. On Windows use Task Scheduler with `php.exe C:\xampp\htdocs\pathology-lims\bin\cron.php`.

## 8. Configuration after first login

1. **Settings → Laboratory**: name, address, phone, email, registration/NABL number, GSTIN, logo, stamp.
2. **Settings → General**: currency, date/time format, timezone, number prefixes.
3. **Users**: create staff accounts; pathologists upload their **signature** and enter qualification + registration number (printed on reports).
4. **Tests**: review every parameter and **validate the reference ranges** with your pathologist; adjust prices.
5. **Report Designer**: tune the template(s); assign templates to categories (Tests → Categories).
6. **Settings → WhatsApp / SMS / Email** + **Message Templates**: see [docs/API_CONFIGURATION.md](docs/API_CONFIGURATION.md). Use "Send test" before going live.
7. **Settings → Security & Privacy**: session timeout, lockout policy, password length, log retention, consent text/version.
8. **Settings → Reports & PDF**: auto-notify on finalize, channels, link validity hours, mobile-digits check, patient portal on/off.

## 9. Backup and restore

- **Database**: *Backups* screen (Super Admin) or `php bin/backup.php` → `storage/backups/lims-backup-YYYYmmdd-His-xxxxxx.sql.gz` (keeps the newest N files, setting `backup_keep_count`).
- **Files**: also back up `storage/uploads/` (logo, stamp, signatures), `storage/reports/` (archived finalized PDFs - legally important) and the `.env` file (contains `APP_KEY`).
- Copy backups **off the server** (encrypted storage / another region). Test a restore regularly.
- **Restore** (stop user access first):
  ```bash
  php bin/restore.php storage/backups/lims-backup-20261126-013000-abc123.sql.gz --force
  ```
  then restore `storage/uploads` and `storage/reports`.
- Alternative: `mysqldump --single-transaction --routines pathology_lims | gzip > lims.sql.gz`.

## 10. Production deployment checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY` (backed up securely)
- [ ] HTTPS with a valid certificate; HTTP redirects to HTTPS; `SESSION_SECURE=true`; HSTS enabled
- [ ] Document root is `public/`; `/.env`, `/storage`, `/app`, `/vendor` return 403/404 from the internet
- [ ] Dedicated MySQL user with only the privileges needed on the LIMS database (not root); strong password; MySQL not exposed publicly
- [ ] Default admin password changed / dev admin removed; every staff member has a personal account with least-privilege role
- [ ] `storage/` writable by the web server only; `.env` mode 640
- [ ] `composer install --no-dev --optimize-autoloader`; PHP `display_errors=Off`, `expose_php=Off`
- [ ] Reference ranges, units and methods validated and signed off by the pathologist
- [ ] Lab details, logo, signatures and stamp configured; test print on actual stationery
- [ ] `NOTIFICATION_DRIVER=live` / `MAIL_DRIVER=smtp` only after test messages succeed; WhatsApp template approved; SMS DLT headers & templates registered
- [ ] WhatsApp webhook configured with verify token and App Secret (signature validation)
- [ ] Cron jobs for `bin/cron.php` and `bin/backup.php` running; off-site backup copy; restore tested
- [ ] Session timeout, lockout policy and log-retention reviewed; privacy notice & consent text approved (DPDP Act)
- [ ] Firewall / fail2ban on the server; OS and PHP security updates scheduled
- [ ] Run `vendor/bin/phpunit` on a staging copy (uses its own `*_test` database) after every upgrade

## 11. Upgrading

1. Take a backup (database + `storage/`).
2. Replace application files (keep `.env` and `storage/`).
3. `composer install --no-dev --optimize-autoloader`.
4. Apply any new SQL migration notes from the release.
