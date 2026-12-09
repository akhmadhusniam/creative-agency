-- ============================================================
--  Layanan Web Development: Front End & Back End
--  Aman dijalankan berulang kali (slug UNIQUE + NOT EXISTS).
-- ============================================================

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
