-- =====================================================================
-- Pathology LIMS - MySQL 8 schema
-- Charset: utf8mb4 / Engine: InnoDB
-- Import order: schema.sql  ->  seed.sql   (or run: php bin/install.php)
-- =====================================================================
-- NOTE: run against an EMPTY database. (bin/install.php --fresh drops existing LIMS tables first.)
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Access control
-- ---------------------------------------------------------------------
CREATE TABLE roles (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(60)  NOT NULL,
    slug          VARCHAR(60)  NOT NULL,
    description   VARCHAR(255) NULL,
    is_system     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug        VARCHAR(80)  NOT NULL,
    name        VARCHAR(120) NOT NULL,
    module      VARCHAR(60)  NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_permissions_slug (slug),
    KEY idx_permissions_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
    role_id        INT UNSIGNED NOT NULL,
    permission_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Doctors & patients
-- ---------------------------------------------------------------------
CREATE TABLE doctors (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(150) NOT NULL,
    qualification     VARCHAR(150) NULL,
    specialization    VARCHAR(150) NULL,
    hospital          VARCHAR(190) NULL,
    mobile            VARCHAR(20)  NULL,
    email             VARCHAR(190) NULL,
    address           VARCHAR(500) NULL,
    commission_type   ENUM('none','percent','fixed') NOT NULL DEFAULT 'none',
    commission_value  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_doctors_name (name),
    KEY idx_doctors_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE patients (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_code         VARCHAR(30)  NOT NULL,
    title                VARCHAR(10)  NULL,
    name                 VARCHAR(150) NOT NULL,
    gender               ENUM('male','female','other') NOT NULL,
    dob                  DATE         NULL,
    age_years            SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    age_months           TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    age_days             TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    mobile               VARCHAR(20)  NOT NULL,
    whatsapp             VARCHAR(20)  NULL,
    email                VARCHAR(190) NULL,
    address              VARCHAR(500) NULL,
    city                 VARCHAR(100) NULL,
    referring_doctor_id  INT UNSIGNED NULL,
    medical_history      TEXT NULL,
    consent_given        TINYINT(1)   NOT NULL DEFAULT 0,
    consent_at           DATETIME     NULL,
    consent_version      VARCHAR(20)  NULL,
    notify_whatsapp      TINYINT(1)   NOT NULL DEFAULT 1,
    notify_sms           TINYINT(1)   NOT NULL DEFAULT 1,
    notify_email         TINYINT(1)   NOT NULL DEFAULT 1,
    registered_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by           INT UNSIGNED NULL,
    archived_at          DATETIME     NULL,
    anonymized_at        DATETIME     NULL,
    created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_patients_code (patient_code),
    KEY idx_patients_mobile (mobile),
    KEY idx_patients_name (name),
    KEY idx_patients_registered (registered_at),
    KEY idx_patients_archived (archived_at),
    CONSTRAINT fk_patients_doctor FOREIGN KEY (referring_doctor_id) REFERENCES doctors(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staff and patient-portal accounts. Patient accounts link to exactly one patient.
CREATE TABLE users (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id               INT UNSIGNED NOT NULL,
    patient_id            INT UNSIGNED NULL,
    name                  VARCHAR(150) NOT NULL,
    email                 VARCHAR(190) NULL,
    mobile                VARCHAR(20)  NULL,
    password_hash         VARCHAR(255) NOT NULL,
    designation           VARCHAR(120) NULL,
    qualification         VARCHAR(190) NULL,
    registration_no       VARCHAR(80)  NULL,
    signature_path        VARCHAR(255) NULL,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    must_change_password  TINYINT(1)   NOT NULL DEFAULT 0,
    locked_until          DATETIME     NULL,
    last_login_at         DATETIME     NULL,
    last_login_ip         VARCHAR(45)  NULL,
    password_changed_at   DATETIME     NULL,
    created_by            INT UNSIGNED NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_patient (patient_id),
    KEY idx_users_mobile (mobile),
    KEY idx_users_role (role_id),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id),
    CONSTRAINT fk_users_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE patients ADD CONSTRAINT fk_patients_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE password_resets (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  CHAR(64)     NOT NULL,
    expires_at  DATETIME     NOT NULL,
    used_at     DATETIME     NULL,
    ip_address  VARCHAR(45)  NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pr_token (token_hash),
    KEY idx_pr_user (user_id),
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE otp_codes (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    purpose     VARCHAR(40)  NOT NULL,
    code_hash   CHAR(64)     NOT NULL,
    attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at  DATETIME     NOT NULL,
    used_at     DATETIME     NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_otp_user (user_id, purpose),
    CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NULL,
    guard           ENUM('staff','patient') NOT NULL DEFAULT 'staff',
    identifier      VARCHAR(190) NOT NULL,
    ip_address      VARCHAR(45)  NOT NULL,
    user_agent      VARCHAR(255) NULL,
    success         TINYINT(1)   NOT NULL DEFAULT 0,
    failure_reason  VARCHAR(120) NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ll_identifier (identifier, created_at),
    KEY idx_ll_ip (ip_address, created_at),
    KEY idx_ll_user (user_id),
    CONSTRAINT fk_ll_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NULL,
    action       VARCHAR(80)  NOT NULL,
    entity_type  VARCHAR(60)  NULL,
    entity_id    BIGINT UNSIGNED NULL,
    description  VARCHAR(500) NULL,
    old_values   JSON NULL,
    new_values   JSON NULL,
    ip_address   VARCHAR(45)  NULL,
    user_agent   VARCHAR(255) NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_entity (entity_type, entity_id),
    KEY idx_audit_user (user_id),
    KEY idx_audit_action (action),
    KEY idx_audit_created (created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Settings & numbering
-- ---------------------------------------------------------------------
CREATE TABLE laboratory_settings (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_group  VARCHAR(40)  NOT NULL DEFAULT 'general',
    setting_key    VARCHAR(80)  NOT NULL,
    setting_value  MEDIUMTEXT   NULL,
    is_encrypted   TINYINT(1)   NOT NULL DEFAULT 0,
    updated_by     INT UNSIGNED NULL,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_settings_key (setting_key),
    KEY idx_settings_group (setting_group)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gap-free, concurrency-safe document numbering (SELECT ... FOR UPDATE)
CREATE TABLE sequences (
    name        VARCHAR(40)  NOT NULL,
    period      VARCHAR(10)  NOT NULL,
    current_value  INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (name, period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Test catalogue (fully data-driven: no reference ranges in PHP code)
-- ---------------------------------------------------------------------
CREATE TABLE report_templates (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    description   VARCHAR(255) NULL,
    layout        JSON NOT NULL,
    is_default    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE test_categories (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(120) NOT NULL,
    department          VARCHAR(120) NULL,
    description         VARCHAR(255) NULL,
    report_template_id  INT UNSIGNED NULL,
    sort_order          INT NOT NULL DEFAULT 0,
    is_active           TINYINT(1) NOT NULL DEFAULT 1,
    created_at          DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tc_name (name),
    CONSTRAINT fk_tc_template FOREIGN KEY (report_template_id) REFERENCES report_templates(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tests (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id          INT UNSIGNED NOT NULL,
    code                 VARCHAR(30)  NOT NULL,
    name                 VARCHAR(190) NOT NULL,
    department           VARCHAR(120) NULL,
    sample_type          VARCHAR(80)  NULL,
    container_type       VARCHAR(80)  NULL,
    sample_requirements  VARCHAR(500) NULL,
    method               VARCHAR(190) NULL,
    processing_time      VARCHAR(60)  NULL,
    tat_hours            SMALLINT UNSIGNED NULL,
    price                DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description          TEXT NULL,
    default_interpretation TEXT NULL,
    report_template_id   INT UNSIGNED NULL,
    print_new_page       TINYINT(1) NOT NULL DEFAULT 0,
    sort_order           INT NOT NULL DEFAULT 0,
    is_active            TINYINT(1) NOT NULL DEFAULT 1,
    deleted_at           DATETIME NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tests_code (code),
    KEY idx_tests_name (name),
    KEY idx_tests_category (category_id),
    CONSTRAINT fk_tests_category FOREIGN KEY (category_id) REFERENCES test_categories(id),
    CONSTRAINT fk_tests_template FOREIGN KEY (report_template_id) REFERENCES report_templates(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- result_type: numeric | text | textarea | select | posneg | calculated
-- formula (calculated only): arithmetic on other parameter codes, e.g. "{WBC} * {NEUT} / 100"
CREATE TABLE test_parameters (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    test_id           INT UNSIGNED NOT NULL,
    code              VARCHAR(40)  NOT NULL,
    name              VARCHAR(190) NOT NULL,
    section_heading   VARCHAR(120) NULL,
    result_type       ENUM('numeric','text','textarea','select','posneg','calculated') NOT NULL DEFAULT 'numeric',
    unit              VARCHAR(40)  NULL,
    options           JSON NULL,
    default_value     VARCHAR(255) NULL,
    decimal_places    TINYINT UNSIGNED NOT NULL DEFAULT 2,
    formula           VARCHAR(255) NULL,
    method            VARCHAR(190) NULL,
    is_required       TINYINT(1) NOT NULL DEFAULT 0,
    is_bold           TINYINT(1) NOT NULL DEFAULT 0,
    sort_order        INT NOT NULL DEFAULT 0,
    is_active         TINYINT(1) NOT NULL DEFAULT 1,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tp_code (test_id, code),
    KEY idx_tp_test (test_id, sort_order),
    CONSTRAINT fk_tp_test FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Age bounds are stored in days (inclusive min, exclusive max). NULL = unbounded.
CREATE TABLE reference_ranges (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parameter_id   INT UNSIGNED NOT NULL,
    gender         ENUM('any','male','female','other') NOT NULL DEFAULT 'any',
    age_min_days   INT UNSIGNED NULL,
    age_max_days   INT UNSIGNED NULL,
    age_unit       ENUM('days','months','years') NOT NULL DEFAULT 'years',
    min_value      DECIMAL(14,4) NULL,
    max_value      DECIMAL(14,4) NULL,
    critical_min   DECIMAL(14,4) NULL,
    critical_max   DECIMAL(14,4) NULL,
    normal_text    VARCHAR(190) NULL,
    display_text   VARCHAR(255) NULL,
    sort_order     INT NOT NULL DEFAULT 0,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rr_param (parameter_id),
    CONSTRAINT fk_rr_param FOREIGN KEY (parameter_id) REFERENCES test_parameters(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE test_packages (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code         VARCHAR(30)  NOT NULL,
    name         VARCHAR(190) NOT NULL,
    description  VARCHAR(500) NULL,
    price        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pkg_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE test_package_items (
    package_id  INT UNSIGNED NOT NULL,
    test_id     INT UNSIGNED NOT NULL,
    PRIMARY KEY (package_id, test_id),
    CONSTRAINT fk_tpi_pkg FOREIGN KEY (package_id) REFERENCES test_packages(id) ON DELETE CASCADE,
    CONSTRAINT fk_tpi_test FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Billing (invoices created before reports so reports can reference them)
-- ---------------------------------------------------------------------
CREATE TABLE invoices (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number   VARCHAR(30) NOT NULL,
    patient_id       INT UNSIGNED NOT NULL,
    doctor_id        INT UNSIGNED NULL,
    invoice_date     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_type    ENUM('fixed','percent') NOT NULL DEFAULT 'fixed',
    discount_value   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_amount  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax_rate         DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    tax_amount       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paid_amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    refunded_amount  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    due_amount       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status           ENUM('unpaid','partial','paid','refunded','cancelled') NOT NULL DEFAULT 'unpaid',
    notes            VARCHAR(500) NULL,
    created_by       INT UNSIGNED NULL,
    cancelled_at     DATETIME NULL,
    cancel_reason    VARCHAR(255) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_inv_number (invoice_number),
    KEY idx_inv_patient (patient_id),
    KEY idx_inv_date (invoice_date),
    KEY idx_inv_status (status),
    CONSTRAINT fk_inv_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_inv_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
    CONSTRAINT fk_inv_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoice_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id   INT UNSIGNED NOT NULL,
    test_id      INT UNSIGNED NULL,
    package_id   INT UNSIGNED NULL,
    description  VARCHAR(255) NOT NULL,
    quantity     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    unit_price   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    amount       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    KEY idx_ii_invoice (invoice_id),
    CONSTRAINT fk_ii_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_ii_test FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE SET NULL,
    CONSTRAINT fk_ii_pkg FOREIGN KEY (package_id) REFERENCES test_packages(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id      INT UNSIGNED NOT NULL,
    receipt_number  VARCHAR(30) NOT NULL,
    type            ENUM('payment','refund') NOT NULL DEFAULT 'payment',
    amount          DECIMAL(12,2) NOT NULL,
    method          ENUM('cash','upi','card','bank_transfer','other') NOT NULL DEFAULT 'cash',
    reference_no    VARCHAR(100) NULL,
    notes           VARCHAR(255) NULL,
    received_by     INT UNSIGNED NULL,
    paid_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pay_receipt (receipt_number),
    KEY idx_pay_invoice (invoice_id),
    KEY idx_pay_date (paid_at),
    CONSTRAINT fk_pay_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id),
    CONSTRAINT fk_pay_user FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Reports
-- ---------------------------------------------------------------------
CREATE TABLE reports (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_number        VARCHAR(30)  NOT NULL,
    public_uid           CHAR(32)     NOT NULL,
    patient_id           INT UNSIGNED NOT NULL,
    doctor_id            INT UNSIGNED NULL,
    invoice_id           INT UNSIGNED NULL,
    template_id          INT UNSIGNED NULL,
    status               ENUM('draft','pending_verification','verified','finalized','cancelled') NOT NULL DEFAULT 'draft',
    patient_name         VARCHAR(150) NOT NULL,
    patient_gender       ENUM('male','female','other') NOT NULL,
    patient_age_days     INT UNSIGNED NOT NULL DEFAULT 0,
    patient_age_text     VARCHAR(40)  NOT NULL,
    sample_collected_at  DATETIME NULL,
    sample_received_at   DATETIME NULL,
    clinical_notes       TEXT NULL,
    remarks              TEXT NULL,
    interpretation       TEXT NULL,
    technician_id        INT UNSIGNED NULL,
    submitted_at         DATETIME NULL,
    verified_by          INT UNSIGNED NULL,
    verified_at          DATETIME NULL,
    finalized_by         INT UNSIGNED NULL,
    finalized_at         DATETIME NULL,
    reported_at          DATETIME NULL,
    delivered_at         DATETIME NULL,
    cancelled_by         INT UNSIGNED NULL,
    cancelled_at         DATETIME NULL,
    cancel_reason        VARCHAR(500) NULL,
    current_version      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    amendment_reason     VARCHAR(500) NULL,
    created_by           INT UNSIGNED NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reports_number (report_number),
    UNIQUE KEY uq_reports_uid (public_uid),
    KEY idx_reports_patient (patient_id),
    KEY idx_reports_status (status),
    KEY idx_reports_created (created_at),
    KEY idx_reports_doctor (doctor_id),
    CONSTRAINT fk_reports_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_reports_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_template FOREIGN KEY (template_id) REFERENCES report_templates(id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_tech FOREIGN KEY (technician_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_finalizer FOREIGN KEY (finalized_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Test rows are snapshots: names/prices are copied so later catalogue edits never alter old reports.
CREATE TABLE report_tests (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id       INT UNSIGNED NOT NULL,
    test_id         INT UNSIGNED NULL,
    test_code       VARCHAR(30)  NOT NULL,
    test_name       VARCHAR(190) NOT NULL,
    category_name   VARCHAR(120) NULL,
    sample_type     VARCHAR(80)  NULL,
    method          VARCHAR(190) NULL,
    price           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    remarks         TEXT NULL,
    interpretation  TEXT NULL,
    print_new_page  TINYINT(1) NOT NULL DEFAULT 0,
    sort_order      INT NOT NULL DEFAULT 0,
    KEY idx_rt_report (report_id),
    CONSTRAINT fk_rt_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_rt_test FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reference range is resolved for the patient's age/gender at report creation and stored here.
CREATE TABLE report_results (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id       INT UNSIGNED NOT NULL,
    report_test_id  INT UNSIGNED NOT NULL,
    parameter_id    INT UNSIGNED NULL,
    parameter_code  VARCHAR(40)  NOT NULL,
    parameter_name  VARCHAR(190) NOT NULL,
    section_heading VARCHAR(120) NULL,
    result_type     VARCHAR(20)  NOT NULL,
    options         JSON NULL,
    formula         VARCHAR(255) NULL,
    decimal_places  TINYINT UNSIGNED NOT NULL DEFAULT 2,
    value           TEXT NULL,
    numeric_value   DECIMAL(14,4) NULL,
    unit            VARCHAR(40)  NULL,
    reference_text  VARCHAR(255) NULL,
    ref_min         DECIMAL(14,4) NULL,
    ref_max         DECIMAL(14,4) NULL,
    critical_min    DECIMAL(14,4) NULL,
    critical_max    DECIMAL(14,4) NULL,
    normal_text     VARCHAR(190) NULL,
    flag            VARCHAR(4)   NULL,
    is_bold         TINYINT(1) NOT NULL DEFAULT 0,
    is_required     TINYINT(1) NOT NULL DEFAULT 0,
    sort_order      INT NOT NULL DEFAULT 0,
    updated_by      INT UNSIGNED NULL,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rr_report (report_id),
    KEY idx_rr_rtest (report_test_id),
    CONSTRAINT fk_res_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_res_rtest FOREIGN KEY (report_test_id) REFERENCES report_tests(id) ON DELETE CASCADE,
    CONSTRAINT fk_res_param FOREIGN KEY (parameter_id) REFERENCES test_parameters(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Immutable snapshot written every time a report is finalized (v1, v2 after amendment, ...)
CREATE TABLE report_versions (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id        INT UNSIGNED NOT NULL,
    version_no       SMALLINT UNSIGNED NOT NULL,
    snapshot         JSON NOT NULL,
    pdf_path         VARCHAR(255) NULL,
    pdf_sha256       CHAR(64) NULL,
    change_reason    VARCHAR(500) NULL,
    finalized_by     INT UNSIGNED NULL,
    finalized_at     DATETIME NOT NULL,
    superseded_at    DATETIME NULL,
    superseded_by    INT UNSIGNED NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rv (report_id, version_no),
    CONSTRAINT fk_rv_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_rv_user FOREIGN KEY (finalized_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE invoices ADD COLUMN report_id INT UNSIGNED NULL AFTER doctor_id,
    ADD CONSTRAINT fk_inv_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL;

-- ---------------------------------------------------------------------
-- Samples
-- ---------------------------------------------------------------------
CREATE TABLE samples (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sample_code       VARCHAR(30)  NOT NULL,
    patient_id        INT UNSIGNED NOT NULL,
    report_id         INT UNSIGNED NULL,
    sample_type       VARCHAR(80)  NOT NULL,
    container_type    VARCHAR(80)  NULL,
    tests_summary     VARCHAR(500) NULL,
    status            ENUM('pending_collection','collected','received','processing','completed','rejected') NOT NULL DEFAULT 'pending_collection',
    collected_at      DATETIME NULL,
    collected_by      INT UNSIGNED NULL,
    received_at       DATETIME NULL,
    received_by       INT UNSIGNED NULL,
    processing_at     DATETIME NULL,
    completed_at      DATETIME NULL,
    rejected_at       DATETIME NULL,
    rejection_reason  VARCHAR(255) NULL,
    notes             VARCHAR(500) NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_samples_code (sample_code),
    KEY idx_samples_status (status),
    KEY idx_samples_report (report_id),
    KEY idx_samples_patient (patient_id),
    CONSTRAINT fk_samples_patient FOREIGN KEY (patient_id) REFERENCES patients(id),
    CONSTRAINT fk_samples_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL,
    CONSTRAINT fk_samples_collector FOREIGN KEY (collected_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_samples_receiver FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Notifications
-- ---------------------------------------------------------------------
CREATE TABLE notification_templates (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    channel            ENUM('whatsapp','sms','email') NOT NULL,
    event              VARCHAR(40)  NOT NULL,
    name               VARCHAR(120) NOT NULL,
    subject            VARCHAR(255) NULL,
    body               TEXT NOT NULL,
    wa_template_name   VARCHAR(120) NULL,
    wa_language        VARCHAR(10)  NULL,
    wa_params          JSON NULL,
    dlt_template_id    VARCHAR(40)  NULL,
    is_active          TINYINT(1) NOT NULL DEFAULT 1,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_nt (channel, event)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    channel              ENUM('whatsapp','sms','email') NOT NULL,
    event                VARCHAR(40)  NOT NULL,
    recipient            VARCHAR(190) NOT NULL,
    patient_id           INT UNSIGNED NULL,
    report_id            INT UNSIGNED NULL,
    user_id              INT UNSIGNED NULL,
    subject              VARCHAR(255) NULL,
    body                 TEXT NULL,
    payload              JSON NULL,
    status               ENUM('pending','sent','delivered','read','failed') NOT NULL DEFAULT 'pending',
    attempts             TINYINT UNSIGNED NOT NULL DEFAULT 0,
    provider             VARCHAR(40)  NULL,
    provider_message_id  VARCHAR(190) NULL,
    last_error           VARCHAR(1000) NULL,
    sent_at              DATETIME NULL,
    delivered_at         DATETIME NULL,
    created_by           INT UNSIGNED NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_notif_status (status),
    KEY idx_notif_report (report_id),
    KEY idx_notif_provider_msg (provider_message_id),
    KEY idx_notif_created (created_at),
    CONSTRAINT fk_notif_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL,
    CONSTRAINT fk_notif_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_logs (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notification_id  BIGINT UNSIGNED NOT NULL,
    attempt_no       TINYINT UNSIGNED NOT NULL DEFAULT 1,
    status           VARCHAR(20) NOT NULL,
    http_code        SMALLINT NULL,
    response         TEXT NULL,
    error            VARCHAR(1000) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_nl_notif (notification_id),
    CONSTRAINT fk_nl_notif FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Secure one-time report links (only SHA-256 of the token is stored)
-- ---------------------------------------------------------------------
CREATE TABLE download_tokens (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id     INT UNSIGNED NOT NULL,
    token_hash    CHAR(64) NOT NULL,
    channel       VARCHAR(20) NULL,
    expires_at    DATETIME NOT NULL,
    used_at       DATETIME NULL,
    used_ip       VARCHAR(45) NULL,
    failed_checks TINYINT UNSIGNED NOT NULL DEFAULT 0,
    revoked_at    DATETIME NULL,
    created_by    INT UNSIGNED NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_dt_hash (token_hash),
    KEY idx_dt_report (report_id),
    KEY idx_dt_expires (expires_at),
    CONSTRAINT fk_dt_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_dt_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_access_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_id    INT UNSIGNED NULL,
    token_id     BIGINT UNSIGNED NULL,
    user_id      INT UNSIGNED NULL,
    access_type  VARCHAR(30) NOT NULL,
    success      TINYINT(1) NOT NULL DEFAULT 1,
    reason       VARCHAR(190) NULL,
    ip_address   VARCHAR(45) NULL,
    user_agent   VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ral_report (report_id),
    KEY idx_ral_created (created_at),
    CONSTRAINT fk_ral_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL,
    CONSTRAINT fk_ral_token FOREIGN KEY (token_id) REFERENCES download_tokens(id) ON DELETE SET NULL,
    CONSTRAINT fk_ral_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
