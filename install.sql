-- ============================================================
--  Creative Agency — Install Database (gabungan schema + migration)
--  Jalankan file ini SEKALI SAJA di MySQL (phpMyAdmin > tab SQL > Go)
--  Gabungan dari schema.sql + migrations.sql, urutan tetap dijaga.
-- ============================================================

-- ============================================================
--  Creative Agency Professional Services - Database Schema
--  Engine: MySQL 8.x | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS creative_agency
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE creative_agency;

-- -------------------------------------------------------
-- 1. USERS (klien yang mendaftar)
-- -------------------------------------------------------
CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    phone       VARCHAR(20)   DEFAULT NULL,
    avatar      VARCHAR(255)  DEFAULT NULL,
    role        ENUM('client','admin') NOT NULL DEFAULT 'client',
    is_verified TINYINT(1)    NOT NULL DEFAULT 0,
    verify_token VARCHAR(64)  DEFAULT NULL,
    reset_token  VARCHAR(64)  DEFAULT NULL,
    reset_expires DATETIME    DEFAULT NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 2. SERVICE CATEGORIES
-- -------------------------------------------------------
CREATE TABLE service_categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)   NOT NULL,
    slug        VARCHAR(80)   NOT NULL UNIQUE,
    icon        VARCHAR(50)   DEFAULT NULL,   -- FontAwesome class or emoji
    description TEXT          DEFAULT NULL,
    sort_order  TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 3. SERVICES (paket layanan)
-- -------------------------------------------------------
CREATE TABLE services (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id     INT UNSIGNED NOT NULL,
    name            VARCHAR(120) NOT NULL,
    slug            VARCHAR(120) NOT NULL UNIQUE,
    short_desc      VARCHAR(255) DEFAULT NULL,
    description     TEXT         DEFAULT NULL,
    price           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    price_type      ENUM('fixed','starting_from','custom') NOT NULL DEFAULT 'fixed',
    delivery_days   TINYINT UNSIGNED DEFAULT NULL,
    thumbnail       VARCHAR(255) DEFAULT NULL,
    is_active       TINYINT(1)  NOT NULL DEFAULT 1,
    sort_order      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 4. SERVICE FEATURES (fitur per paket)
-- -------------------------------------------------------
CREATE TABLE service_features (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_id  INT UNSIGNED NOT NULL,
    feature     VARCHAR(150) NOT NULL,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 5. ORDERS (pemesanan jasa)
-- -------------------------------------------------------
CREATE TABLE orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code      VARCHAR(30)  NOT NULL UNIQUE,  -- e.g. ORD-20250625-0001
    user_id         INT UNSIGNED NOT NULL,
    service_id      INT UNSIGNED NOT NULL,
    brief           TEXT         DEFAULT NULL,      -- brief dari klien
    attachments     JSON         DEFAULT NULL,      -- file paths JSON array
    subtotal        DECIMAL(12,2) NOT NULL,
    discount        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total           DECIMAL(12,2) NOT NULL,
    status          ENUM('pending','confirmed','in_progress','revision','completed','cancelled')
                    NOT NULL DEFAULT 'pending',
    deadline        DATE         DEFAULT NULL,
    notes           TEXT         DEFAULT NULL,      -- catatan admin
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 6. PAYMENTS (integrasi payment gateway)
-- -------------------------------------------------------
CREATE TABLE payments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED NOT NULL UNIQUE,
    gateway         ENUM('midtrans','xendit','manual') NOT NULL DEFAULT 'midtrans',
    transaction_id  VARCHAR(100) DEFAULT NULL,      -- ID dari gateway
    payment_method  VARCHAR(50)  DEFAULT NULL,      -- bank_transfer, gopay, qris, dll
    amount          DECIMAL(12,2) NOT NULL,
    status          ENUM('pending','paid','expired','failed','refunded')
                    NOT NULL DEFAULT 'pending',
    paid_at         DATETIME     DEFAULT NULL,
    gateway_payload JSON         DEFAULT NULL,      -- raw response dari gateway
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 7. PORTFOLIO
-- -------------------------------------------------------
CREATE TABLE portfolio (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED DEFAULT NULL,
    title       VARCHAR(120) NOT NULL,
    slug        VARCHAR(120) NOT NULL UNIQUE,
    client_name VARCHAR(100) DEFAULT NULL,
    year        SMALLINT UNSIGNED DEFAULT NULL,
    description TEXT         DEFAULT NULL,
    challenge   TEXT         DEFAULT NULL,
    solution    TEXT         DEFAULT NULL,
    result      TEXT         DEFAULT NULL,
    services_used VARCHAR(255) DEFAULT NULL,
    duration    VARCHAR(50)  DEFAULT NULL,
    cover_image VARCHAR(255) NOT NULL,
    images      JSON         DEFAULT NULL,
    tags        VARCHAR(255) DEFAULT NULL,
    meta_title  VARCHAR(160) DEFAULT NULL,
    meta_description VARCHAR(255) DEFAULT NULL,
    is_featured TINYINT(1)  NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    is_sample   TINYINT(1)  NOT NULL DEFAULT 0,
    sort_order  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_portfolio_published (is_published),
    FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 8. TESTIMONIALS
-- -------------------------------------------------------
CREATE TABLE testimonials (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED DEFAULT NULL,
    client_name VARCHAR(100) NOT NULL,
    client_title VARCHAR(100) DEFAULT NULL,
    avatar      VARCHAR(255) DEFAULT NULL,
    content     TEXT         NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL DEFAULT 5,
    is_featured TINYINT(1)  NOT NULL DEFAULT 0,
    is_sample   TINYINT(1)  NOT NULL DEFAULT 0,
    created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
-- Ulasan klien per pesanan (maks. satu per pesanan); hanya yang diizinkan klien boleh tampil publik.
ALTER TABLE testimonials ADD COLUMN IF NOT EXISTS order_id INT UNSIGNED DEFAULT NULL AFTER user_id;
ALTER TABLE testimonials ADD COLUMN IF NOT EXISTS consent_public TINYINT(1) NOT NULL DEFAULT 1 AFTER is_sample;
DROP INDEX IF EXISTS uq_testimonials_order ON testimonials;
CREATE UNIQUE INDEX uq_testimonials_order ON testimonials(order_id);
ALTER TABLE testimonials DROP FOREIGN KEY IF EXISTS fk_testimonials_order;
ALTER TABLE testimonials ADD CONSTRAINT fk_testimonials_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL;

-- -------------------------------------------------------
-- 9. MESSAGES / CONTACT FORM
-- -------------------------------------------------------
CREATE TABLE messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED DEFAULT NULL,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    company     VARCHAR(150) DEFAULT NULL,
    phone       VARCHAR(30)  DEFAULT NULL,
    subject     VARCHAR(200) DEFAULT NULL,
    budget      VARCHAR(50)  DEFAULT NULL,
    body        TEXT         NOT NULL,
    is_read     TINYINT(1)  NOT NULL DEFAULT 0,
    created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- 10. SITE SETTINGS (key-value config)
-- -------------------------------------------------------
CREATE TABLE settings (
    `key`   VARCHAR(80)  NOT NULL PRIMARY KEY,
    `value` TEXT         DEFAULT NULL
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin user. Password sengaja '!' (tidak bisa dipakai login) — set password sendiri
-- setelah import, lihat README bagian "Akun Admin Pertama".
INSERT INTO users (name, email, password, role, is_verified) VALUES
('Admin Agency', 'admin@creativeagency.id',
 '!',
 'admin', 1);

-- Kategori layanan
INSERT INTO service_categories (name, slug, icon, sort_order) VALUES
('Branding & Identity',    'branding',    '✦', 1),
('UI/UX Design',           'uiux',        '◈', 2),
('Social Media Design',    'socmed',      '◉', 3),
('Motion & Video',         'motion',      '◎', 4),
('Print & Merchandise',    'print',       '◆', 5);

-- Contoh layanan
INSERT INTO services (category_id, name, slug, short_desc, price, price_type, delivery_days, is_active) VALUES
(1, 'Brand Identity Starter', 'brand-identity-starter',
 'Logo + color palette + typography guide', 1500000, 'fixed', 7, 1),
(1, 'Full Brand System', 'full-brand-system',
 'Logo, brand guideline lengkap, stationery, mockup', 4500000, 'starting_from', 14, 1),
(2, 'Landing Page Design', 'landing-page-design',
 'Desain UI landing page 1–5 section, Figma deliverable', 1200000, 'fixed', 5, 1),
(2, 'Mobile App UI', 'mobile-app-ui',
 'Desain UI aplikasi mobile hingga 15 screen', 3500000, 'starting_from', 14, 1),
(3, 'Social Media Pack', 'social-media-pack',
 '10 template feed + 5 story, editable Canva/Figma', 750000, 'fixed', 3, 1);

-- Fitur layanan (Brand Identity Starter)
INSERT INTO service_features (service_id, feature) VALUES
(1, 'Logo (3 konsep awal)'),
(1, 'Revisi 2x'),
(1, 'Color palette + tipografi'),
(1, 'File PNG, SVG, PDF');

-- Fitur layanan (Full Brand System)
INSERT INTO service_features (service_id, feature) VALUES
(2, 'Semua fitur Starter'),
(2, 'Brand Guideline PDF'),
(2, 'Stationery design (KTP, amplop, kartu nama)'),
(2, 'Mockup presentasi'),
(2, 'Revisi sesuai paket');


INSERT INTO service_categories (name, slug, icon, sort_order)
VALUES ('Web Development', 'webdev', '⌘', 6)
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO services (category_id, name, slug, short_desc, description, price, price_type, delivery_days, is_active, sort_order)
VALUES
((SELECT id FROM service_categories WHERE slug = 'webdev'), 'Front End Development', 'front-end-development',
 'Ubah desain Figma menjadi website responsif yang cepat dan siap online',
 'Kami membangun tampilan website dari desain Anda (atau desain dari tim kami) menjadi kode HTML, CSS, dan JavaScript yang rapi, responsif di semua perangkat, dan dioptimalkan untuk kecepatan serta SEO dasar.',
 3500000, 'starting_from', 14, 1, 0),
((SELECT id FROM service_categories WHERE slug = 'webdev'), 'Back End Development', 'back-end-development',
 'Sistem, database, dan API yang aman untuk website atau aplikasi Anda',
 'Kami membangun logika server, database, panel admin, dan REST API yang aman dan mudah dikembangkan, lengkap dengan autentikasi pengguna dan dokumentasi untuk tim Anda.',
 5000000, 'starting_from', 21, 1, 0)
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO service_features (service_id, feature)
SELECT s.id, f.feature
FROM services s
JOIN (
    SELECT 'front-end-development' AS slug, 'Slicing desain Figma ke HTML/CSS/JS' AS feature UNION ALL
    SELECT 'front-end-development', 'Responsif desktop, tablet, dan mobile' UNION ALL
    SELECT 'front-end-development', 'Optimasi kecepatan & SEO dasar' UNION ALL
    SELECT 'front-end-development', 'Hingga 5 halaman' UNION ALL
    SELECT 'front-end-development', 'Revisi sesuai paket' UNION ALL
    SELECT 'back-end-development', 'Desain database & REST API' UNION ALL
    SELECT 'back-end-development', 'Login & manajemen pengguna' UNION ALL
    SELECT 'back-end-development', 'Panel admin untuk kelola konten' UNION ALL
    SELECT 'back-end-development', 'Keamanan dasar (validasi, hashing, proteksi CSRF)' UNION ALL
    SELECT 'back-end-development', 'Dokumentasi API & serah terima source code'
) f ON f.slug = s.slug
WHERE NOT EXISTS (SELECT 1 FROM service_features sf WHERE sf.service_id = s.id);

-- Settings default
INSERT INTO settings (`key`, `value`) VALUES
('site_name',         'BTMD'),
('site_tagline',      'Desain & Web Development untuk Bisnis yang Ingin Tumbuh'),
('site_email',        'hello@creativeagency.id'),
('site_phone',        '+62 812-3456-7890'),
('site_whatsapp',     '6281234567890'),
('site_address',      'Jl. Kemang Raya No. 12B, Jakarta Selatan, 12730'),
('site_hours_office', 'Senin–Jumat 09.00–17.00 WIB'),
('site_hours_wa',     'Setiap hari 08.00–21.00 WIB'),
('site_maps_query',   'Jl. Kemang Raya No. 12B Jakarta Selatan'),
('site_meeting_url',  ''),
('midtrans_env',      'sandbox'),
('currency',          'IDR');


-- ============================================================
--  Bagian di bawah ini isinya dari migrations.sql
--  (RBAC: role designer/manager/finance/owner, assignment, audit log,
--   notifications, dan kolom inquiry_type di form kontak)
-- ============================================================

-- ============================================================
--  Creative Agency RBAC Migration - Phase 1 & 2
--  Implementasi Role-Based Access Control (RBAC)
-- ============================================================

-- Phase 1: Client/Admin/Owner roles
-- -------------------------------------------------------

-- 1. Perluas tabel users dengan kolom RBAC
-- Pastikan kolom role memakai ENUM terbaru (schema lama mungkin hanya 'client','admin')
ALTER TABLE users MODIFY COLUMN role ENUM('client','designer','manager','finance','cs','admin','owner') NOT NULL DEFAULT 'client';
ALTER TABLE users ADD COLUMN IF NOT EXISTS department VARCHAR(50) DEFAULT NULL AFTER role;
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER department;
ALTER TABLE users ADD COLUMN IF NOT EXISTS hire_date DATE DEFAULT NULL AFTER is_active;
ALTER TABLE users ADD COLUMN IF NOT EXISTS salary DECIMAL(12,2) DEFAULT NULL AFTER hire_date;

-- Create index untuk role dan department untuk query yang lebih cepat
DROP INDEX IF EXISTS idx_users_role ON users;
CREATE INDEX idx_users_role ON users(role);
DROP INDEX IF EXISTS idx_users_department ON users;
CREATE INDEX idx_users_department ON users(department);

-- -------------------------------------------------------
-- Phase 2: Designer/Manager roles dengan order assignment
-- -------------------------------------------------------

-- 2. Perluas tabel orders dengan assignment fields
ALTER TABLE orders ADD COLUMN IF NOT EXISTS assigned_to INT UNSIGNED DEFAULT NULL AFTER notes;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS manager_id INT UNSIGNED DEFAULT NULL AFTER assigned_to;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium' AFTER manager_id;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS deadline_date DATE DEFAULT NULL AFTER priority;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS revision_count TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER deadline_date;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS max_revisions TINYINT UNSIGNED NOT NULL DEFAULT 2 AFTER revision_count;
-- Klien meninjau hasil sebelum selesai; catatan revisi terakhir dari klien.
ALTER TABLE orders MODIFY status ENUM('pending','confirmed','in_progress','revision','client_review','completed','cancelled') NOT NULL DEFAULT 'pending';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS revision_note TEXT DEFAULT NULL AFTER max_revisions;
-- Kapan klien diingatkan untuk meninjau hasil (bin/daily.php); kosong lagi tiap status berubah.
ALTER TABLE orders ADD COLUMN IF NOT EXISTS review_reminded_at DATETIME DEFAULT NULL AFTER revision_note;

-- Foreign keys untuk assigned_to dan manager_id
ALTER TABLE orders DROP FOREIGN KEY IF EXISTS fk_orders_assigned_to;
ALTER TABLE orders DROP FOREIGN KEY IF EXISTS fk_orders_manager_id;

-- Create indexes untuk performance
DROP INDEX IF EXISTS idx_orders_assigned_to ON orders;
CREATE INDEX idx_orders_assigned_to ON orders(assigned_to);
DROP INDEX IF EXISTS idx_orders_manager_id ON orders;
CREATE INDEX idx_orders_manager_id ON orders(manager_id);
DROP INDEX IF EXISTS idx_orders_priority ON orders;
CREATE INDEX idx_orders_priority ON orders(priority);
ALTER TABLE orders ADD CONSTRAINT fk_orders_assigned_to FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE orders ADD CONSTRAINT fk_orders_manager_id FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL;


-- -------------------------------------------------------
-- 3. Perluas tabel payments dengan finance tracking
-- -------------------------------------------------------
ALTER TABLE payments ADD COLUMN IF NOT EXISTS invoice_number VARCHAR(50) DEFAULT NULL AFTER gateway_payload;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS paid_date DATETIME DEFAULT NULL AFTER invoice_number;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS approver_id INT UNSIGNED DEFAULT NULL AFTER paid_date;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL AFTER approver_id;
-- Bukti transfer dari klien; file di storage/ (privat), bukan public/uploads.
ALTER TABLE payments ADD COLUMN IF NOT EXISTS proof_path VARCHAR(255) DEFAULT NULL AFTER notes;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS proof_uploaded_at DATETIME DEFAULT NULL AFTER proof_path;
-- Pengembalian dana (penuh atau sebagian) untuk pesanan lunas yang dibatalkan.
ALTER TABLE payments ADD COLUMN IF NOT EXISTS refund_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER proof_uploaded_at;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS refund_date DATE DEFAULT NULL AFTER refund_amount;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS refund_note TEXT DEFAULT NULL AFTER refund_date;

-- Foreign key untuk approver
ALTER TABLE payments DROP FOREIGN KEY IF EXISTS fk_payments_approver_id;

DROP INDEX IF EXISTS idx_payments_approver_id ON payments;
CREATE INDEX idx_payments_approver_id ON payments(approver_id);
ALTER TABLE payments ADD CONSTRAINT fk_payments_approver_id FOREIGN KEY (approver_id) REFERENCES users(id) ON DELETE SET NULL;

-- -------------------------------------------------------
-- 4. Buat tabel audit log untuk tracking
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    entity_type     VARCHAR(50) NOT NULL,           -- 'order', 'payment', 'service', dll
    entity_id       INT UNSIGNED NOT NULL,
    action          VARCHAR(50) NOT NULL,           -- 'create', 'update', 'delete', 'assign', 'approve'
    old_values      JSON DEFAULT NULL,
    new_values      JSON DEFAULT NULL,
    ip_address      VARCHAR(45) DEFAULT NULL,
    user_agent      VARCHAR(255) DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_entity_type (entity_type),
    INDEX idx_entity_id (entity_id),
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 5. Buat tabel notifications untuk real-time alerts
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    title           VARCHAR(200) NOT NULL,
    message         TEXT DEFAULT NULL,
    type            ENUM('order','payment','assignment','approval','system') NOT NULL DEFAULT 'system',
    related_entity_type VARCHAR(50) DEFAULT NULL,
    related_entity_id   INT UNSIGNED DEFAULT NULL,
    is_read         TINYINT(1) NOT NULL DEFAULT 0,
    read_at         DATETIME DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_unread (user_id, is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Akun staff contoh dipindah ke database/seed_dev_staff.sql (khusus development).

-- Update admin user role menjadi 'owner'
UPDATE users SET role = 'owner' WHERE email = 'admin@creativeagency.id' LIMIT 1;

-- Kategori jenis kebutuhan di form kontak (Klien Baru / Kerja Sama / Karir / Lainnya)
ALTER TABLE messages ADD COLUMN IF NOT EXISTS inquiry_type VARCHAR(50) DEFAULT NULL AFTER user_id;

-- ============================================================
--  Phase 3: Two-Factor Authentication (TOTP)
--  Wajib untuk owner & admin, opsional untuk staff lain.
-- ============================================================

-- Secret TOTP (Base32) — disimpan per user, NULL berarti belum di-setup
ALTER TABLE users ADD COLUMN IF NOT EXISTS twofa_secret   VARCHAR(64)  DEFAULT NULL AFTER salary;
-- 0 = 2FA nonaktif, 1 = 2FA aktif
ALTER TABLE users ADD COLUMN IF NOT EXISTS twofa_enabled  TINYINT(1)   NOT NULL DEFAULT 0 AFTER twofa_secret;
-- JSON array kode recovery yang sudah di-hash (password_hash), dipakai sekali
ALTER TABLE users ADD COLUMN IF NOT EXISTS twofa_recovery TEXT         DEFAULT NULL AFTER twofa_enabled;

-- Batas percobaan login: kegagalan password/2FA berturut-turut & waktu kunci akun
ALTER TABLE users ADD COLUMN IF NOT EXISTS failed_logins  TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER twofa_recovery;
ALTER TABLE users ADD COLUMN IF NOT EXISTS locked_until   DATETIME     DEFAULT NULL AFTER failed_logins;
-- Time-slice TOTP terakhir yang dipakai — kode 2FA yang sama tidak bisa dipakai ulang
ALTER TABLE users ADD COLUMN IF NOT EXISTS twofa_last_slice INT UNSIGNED DEFAULT NULL AFTER twofa_recovery;

-- File hasil desain per pesanan; file fisik di storage/deliverables (privat).
CREATE TABLE IF NOT EXISTS order_files (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id      INT UNSIGNED NOT NULL,
    uploaded_by   INT UNSIGNED DEFAULT NULL,
    path          VARCHAR(255) NOT NULL,
    original_name VARCHAR(150) NOT NULL,
    size_bytes    INT UNSIGNED NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_files_order (order_id),
    CONSTRAINT fk_order_files_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_files_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Diskusi per pesanan antara klien dan tim.
CREATE TABLE IF NOT EXISTS order_comments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id    INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED DEFAULT NULL,
    body        TEXT NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_comments_order (order_id, created_at),
    CONSTRAINT fk_order_comments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Batas percobaan (login, lupa password, registrasi, kontak). key_hash = SHA-256 IP/email.
CREATE TABLE IF NOT EXISTS rate_limits (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket      VARCHAR(30) NOT NULL,
    key_hash    CHAR(64) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_limits_lookup (bucket, key_hash, created_at),
    INDEX idx_rate_limits_created (created_at)
) ENGINE=InnoDB;

-- ============================================================
--  Status: Ready untuk Phase 1 & 2
--  Jalankan script ini di MySQL untuk setup database
-- ============================================================
