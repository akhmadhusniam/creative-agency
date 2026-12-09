-- ============================================================
--  Harga paket BTMD · Tahap 2 — Naik bertahap (setelah 5 ulasan positif)
--  Jalankan seluruh file ini sekali. Aman diulang (hanya UPDATE).
--  Label "Harga perkenalan" di situs: tampil (settings.pricing_intro = 1).
-- ============================================================

UPDATE services SET price = 950000 WHERE slug = 'brand-identity-starter';
UPDATE services SET price = 2750000 WHERE slug = 'full-brand-system';
UPDATE services SET price = 750000 WHERE slug = 'landing-page-design';
UPDATE services SET price = 2500000 WHERE slug = 'mobile-app-ui';
UPDATE services SET price = 550000 WHERE slug = 'social-media-pack';
UPDATE services SET price = 1900000 WHERE slug = 'front-end-development';
UPDATE services SET price = 3750000 WHERE slug = 'back-end-development';

INSERT INTO settings (`key`, `value`) VALUES ('pricing_intro', '1')
ON DUPLICATE KEY UPDATE `value` = '1';
