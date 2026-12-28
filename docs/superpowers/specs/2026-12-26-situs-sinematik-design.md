# Situs publik sinematik (waterfall)

Status fase: 1 Kebutuhan ✔ · 2 Desain ✔ · 3 Implementasi ✔ · 4 Pengujian ✔ · 5 Rilis: menunggu perintah pemilik.

## 1. Kebutuhan
- Setiap halaman publik terasa lebih interaktif, dengan parallax, pinned, dan horizontal di tempat yang cocok dengan isinya.
- Bukan tujuan: dashboard admin/klien/staf, isi teks, deploy.
- Batas: tautan jangkar, keyboard, dan "kurangi gerakan" tetap berfungsi. Tanpa JavaScript, semua isi tetap terbaca. Jalan ke "Mulai Proyek" dan harga tidak boleh terhalang.

## 2. Pendekatan
- A. Poles reveal yang ada: aman, kurang berkesan.
- B. Satu momen khas per halaman tanpa library: ringan.
- **C. Sinematik penuh (dipilih pemilik):** GSAP + ScrollTrigger, smooth scroll Lenis, transisi antarhalaman. Lebih berat (±50 KB terkompresi).

## 3. Desain
| Halaman | Momen |
|---|---|
| Beranda | Proses pinned: satu layar website dirakit dari brief sampai tayang. Karya bergerak horizontal. Kolom desain dan development bertemu. Judul penutup menyala per kata. Pratinjau ilustrasi mengikuti kursor di daftar layanan. |
| Portfolio | Galeri horizontal. |
| Studi kasus | Sampul parallax; tangkapan layar tertahan dan berganti mengikuti bab. |
| Layanan | Aturan main, katalog harga, dan pemilih paket tetap diam, karena isinya dibaca, dibuka-tutup, dan dibandingkan. |
| Detail layanan | Alur kerja pinned dengan garis progres. |
| Tentang | Kalimat pembuka menyala per kata. Linimasa horizontal dihapus 26 Desember 2026 karena isinya bawaan templat. |
| Kontak | Ringkasan brief tersusun saat formulir diisi. |
| Semua | Hero parallax, transisi antarhalaman (View Transitions), smooth scroll di desktop. |

Teknis:
- Bagian pinned = CSS `position: sticky`; GSAP hanya menggerakkan isinya. Tidak ada pin-spacer, jadi jangkar tetap tepat.
- `partials/motion.php` memuat gaya dan skrip; `public/js/motion.js` berisi semua adegan. Library disimpan sendiri di `public/js/vendor/`.
- Pinned dan horizontal aktif mulai lebar 1001px dan tinggi 640px, dan batal sendiri bila isinya tidak muat. Di HP hanya proses beranda yang pinned.
- "Kurangi gerakan": library tidak diunduh sama sekali.

## 4. Pengujian (26 Desember 2026, Chrome headless)
- Lolos: 1920, 1440, 1366x650, 1024, 800, dan 390px; ubah ukuran bolak-balik; roda mouse; jangkar dan tautan ber-hash; fokus keyboard di galeri; filter; accordion; tombol kembali; menu HP; ringkasan brief; "kurangi gerakan"; `tests/selfcheck.php`.
- Lolos: galeri dengan enam karya. Kelancaran dengan CPU diperlambat 4x: median 7 ms, p95 21 ms per frame (setelah `mix-blend-mode` pada butir kertas dihapus; sebelumnya median 14 ms).
- Belum: Safari, Firefox, dan HP sungguhan.

## 5. Beranda (26 Desember 2026)
Menggantikan rancangan beranda di atas. Referensi: Significa (karya di layar pertama), Locomotive (satu gambar dominan), Metalab (janji pendek).

- **Urutan:** hero, karya, layanan dan harga mulai, proses, janji kerja, testimoni (bila ada), FAQ, ajakan.
- **Hero:** di kiri nilai utama (satu tim dari logo sampai website), alasan, tombol, lalu konsultasi gratis dan harga mulai; di kanan animasi logo rekaan yang digambar, diwarnai, lalu dipakai di tas, kartu nama, dan aplikasi (sengaja tidak menyerupai halaman web supaya tidak mirip hero itu sendiri), berjalan sendiri dan berulang, tanpa tombol jeda atas permintaan pemilik (yang memakai "kurangi gerakan" melihat adegan akhirnya). Tidak menampilkan proyek, atas pilihan pemilik. Di HP jadi satu kolom.
- **Adegan:** kartu karya bertumpuk; proses "brief sampai online" tetap.
- **Latar hero:** kabut hijau muda yang mengalir pelan dan condong ke kursor (WebGL, `public/js/hero-shader.js`); berhenti saat tidak terlihat, satu frame diam bila "kurangi gerakan", latar polos bila WebGL tidak ada.
- **Simbol di hero:** tujuh simbol garis kecil di ruang kosong hero bergeser tipis mengikuti kursor dengan kedalaman berbeda (desktop saja; diam bila "kurangi gerakan").
- **Label dan judul bagian:** tiap bagian punya label pendek berwarna di atas judul, dan kata kunci judulnya memakai warna yang sama. Warnanya bergantian: hijau `#17744F`, oranye `#B8401C`, kuning tua `#8A5A00` (kelas `tone-*` di `partials/base-styles.php`), atas permintaan pemilik.
- **Layanan, aturan main:** daftar ringkas enam ketentuan dari Syarat Layanan dengan tautan ke `/terms`; menggantikan kartu bertumpuk yang terlalu panjang digulir.
- **Dihapus:** hero teks saja, galeri horizontal beranda, panel desain + development, nomor hias.
- **Bukti:** hanya karya asli dan harga dari database. Tidak ada logo klien, angka, atau testimoni karangan.
- **Isi:** karya diambil dari yang unggulan dan tayang, menurut urutan di `/admin/portfolio`. Empat pertama tampil di bawah hero.

## 6. Galeri terang: warna semua halaman publik (26 Desember 2026)
Dipilih pemilik dari tiga prototipe karena hijau tua dan krem yang merata terasa berat.

- **Warna:** latar `#FBFBF8`, teks dan tombol utama `#0C3B2B`, teks sekunder `#50605A`, garis `#DFE3DE`, aksen teks `#17744F`. Token ada di `partials/base-styles.php`. Screenshot karya jadi sumber warna; latar tidak lagi diwarnai dari sampul.
- **Bidang:** `--cream-2` untuk bagian yang dibedakan, `--mint` untuk ajakan penutup, footer satu-satunya bidang gelap besar.
- **Dihapus:** garis kolom dan butir kertas, status berkedip di nav, awalan `//`, label huruf kapital, font Geist Mono di halaman publik.
- **Halaman masuk, daftar, dan lupa/reset password** memakai warna yang sama.
- **Portal klien, staf, admin, dan halaman 2FA** menyusul dengan palet dan label yang sama; gayanya ada di `partials/admin-nav.php`. Invoice cetak tidak diubah.
