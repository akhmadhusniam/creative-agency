-- ============================================================
--  Migrasi Desember 2026: lampiran order + rate limiting
--  Aman dijalankan berulang (CREATE TABLE IF NOT EXISTS).
--  Untuk database yang sudah berjalan:
--    mysql -u root -p creative_agency < database/2026_12_attachments_rate_limits.sql
--  Instalasi baru via install.sql sudah menyertakan tabel ini.
-- ============================================================

-- -------------------------------------------------------
-- 5b. Lampiran order (aset/revisi yang diunggah designer)
--     File disimpan di storage/uploads/ (di luar document root) dan
--     hanya bisa diunduh lewat route /orders/{id}/files/{fileId}.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_attachments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED NOT NULL,
    uploaded_by     INT UNSIGNED NOT NULL,
    file_path       VARCHAR(255) NOT NULL,          -- relatif terhadap PRIVATE_UPLOAD_PATH
    original_name   VARCHAR(255) DEFAULT NULL,
    mime_type       VARCHAR(100) DEFAULT NULL,
    file_size       INT UNSIGNED DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)  ON DELETE RESTRICT,
    INDEX idx_order_attachments_order (order_id)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- 5c. Rate limiting (login, 2FA, lupa password, form kontak)
--     Satu baris per percobaan; baris lama dibersihkan otomatis oleh RateLimiter.
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS rate_limits (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket          VARCHAR(40) NOT NULL,           -- 'login_ip', 'login_email', '2fa_user', dll
    identifier      CHAR(64) NOT NULL,              -- SHA-256 dari IP / email / user id
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_limits_lookup (bucket, identifier, created_at),
    INDEX idx_rate_limits_created (created_at)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
