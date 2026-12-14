-- ============================================================
--  KHUSUS DEVELOPMENT LOKAL — JANGAN dijalankan di server production.
--  Membuat akun staff contoh dan memberi admin password Admin@1234
--  agar semua portal bisa dicoba. Password ini diketahui umum.
-- ============================================================

-- Password semua akun di bawah: Admin@1234
UPDATE users SET password = '$2y$12$OLt9agt/M62hGkJS.KtHXekCsJkAF8MbKGJE.ufgOuhEJRctnxLte'
WHERE email = 'admin@creativeagency.id' LIMIT 1;

INSERT INTO users (name, email, password, phone, role, department, is_active, is_verified, hire_date)
VALUES
    ('Rizki Designer', 'rizki@creativeagency.id', '$2y$12$OLt9agt/M62hGkJS.KtHXekCsJkAF8MbKGJE.ufgOuhEJRctnxLte',
     '081234567890', 'designer', 'Design', 1, 1, '2024-01-15'),
    ('Sinta Manager', 'sinta@creativeagency.id', '$2y$12$OLt9agt/M62hGkJS.KtHXekCsJkAF8MbKGJE.ufgOuhEJRctnxLte',
     '081234567891', 'manager', 'Operations', 1, 1, '2024-01-10'),
    ('Budi Finance', 'budi@creativeagency.id', '$2y$12$OLt9agt/M62hGkJS.KtHXekCsJkAF8MbKGJE.ufgOuhEJRctnxLte',
     '081234567892', 'finance', 'Finance', 1, 1, '2024-01-12'),
    ('Citra CS', 'citra@creativeagency.id', '$2y$12$OLt9agt/M62hGkJS.KtHXekCsJkAF8MbKGJE.ufgOuhEJRctnxLte',
     '081234567893', 'cs', 'Customer Service', 1, 1, '2024-02-01')
ON DUPLICATE KEY UPDATE role = VALUES(role), department = VALUES(department), is_active = 1;
