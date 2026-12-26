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
| Portfolio | Galeri horizontal; latar mengikuti warna sampul. |
| Studi kasus | Sampul parallax; tangkapan layar tertahan dan berganti mengikuti bab. |
| Layanan | Empat aturan main bertumpuk. Katalog harga dan pemilih paket tetap diam, karena isinya dibuka-tutup dan dibandingkan. |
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
