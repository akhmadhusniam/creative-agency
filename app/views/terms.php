<?php
// app/views/terms.php — syarat layanan.
// Aturan bisnisnya disetujui pemilik 16 Desember 2026. Bila isinya berubah, perbarui juga tanggal berlakunya.
$mail = site_setting('site_email');
$seo = [
    'title'       => 'Syarat Layanan',
    'description' => 'Aturan memesan jasa di BTMD: lingkup, pembayaran, revisi, pembatalan, pengembalian dana, dan hak atas hasil desain.',
    'canonical'   => APP_URL . '/terms',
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
.pv p + p,.pv ul + p{margin-top:.75rem}
.pv ul{margin:.5rem 0 0 1.25rem}
.pv li{margin-bottom:.4rem}
.pv a{text-decoration:underline;text-underline-offset:3px}
</style>
</head>
<body>

<?php $activeNav = ''; require VIEW_PATH . '/partials/nav.php'; ?>

<main id="main">
<section class="page-hero">
  <div class="s-inner">
    <div class="breadcrumb">
      <a href="<?= APP_URL ?>/">Beranda</a>
      <span class="breadcrumb-sep">›</span>
      <span>Syarat Layanan</span>
    </div>
    <h1>Syarat Layanan</h1>
    <p>Berlaku sejak 16 Desember 2026.</p>
  </div>
</section>

<section class="section">
  <div class="s-inner">
    <div class="pv">
      <h2>Pesanan dan lingkup</h2>
      <p>Setelah Anda mengirim brief, kami membalas dengan penawaran tertulis berisi lingkup pekerjaan, harga, perkiraan waktu, dan format file yang diserahkan. Pesanan dibuat setelah Anda menyetujui penawaran itu.</p>
      <p>Pekerjaan di luar penawaran dihitung sebagai tambahan. Biayanya kami sampaikan dulu dan baru dikerjakan setelah Anda setuju.</p>

      <h2>Pembayaran</h2>
      <p>Pembayaran dilakukan penuh di awal, ke rekening yang tertera di halaman pesanan Anda. Pengerjaan dimulai setelah tim kami mengonfirmasi pembayaran, dan invoice bisa dibuka dari halaman yang sama.</p>
      <p>Biaya hosting, domain, cetak, lisensi font atau foto, dan layanan pihak ketiga lain tidak termasuk, kecuali tertulis di penawaran.</p>

      <h2>Waktu pengerjaan</h2>
      <p>Perkiraan waktu dihitung dalam hari kerja sejak pembayaran dikonfirmasi. Waktunya bisa bergeser bila bahan atau tanggapan dari Anda terlambat. Kalau keterlambatan datang dari kami, Anda kami kabari beserta jadwal barunya.</p>

      <h2>Yang kami butuhkan dari Anda</h2>
      <ul>
        <li>Brief, teks, logo, foto, dan bahan lain yang diperlukan.</li>
        <li>Satu orang yang berwenang memberi keputusan.</li>
        <li>Tanggapan dalam 2–3 hari kerja untuk setiap hasil yang kami kirim.</li>
        <li>Hak untuk memakai semua bahan yang Anda kirim kepada kami.</li>
      </ul>

      <h2>Revisi dan persetujuan</h2>
      <p>Jumlah revisi mengikuti paket dan tercantum di halaman pesanan Anda. Revisi berarti menyesuaikan konsep yang sudah disetujui. Perubahan arah desain atau penambahan lingkup dikenakan biaya tambahan.</p>
      <p>Bila hasil belum sesuai brief yang disetujui, kami memperbaikinya sesuai ketentuan paket.</p>
      <p>Pesanan selesai setelah Anda menyetujui hasilnya. Bila tidak ada tanggapan selama 14 hari sejak hasil dikirim, kami mengingatkan Anda sekali lagi. Tujuh hari setelah pengingat itu, pesanan kami tandai selesai.</p>

      <h2>Pembatalan dan pengembalian dana</h2>
      <p>Untuk membatalkan pesanan, hubungi kami lewat email atau WhatsApp dengan menyebut kode pesanan.</p>
      <ul>
        <li>Sebelum pengerjaan dimulai, uang Anda kembali penuh.</li>
        <li>Setelah pengerjaan dimulai, uang kembali dikurangi nilai pekerjaan yang sudah dikerjakan. Anda menerima rinciannya.</li>
        <li>Bila kami yang tidak bisa menyelesaikan pesanan, uang Anda kembali penuh.</li>
      </ul>
      <p>Pengembalian dana kami transfer paling lambat 7 hari kerja setelah pembatalan disepakati.</p>

      <h2>Hak atas hasil</h2>
      <p>Setelah pesanan lunas dan selesai, Anda berhak penuh memakai, mengubah, dan memperbanyak hasil akhirnya. File sumber diserahkan bila tercantum di paket atau penawaran.</p>
      <p>Font, foto, dan pustaka kode dari pihak lain tetap mengikuti lisensi pemiliknya. Konsep yang tidak Anda pilih tetap milik kami.</p>
      <p>Kami boleh menampilkan hasil akhir di portfolio, kecuali Anda meminta secara tertulis agar dirahasiakan.</p>

      <h2>Data pribadi</h2>
      <p>Cara kami menyimpan dan memakai data Anda dijelaskan di <a href="<?= APP_URL ?>/privacy">Kebijakan Privasi</a>.</p>

      <h2>Perselisihan dan perubahan syarat</h2>
      <p>Syarat ini mengikuti hukum Indonesia. Bila ada perselisihan, kita selesaikan dulu lewat musyawarah. Hak Anda sebagai konsumen menurut undang-undang tetap berlaku.</p>
      <p>Bila syarat ini berubah, pesanan yang sudah berjalan tetap memakai syarat yang berlaku saat pesanan dibuat. Bila penawaran tertulis mengatur hal yang berbeda, penawaran itu yang dipakai.</p>
      <p>Pertanyaan soal syarat ini bisa dikirim ke <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a>.</p>
    </div>
  </div>
</section>

</main>

<?php $hideFooterCta = true; require VIEW_PATH . '/partials/footer.php'; ?>
<?php require VIEW_PATH . '/partials/nav-script.php'; ?>
</body>
</html>
