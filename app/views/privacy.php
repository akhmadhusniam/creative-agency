<?php
// app/views/privacy.php — kebijakan privasi.
// Isinya mengikuti apa yang benar-benar disimpan aplikasi; perbarui bila menambah analitik, payment gateway, dll.
$mail = site_setting('site_email');
$mailLink = '<a href="mailto:' . e($mail) . '">' . e($mail) . '</a>';
$seo = [
    'title'       => 'Kebijakan Privasi',
    'description' => 'Data apa yang dikumpulkan BTMD, untuk apa dipakai, siapa yang bisa melihatnya, dan cara meminta salinan atau penghapusannya.',
    'canonical'   => APP_URL . '/privacy',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php require VIEW_PATH . '/partials/seo.php'; ?>
<?php require VIEW_PATH . '/partials/base-styles.php'; ?>
<style>
.pv{max-width:760px;margin:0 auto}
.pv h2{font-family:var(--fh);font-weight:600;font-size:1.5rem;letter-spacing:-.015em;line-height:1.2;margin:2.75rem 0 .75rem}
.pv h2:first-child{margin-top:0}
.pv p,.pv li{font-size:1rem;line-height:1.8}
.pv p + p{margin-top:.75rem}
.pv ul{margin:.5rem 0 0 1.25rem}
.pv li{margin-bottom:.4rem}
.pv a{text-decoration:underline;text-underline-offset:3px}
</style>
</head>
<body>

<?php $activeNav = ''; require VIEW_PATH . '/partials/nav.php'; ?>

<section class="page-hero" id="main">
  <div class="s-inner">
    <div class="breadcrumb">
      <a href="<?= APP_URL ?>/">Beranda</a>
      <span class="breadcrumb-sep">›</span>
      <span>Kebijakan Privasi</span>
    </div>
    <h1>Kebijakan Privasi</h1>
    <p>Berlaku sejak 16 Desember 2026.</p>
  </div>
</section>

<section class="section">
  <div class="s-inner">
    <div class="pv">
      <h2>Data yang kami simpan</h2>
      <ul>
        <li><b>Form kontak:</b> nama, email, nomor WhatsApp (opsional), layanan, perkiraan budget, dan isi pesan Anda.</li>
        <li><b>Akun klien:</b> nama, email, nomor HP (opsional), foto profil (opsional), dan password dalam bentuk acak yang tidak bisa kami baca.</li>
        <li><b>Pesanan:</b> brief, file yang Anda kirim, komentar, hasil desain, tagihan, bukti transfer, dan ulasan.</li>
        <li><b>Catatan teknis:</b> alamat IP dan jenis browser, untuk keamanan dan mencari penyebab gangguan.</li>
      </ul>

      <h2>Untuk apa dipakai</h2>
      <p>Untuk membalas pesan, mengerjakan pesanan, mencatat pembayaran, mengirim kabar tentang pesanan Anda, dan menjaga keamanan akun. Kami tidak menjual data Anda dan tidak memakainya untuk iklan.</p>
      <p>Ulasan hanya tampil di website bila Anda mengizinkannya saat mengirim ulasan.</p>

      <h2>Siapa yang bisa melihatnya</h2>
      <p>Hanya anggota tim yang menangani pesan, pesanan, atau pembayaran Anda. Selain itu, data melewati pihak yang membantu website ini berjalan:</p>
      <ul>
        <li>Penyedia server, tempat data dan cadangannya disimpan.</li>
        <li>Penyedia layanan email, untuk mengirim verifikasi akun dan kabar pesanan.</li>
        <li>Google Fonts. Browser Anda mengambil huruf dari server Google, sehingga Google menerima alamat IP Anda.</li>
        <li>WhatsApp dan Google Maps, hanya bila Anda membuka tautannya.</li>
      </ul>
      <p>Data juga bisa kami serahkan bila diwajibkan oleh hukum.</p>

      <h2>Cookie</h2>
      <p>Kami memakai satu cookie sesi supaya form dan login berfungsi. Cookie ini berakhir setelah sekitar dua jam. Tidak ada cookie iklan atau pelacak. Daftar persiapan brief di halaman layanan disimpan di browser Anda sendiri dan tidak dikirim ke kami.</p>

      <h2>Berapa lama disimpan</h2>
      <p>Data kami simpan selama akun atau kerja sama masih berjalan, dan selama dibutuhkan untuk pembukuan. Setelah data dihapus, salinannya masih ada di cadangan sampai cadangan itu terhapus.</p>

      <h2>Hak Anda</h2>
      <p>Sesuai Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, Anda bisa meminta salinan data Anda, memperbaikinya, meminta penghapusannya, atau menarik persetujuan. Nama, nomor HP, dan foto bisa Anda ubah sendiri di halaman profil.</p>
      <p>Untuk permintaan lain, tulis ke <?= $mailLink ?> dari alamat email yang terdaftar. Catatan pembayaran bisa tetap kami simpan bila diwajibkan peraturan.</p>

      <h2>Perubahan</h2>
      <p>Bila kebijakan ini berubah, versi terbarunya ada di halaman ini beserta tanggal berlakunya.</p>
    </div>
  </div>
</section>

<?php $hideFooterCta = true; require VIEW_PATH . '/partials/footer.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
