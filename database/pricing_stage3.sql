-- ============================================================
--  Harga paket BTMD · Tahap 3 — Harga normal (setelah 10 ulasan positif + portfolio asli)
--  Jalankan seluruh file ini sekali. Aman diulang (hanya UPDATE).
--  Label "Harga perkenalan" di situs: disembunyikan (settings.pricing_intro = 0).
-- ============================================================

UPDATE services SET price = 1250000 WHERE slug = 'brand-identity-starter';
UPDATE services SET price = 3500000 WHERE slug = 'full-brand-system';
UPDATE services SET price = 950000 WHERE slug = 'landing-page-design';
UPDATE services SET price = 3000000 WHERE slug = 'mobile-app-ui';
UPDATE services SET price = 650000 WHERE slug = 'social-media-pack';
UPDATE services SET price = 2500000 WHERE slug = 'front-end-development';
UPDATE services SET price = 4500000 WHERE slug = 'back-end-development';

INSERT INTO settings (`key`, `value`) VALUES ('pricing_intro', '0')
ON DUPLICATE KEY UPDATE `value` = '0';
