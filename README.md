# Creative Studio — Website Jasa Desain Profesional

Aplikasi web jasa desain profesional berbasis PHP + MySQL dengan sistem order, autentikasi klien, dan integrasi payment gateway.

---

## Stack Teknologi

| Layer       | Teknologi                          |
|-------------|-------------------------------------|
| Backend     | PHP 8.1+ (no framework, MVC manual) |
| Database    | MySQL 8.x                           |
| Frontend    | HTML5, CSS3, Vanilla JS              |
| Payment     | Midtrans Snap + Xendit Invoice       |
| Web Server  | Apache 2.4 + mod_rewrite             |

---

## Struktur Direktori

```
creative-agency/
├── app/
│   ├── controllers/        # AuthController, PageController, ClientController, ...
│   ├── models/             # User (model lain akan ditambah di fase berikutnya)
│   ├── views/              # Template PHP (auth/, client/, admin/, partials/, ...)
│   └── helpers/            # Session, Validator, Site, RolePermission, ...
├── config/
│   ├── app.php             # Konstanta, loader .env, konfigurasi global
│   └── database.php        # PDO singleton
├── database/
│   ├── migrations.sql      # ALTER + tabel audit_logs/notifications + kolom portfolio
│   ├── 2026_12_attachments_rate_limits.sql  # Tabel order_attachments + rate_limits
│   └── seed_sample_content.sql  # 3 portfolio + 3 testimoni contoh (is_sample = 1)
├── public/                 # Document root (satu-satunya folder publik)
│   ├── index.php           # Front controller & router
│   ├── .htaccess
│   └── uploads/            # File upload publik (cover portofolio, thumbnail)
├── storage/uploads/        # File privat (aset order klien), diunduh lewat /orders/{id}/files/{fileId}
├── install.sql             # Schema + seed + migrations (gabungan, sekali import)
└── schema.sql              # Alternatif schema awal (tanpa migrations)
```

> Catatan: styling saat ini **di-inline** di tiap view (`<style>` + `partials/base-styles.php`), belum dipisah ke file CSS/JS eksternal.

---

## Cara Setup

### 1. Clone & Konfigurasi

```bash
git clone <repo-url> creative-agency
cd creative-agency
```

Salin `.env.example` ke `.env` lalu isi:

```env
APP_ENV=development
APP_URL=http://localhost/creative-agency/public

DB_HOST=localhost
DB_PORT=3306
DB_NAME=creative_agency
DB_USER=root
DB_PASS=

MIDTRANS_SERVER_KEY=SB-Mid-server-xxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxx
MIDTRANS_ENV=sandbox

XENDIT_SECRET_KEY=xnd_development_xxxx
```

### 2. Import Database

```bash
mysql -u root -p < install.sql
```

Untuk database yang sudah berjalan, jalankan migrasi lalu (opsional) isi konten contoh:

```bash
mysql -u root -p creative_agency < database/migrations.sql
mysql -u root -p creative_agency < database/seed_sample_content.sql
```

Jika database sudah pernah dimigrasi sebelumnya, cukup tambahkan tabel baru
(lampiran order dan rate limiting):

```bash
mysql -u root -p creative_agency < database/2026_12_attachments_rate_limits.sql
```

Pastikan folder `storage/` bisa ditulis oleh user web server (mis. `www-data`);
aset order klien disimpan di `storage/uploads/` dan tidak bisa diakses langsung lewat URL.

Semua portfolio/testimoni contoh ditandai `is_sample = 1` dan tampil dengan badge
**Sampel**/**Contoh**. Hapus atau ganti lewat `/admin/portfolio` setelah konten asli siap.

### 3. Set Document Root Apache

```apache
DocumentRoot /var/www/html/creative-agency/public
```

Atau gunakan Virtual Host:

```apache
<VirtualHost *:80>
    ServerName creative.local
    DocumentRoot /var/www/html/creative-agency/public
    <Directory /var/www/html/creative-agency/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### 4. Permission Upload

```bash
chmod -R 755 public/uploads/
```

---

## Akun Default

| Role    | Email                    | Password    |
|---------|--------------------------|-------------|
| Owner   | admin@creativeagency.id  | Admin@1234  |
| Designer| rizki@creativeagency.id  | Admin@1234  |
| Manager | sinta@creativeagency.id  | Admin@1234  |
| Finance | budi@creativeagency.id   | Admin@1234  |

> **Ganti password admin setelah pertama login!**

---

## Portal Staff & 2FA

Staff dan klien masuk lewat **satu halaman** di **`/login`**. Setelah autentikasi
(termasuk 2FA bila aktif), pengguna diarahkan otomatis ke dashboard sesuai role.
Route lama `/admin/login` dialihkan otomatis ke `/login`.

- **2FA (TOTP) wajib untuk role `owner` dan `admin`.** Saat login pertama, akun
  dipaksa melakukan enrolment: scan QR (Google Authenticator / Authy / Microsoft
  Authenticator) atau masukkan secret manual, lalu simpan 8 **kode pemulihan**
  sekali pakai.
- Role lain (`designer`, `manager`, `finance`) dapat mengaktifkan 2FA secara
  sukarela di **`/admin/2fa/settings`**.
- Saat login, kode TOTP diisi di `/admin/2fa`; kolom yang sama menerima kode
  pemulihan (format `XXXX-XXXX`, sekali pakai).
- `owner`/`admin` tidak dapat menonaktifkan 2FA; staff lain dapat
  menonaktifkannya dengan konfirmasi password.

> Secret TOTP disimpan di `users.twofa_secret`; kode pemulihan disimpan ter-hash
> (`bcrypt`) di `users.twofa_recovery`.

---

## Fitur yang Sudah Ada

- [x] Landing page dengan hero, layanan, portfolio, testimonial, CTA
- [x] Registrasi & login klien
- [x] Session management + CSRF protection
- [x] Validasi input server-side
- [x] Dashboard klien
- [x] Skema database lengkap (users, services, orders, payments, portfolio, testimonials)
- [x] Helper PaymentGateway (Midtrans Snap + Xendit Invoice)
- [x] Router sederhana tanpa framework
- [x] Upload file helper
- [x] Format Rupiah & generate order code
- [x] Login tunggal untuk klien & staff (`/login`) + 2FA (TOTP) untuk owner/admin, dengan kode pemulihan
- [x] Halaman portfolio dengan filter kategori + halaman studi kasus (`/portfolio/{slug}`)
- [x] CRUD portfolio di admin (tambah, edit, upload cover, publikasi/draft, hapus)
- [x] SEO portfolio: canonical, Open Graph/Twitter Card, JSON-LD, dan entri sitemap
- [x] Statistik publik dihitung dari database (`site_stats()`) — tanpa klaim 150+/98%/5★ hardcoded

## Roadmap Selanjutnya

- [ ] Halaman detail layanan + form order
- [ ] Proses checkout & integrasi pembayaran live
- [ ] Webhook handler Midtrans/Xendit
- [ ] Panel admin (CRUD layanan, kelola pesanan)
- [ ] Email notifikasi (PHPMailer)
- [ ] Reset password via email
- [ ] Halaman profil klien dengan upload avatar
- [ ] Ganti konten contoh dengan portfolio & testimoni asli

---

## Keamanan

- Password di-hash menggunakan `PASSWORD_BCRYPT` (cost 12)
- CSRF token pada setiap form POST
- Session regenerate setelah login
- Cookie `httponly` + `samesite=Lax`
- File sensitif diblokir via `.htaccess`
- Folder di luar `public/` tidak bisa diakses langsung
- Prepared statements PDO pada semua query
- Satu halaman login (`/login`) untuk semua role; hak akses dibedakan per role setelah autentikasi
- 2FA TOTP wajib untuk owner/admin + kode pemulihan sekali pakai (ter-hash)

---

## Payment Gateway

### Midtrans

1. Daftar di [dashboard.midtrans.com](https://dashboard.midtrans.com)
2. Ambil **Server Key** & **Client Key** (mode Sandbox dulu)
3. Set di `.env`
4. Untuk production: ganti `MIDTRANS_ENV=production`

### Xendit

1. Daftar di [dashboard.xendit.co](https://dashboard.xendit.co)
2. Ambil **Secret Key**
3. Set `XENDIT_SECRET_KEY` di `.env`

---

## Lisensi

MIT — bebas digunakan untuk keperluan komersial.
