# Standard CTA Policy

## Tujuan
Policy ini memastikan semua tombol ajakan action di website konsisten, jelas, dan sesuai tujuan konversi tanpa membingungkan user.

## Prinsip utama
1. Setiap CTA harus punya satu tujuan jelas.
2. CTA yang mengarah ke form konsultasi harus selalu menuju ke anchor yang sama.
3. Jangan menampilkan CTA yang sama terlalu sering dalam satu halaman.
4. Gunakan CTA yang berbeda untuk tujuan yang berbeda.
5. Prioritaskan CTA utama di area paling terlihat: hero, banner, atau sidebar.

## Target routing yang disepakati
- CTA konsultasi selalu dibuat dengan `site_start_project_url()`; isi slug paket atau kategori supaya layanan di formulir sudah terpilih.
- Halaman kontak umum: `<?= APP_URL ?>/contact`
- Form konsultasi pada halaman kontak: `<?= APP_URL ?>/contact#form-konsultasi`
- WhatsApp konsultasi: `site_wa_url(...)`

## Aturan CTA

### 1) CTA Konsultasi
Digunakan ketika user ingin minta konsultasi, brief, atau rekomendasi layanan.

Harus mengikuti pola ini:
- Link form: `<?= APP_URL ?>/contact#form-konsultasi`
- Link WhatsApp: `<?= e(site_wa_url('...')) ?>`

Label yang disarankan:
- `Konsultasi Gratis →`
- `Isi Form Konsultasi`
- `Mulai Konsultasi →`
- `Tanya Lewat Form`

### 2) CTA Lihat Layanan
Digunakan saat user belum siap untuk konsultasi tetapi ingin melihat daftar layanan.

Pola:
- `<?= APP_URL ?>/services`

Label:
- `Lihat Layanan`
- `Semua Layanan →`

### 3) CTA Portfolio
Digunakan saat user ingin melihat proof of work.

Pola:
- `<?= APP_URL ?>/portfolio`

Label:
- `Lihat Portfolio`
- `Semua Portfolio →`

### 4) CTA WhatsApp
Digunakan untuk percakapan cepat dan spontan.

Pola:
- `site_wa_url('Halo BTMD, ...')`

Label:
- `Chat WhatsApp`
- `Tanya via WhatsApp` (bila konteksnya pertanyaan, misalnya FAQ)

## Aturan posisi CTA

### Halaman utama (`home.php`)
- CTA utama: di hero
- CTA sekunder: di section CTA bawah, maksimal 1 tombol utama + 1 tombol sekunder
- Hindari lebih dari 2 CTA besar dalam satu viewport
- Navigasi tidak memuat tombol CTA; tautan `Kontak` sudah cukup
- Bar bawah di HP sembunyi selama tombol ke form yang lain terlihat

### Halaman layanan (`services.php`)
- CTA utama: banner konsultasi di bawah daftar layanan
- CTA form: `#form-konsultasi`
- WhatsApp: tetap jadi opsi alternatif

### Halaman detail layanan (`service-detail.php`)
- CTA utama: sidebar order card
- CTA form: `#form-konsultasi`
- WhatsApp: tetap jadi opsi alternatif
- Hindari CTA strip tambahan jika sidebar sudah cukup kuat

### Halaman portfolio detail (`portfolio-detail.php`)
- CTA utama: sidebar detail proyek
- CTA sekunder: bisa ada 1 tombol tambahan di bagian bawah jika diperlukan
- Jangan menampilkan 2 tombol form yang identik

### Halaman kontak (`contact.php`)
- Tidak perlu CTA tambahan yang mengulang form
- Form adalah fokus utama
- CTA WhatsApp bisa muncul sebagai alternatif, tapi tidak mengganggu form

## Aturan penghematan duplication
Hindari kombinasi seperti ini dalam satu halaman:
- hero CTA form + banner CTA form + sidebar CTA form + bottom CTA form

Pakai salah satu dari berikut:
- 1 CTA utama + 1 sekunder, atau
- 1 CTA utama + 1 alternatif WhatsApp

## Aturan kualitas teks
- Gunakan bahasa yang jelas dan tidak ambigu
- Hindari label seperti “Hubungi” jika tujuan sebenarnya adalah form
- Gunakan label yang mencerminkan tujuan: konsultasi, brief, mulai proyek, ajukan kebutuhan

Contoh yang baik:
- `Isi Form Konsultasi`
- `Konsultasi Gratis →`
- `Tanya Lewat Form`

Contoh yang kurang baik:
- `Hubungi Kami` untuk CTA form
- `Konsultasi` tanpa penjelasan konteks

## Standar implementasi
Semua file PHP yang memuat CTA konsultasi harus mengikuti pola berikut:

- Jika CTA memang mengarah ke form: `APP_URL . '/contact#form-konsultasi'`
- Jika CTA membuka chat: `site_wa_url(...)`
- Jika CTA ke halaman umum: `APP_URL . '/contact'`

## Audit checklist
Audit terakhir: 26 Desember 2026, dari HTML yang ter-render di semua halaman publik. Anchor, label, dan tujuan CTA sudah konsisten. Pengecualian: di detail layanan "Minta penawaran" muncul di hero, bar, dan penutup.

Sebelum menutup task UI/landing page, cek:
- [ ] CTA konsultasi ke halaman kontak punya anchor `#form-konsultasi`
- [ ] Tidak ada dua CTA form yang seri same action di satu halaman
- [ ] CTA utama berada di posisi paling terlihat
- [ ] CTA WhatsApp dan form punya fungsi yang jelas beda
- [ ] Copy CTA konsisten di semua halaman

## Ringkasnya
Gunakan pola berikut:
- `Konsultasi` = ke WhatsApp atau ke form sesuai konteks
- `Form konsultasi` = ke `#form-konsultasi`
- `Layanan` = ke `/services`
- `Portfolio` = ke `/portfolio`
- `Kontak umum` = ke `/contact`

Dengan standar ini, semua halaman akan terasa lebih konsisten dan lebih mudah di konversi.
