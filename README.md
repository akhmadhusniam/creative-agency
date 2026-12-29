# BTMD — Website Jasa Desain Profesional

Aplikasi web jasa desain profesional berbasis PHP + MariaDB dengan sistem order, autentikasi klien, dan portal staff (designer, manager, finance, customer service, admin). Pemesanan lewat form kontak/WhatsApp; pembayaran dicatat & dikonfirmasi manual oleh finance.

---

## Stack Teknologi

| Layer       | Teknologi                          |
|-------------|-------------------------------------|
| Backend     | PHP 8.1+ (no framework, MVC manual) |
| Database    | MariaDB 10.4+ (bukan MySQL: skrip SQL memakai sintaks khusus MariaDB) |
| Frontend    | HTML5, CSS3, Vanilla JS              |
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
│   ├── seed_dev_staff.sql  # Akun staff contoh, KHUSUS development
│   ├── seed_sample_content.sql  # 3 portfolio + 3 testimoni contoh (is_sample = 1)
│   └── seed_portfolio.sql  # 6 portfolio asli, masuk sebagai draft (gambar di public/uploads/portfolio/)
├── bin/                    # owner.php (siapkan akun owner), preflight.php (cek kesiapan production)
├── deploy/                 # Skrip & panduan VPS: setup server, deploy, backup
├── public/                 # Document root (satu-satunya folder publik)
│   ├── index.php           # Front controller & router
│   ├── .htaccess
│   └── uploads/            # File upload user
├── install.sql             # Schema + seed + migrations (gabungan, sekali import)
└── schema.sql              # Alternatif schema awal (tanpa migrations)
```

> Catatan: styling saat ini **di-inline** di tiap view (`<style>` + `partials/base-styles.php`), belum dipisah ke file CSS/JS eksternal.

---

## Cara Setup

> Untuk server production (VPS), ikuti [`deploy/README.md`](deploy/README.md). Bagian di bawah untuk komputer lokal.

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

# Pakai domain situs sendiri; kosongkan = no-reply@<host APP_URL>
MAIL_FROM=no-reply@domainanda.com
MAIL_FROM_NAME=BTMD

# SMTP (disarankan di VPS). Kosong = mail() bawaan PHP, yang sering tidak sampai.
# Contoh Brevo: SMTP_HOST=smtp-relay.brevo.com, SMTP_PORT=587, SMTP_SECURE=tls
SMTP_HOST=
SMTP_PORT=587
SMTP_USER=
SMTP_PASS=
SMTP_SECURE=tls

# 2FA saat login: 0 = mati (sementara), 1 = aktif (wajib untuk owner/admin)
TWOFA_ENABLED=0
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
# storage/ menyimpan bukti transfer & file hasil desain (privat) — harus bisa ditulis web server
chown -R www-data:www-data storage/ public/uploads/
```

File hasil desain boleh sampai 25 MB per file. Naikkan batas PHP (default sering 2 MB) di `php.ini`:

```ini
upload_max_filesize = 25M
post_max_size = 26M
```

---

## Akun Admin Pertama

`install.sql` membuat akun owner `admin@creativeagency.id` **tanpa password yang bisa dipakai**.
Setelah import, ganti ke email asli dan buat password lewat link yang tercetak:

```bash
php bin/owner.php email@anda.com "Nama Anda"
```

Bila `TWOFA_ENABLED=1`, owner wajib memasang 2FA saat login pertama. Login atau kode 2FA
yang salah 5 kali berturut-turut mengunci akun selama 15 menit.

### Akun contoh (khusus development lokal)

```bash
mysql -u root -p creative_agency < database/seed_dev_staff.sql
```

Membuat designer `rizki@`, manager `sinta@`, finance `budi@`, customer service `citra@` (domain `creativeagency.id`) dan
memberi admin password `Admin@1234`. **Jangan dijalankan di production** — password ini publik.

---

## Portal Staff & 2FA

Staff dan klien masuk lewat **satu halaman** di **`/login`**. Setelah autentikasi
(termasuk 2FA bila aktif), pengguna diarahkan otomatis ke dashboard sesuai role.
Route lama `/admin/login` dialihkan otomatis ke `/login`.

> **Status saat ini: 2FA dimatikan** (`TWOFA_ENABLED=0`). Login selesai setelah
> email + password benar, untuk semua role. Set `TWOFA_ENABLED=1` di `.env` untuk
> menyalakan lagi aturan di bawah ini. Sangat disarankan sebelum situs dipakai publik.

- **2FA (TOTP) wajib untuk role `owner` dan `admin`.** Saat login pertama, akun
  dipaksa melakukan enrolment: scan QR (Google Authenticator / Authy / Microsoft
  Authenticator) atau masukkan secret manual, lalu simpan 8 **kode pemulihan**
  sekali pakai.
- Role lain (`designer`, `manager`, `finance`, `cs`) dapat mengaktifkan 2FA secara
  sukarela di **`/admin/2fa/settings`**.
- Saat login, kode TOTP diisi di `/admin/2fa`; kolom yang sama menerima kode
  pemulihan (format `XXXX-XXXX`, sekali pakai).
- `owner`/`admin` tidak dapat menonaktifkan 2FA; staff lain dapat
  menonaktifkannya dengan konfirmasi password.
- HP dan kode pemulihan hilang: owner/admin memakai **Reset 2FA** di halaman edit staf; untuk owner
  sendiri, `php bin/owner.php email "Nama" --reset-2fa` di server. Password lama ikut dimatikan.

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
- [x] Router sederhana tanpa framework
- [x] Format Rupiah
- [x] Login tunggal untuk klien & staff (`/login`) + 2FA (TOTP) untuk owner/admin, dengan kode pemulihan (bisa dimatikan via `TWOFA_ENABLED`)
- [x] Halaman portfolio dengan filter kategori + halaman studi kasus (`/portfolio/{slug}`)
- [x] CRUD portfolio di admin (tambah, edit, upload cover, publikasi/draft, hapus)
- [x] SEO portfolio: canonical, Open Graph/Twitter Card, JSON-LD, dan entri sitemap
- [x] Statistik publik dihitung dari database (`site_stats()`) — tanpa klaim 150+/98%/5★ hardcoded
- [x] Detail pesanan klien (`/dashboard/orders/{id}`): progres, tagihan/invoice, upload bukti transfer (disimpan privat di `storage/`, dicek finance) — DB lama: jalankan ulang `database/migrations.sql`

## Roadmap Selanjutnya

- [x] Halaman detail layanan (`/services/{slug}`); pemesanan lewat form kontak/WhatsApp
- [ ] Checkout & payment gateway online (kode lama Midtrans/Xendit sudah dihapus, masih ada di riwayat git)
- [x] Panel admin: kelola pesanan dan paket layanan (`/admin/services`: tambah, ubah harga & isi paket, aktif/nonaktif; slug tetap setelah dibuat). Paket baru memakai teks umum untuk "Cocok jika / Anda siapkan / Tidak termasuk" sampai profilnya ditambahkan di `site_service_profile()`
- [x] Email notifikasi: setiap notifikasi untuk klien ikut dikirim ke email; kirim lewat SMTP bila `SMTP_HOST` diisi di `.env` (tanpa itu memakai `mail()`)
- [x] Reset password via email
- [x] Halaman profil klien dengan upload avatar (JPG/PNG/WEBP, maks. 2 MB, tampil di sidebar)
- [x] Serah terima hasil desain: designer unggah file (JPG/PNG/WEBP/PDF/ZIP/MP4, maks. 25 MB), manager/admin meninjau, klien unduh setelah selesai — DB lama: jalankan ulang `database/migrations.sql`
- [x] Bahan dari klien: klien mengirim logo, foto, atau teks (format & ukuran sama seperti file hasil, maks. 20 file) di halaman pesanan selama pesanan belum selesai; designer dan manager dapat notifikasi
- [x] Persetujuan klien: hasil yang lolos review manager masuk status "Menunggu persetujuan klien"; klien menyetujui (→ selesai) atau minta revisi dengan catatan, dibatasi `max_revisions` — DB lama: jalankan ulang `database/migrations.sql`
- [x] Diskusi per pesanan: klien, designer, manager, dan admin berkomentar di halaman pesanan; peserta lain dapat notifikasi — DB lama: jalankan ulang `database/migrations.sql`
- [x] Testimoni dari klien: ulasan + rating setelah pesanan selesai (dengan izin publikasi), admin memilih yang tampil di beranda lewat `/admin/testimonials` — DB lama: jalankan ulang `database/migrations.sql`
- [x] Pengembalian dana: finance mencatat dana yang ditransfer balik (penuh atau sebagian dengan rincian) untuk pesanan lunas yang dibatalkan; laporan menghitung pendapatan bersih — DB lama: jalankan ulang `database/migrations.sql`
- [x] Pengingat persetujuan: klien yang diam 14 hari diingatkan, 7 hari kemudian pesanan ditandai selesai (`bin/daily.php`, dijalankan cron) — DB lama: jalankan ulang `database/migrations.sql`
- [x] Role customer service (`cs`): Pesan Masuk (dapat notifikasi tiap pesan kontak baru), buat pesanan dari konsultasi, lihat pesanan + status bayar + invoice (hanya baca), balas di diskusi pesanan; tidak bisa mengubah pesanan, pembayaran, staf, atau pengaturan — DB lama: jalankan baris `ALTER TABLE users ... 'cs' ...` (dekat awal `database/migrations.sql`)
- [x] Data klien (`/admin/clients`, admin dan owner): cari klien, unduh salinan data (JSON), dan hapus data pribadi atas permintaan sesuai `/privacy`; pesan dari pengirim tanpa akun dihapus lewat Pesan Masuk; pembayaran lunas tetap disimpan tanpa nama
- [x] Alur pesan → pesanan → bayar: tombol "Buat pesanan" di Pesan Masuk mengisi form otomatis, klien dapat email berisi tagihan dan cara masuk, rekening tujuan diatur di `/admin/settings` (perubahannya tercatat di Audit Log)
- [ ] Ganti konten contoh dengan portfolio asli (testimoni asli kini datang dari ulasan klien)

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
- 2FA TOTP untuk owner/admin + kode pemulihan sekali pakai (ter-hash); aktif bila `TWOFA_ENABLED=1`
- Akun dikunci 15 menit setelah 5 kali gagal login/2FA
- Pendaftar harus memverifikasi email sebelum bisa login (di development, isi emailnya ada di `storage/mail-log/`)
- Cek kesiapan production: `php bin/preflight.php`
- Setiap push menguji skrip deploy di Ubuntu 24.04 lewat GitHub Actions (`tests/server.sh`)
- Self-check logika keamanan: `php tests/selfcheck.php`
- Tes alur pesanan ujung ke ujung (database sementara sendiri, butuh MariaDB): `php tests/flow.php`

---

## Lisensi

MIT — bebas digunakan untuk keperluan komersial.
