-- ============================================================
--  Creative Agency RBAC Migration - Phase 1 & 2
--  Implementasi Role-Based Access Control (RBAC)
-- ============================================================

-- Phase 1: Client/Admin/Owner roles
-- -------------------------------------------------------

-- 1. Perluas tabel users dengan kolom RBAC
-- Pastikan kolom role memakai ENUM terbaru (schema lama mungkin hanya 'client','admin')
-- Role customer service (cs): pesan masuk, buat pesanan, lihat pesanan & invoice.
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

-- ============================================================
--  Phase 4: Portfolio case-study & social proof
--  Menambah kolom studi kasus, status publikasi, dan penanda sampel.
-- ============================================================

-- Portfolio: studi kasus lengkap
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS year            SMALLINT UNSIGNED DEFAULT NULL AFTER client_name;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS challenge       TEXT DEFAULT NULL AFTER description;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS solution        TEXT DEFAULT NULL AFTER challenge;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS result          TEXT DEFAULT NULL AFTER solution;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS services_used   VARCHAR(255) DEFAULT NULL AFTER result;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS duration        VARCHAR(50) DEFAULT NULL AFTER services_used;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS meta_title      VARCHAR(160) DEFAULT NULL AFTER tags;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS meta_description VARCHAR(255) DEFAULT NULL AFTER meta_title;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS is_published    TINYINT(1) NOT NULL DEFAULT 1 AFTER is_featured;
ALTER TABLE portfolio ADD COLUMN IF NOT EXISTS is_sample       TINYINT(1) NOT NULL DEFAULT 0 AFTER is_published;

DROP INDEX IF EXISTS idx_portfolio_published ON portfolio;
CREATE INDEX idx_portfolio_published ON portfolio(is_published);

-- Testimoni: penanda konten contoh
ALTER TABLE testimonials ADD COLUMN IF NOT EXISTS is_sample TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured;
-- Ulasan klien per pesanan (maks. satu per pesanan); hanya yang diizinkan klien boleh tampil publik.
ALTER TABLE testimonials ADD COLUMN IF NOT EXISTS order_id INT UNSIGNED DEFAULT NULL AFTER user_id;
ALTER TABLE testimonials ADD COLUMN IF NOT EXISTS consent_public TINYINT(1) NOT NULL DEFAULT 1 AFTER is_sample;
ALTER TABLE testimonials DROP FOREIGN KEY IF EXISTS fk_testimonials_order;
DROP INDEX IF EXISTS uq_testimonials_order ON testimonials;
CREATE UNIQUE INDEX uq_testimonials_order ON testimonials(order_id);
ALTER TABLE testimonials ADD CONSTRAINT fk_testimonials_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL;

-- ============================================================
--  Phase 5: Selaraskan copy kebijakan layanan
--  "Revisi tak terbatas" tidak lagi dipakai; revisi mengikuti
--  jumlah dan ketentuan paket yang dipilih.
-- ============================================================

UPDATE service_features
SET feature = 'Revisi sesuai paket'
WHERE feature = 'Revisi tak terbatas';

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
