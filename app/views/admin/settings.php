<?php
// app/views/admin/settings.php — identitas & kontak situs
$activeAdmin  = 'settings';
$pageTitle    = $title;
$pageSubtitle = 'Identitas, kontak, dan tautan yang tampil di situs publik.';
require VIEW_PATH . '/partials/admin-nav.php';
?>
<style>.settings-wrap{max-width:820px}.settings-wrap .card > .field + .field,.settings-wrap .card > .form-grid + .field,.settings-wrap .card > .field + .form-grid{margin-top:1rem}.settings-wrap .form-grid + .form-grid{margin-top:1rem}.settings-wrap .field textarea{min-height:80px}</style>
<div class="settings-wrap">
<form action="<?= APP_URL ?>/admin/settings" method="POST">
    <?= csrfField() ?>

    <div class="card">
      <div class="card-head"><h2>Identitas Situs</h2></div>
      <div class="field">
        <label for="site_name">Nama Situs</label>
        <input type="text" id="site_name" name="site_name" required value="<?= e($settings['site_name']) ?>">
      </div>
      <div class="field">
        <label for="site_tagline">Tagline</label>
        <input type="text" id="site_tagline" name="site_tagline" value="<?= e($settings['site_tagline']) ?>">
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Kontak</h2></div>
      <div class="form-grid">
        <div class="field">
          <label for="site_email">Email</label>
          <input type="email" id="site_email" name="site_email" required value="<?= e($settings['site_email']) ?>">
        </div>
        <div class="field">
          <label for="site_phone">Telepon</label>
          <input type="text" id="site_phone" name="site_phone" required value="<?= e($settings['site_phone']) ?>">
        </div>
      </div>
      <div class="field">
        <label for="site_whatsapp">Nomor WhatsApp</label>
        <input type="text" id="site_whatsapp" name="site_whatsapp" required value="<?= e($settings['site_whatsapp']) ?>">
      </div>
      <div class="field">
        <label for="site_address">Alamat</label>
        <textarea id="site_address" name="site_address"><?= e($settings['site_address']) ?></textarea>
        <span class="hint">Kosongkan bila tidak punya studio yang bisa dikunjungi; alamat tidak akan ditampilkan.</span>
      </div>
      <div class="field">
        <label for="site_maps_query">Query Google Maps</label>
        <input type="text" id="site_maps_query" name="site_maps_query" value="<?= e($settings['site_maps_query']) ?>">
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Halaman Tentang</h2></div>
      <div class="form-grid">
        <div class="field">
          <label for="about_founded">Tahun berdiri</label>
          <input type="text" id="about_founded" name="about_founded" maxlength="4" inputmode="numeric" value="<?= e($settings['about_founded']) ?>">
          <span class="hint">Boleh kosong; tahun tidak akan ditampilkan.</span>
        </div>
        <div class="field">
          <label for="about_city">Kota</label>
          <input type="text" id="about_city" name="about_city" maxlength="60" value="<?= e($settings['about_city']) ?>">
          <span class="hint">Boleh kosong; kota tidak akan ditampilkan.</span>
        </div>
      </div>
      <div class="field">
        <label for="about_heading">Judul cerita</label>
        <input type="text" id="about_heading" name="about_heading" maxlength="120" value="<?= e($settings['about_heading']) ?>">
      </div>
      <div class="field">
        <label for="about_lead">Cerita singkat</label>
        <textarea id="about_lead" name="about_lead" rows="4" maxlength="600"><?= e($settings['about_lead']) ?></textarea>
        <span class="hint">Judul atau cerita yang dikosongkan kembali ke teks bawaan.</span>
      </div>
      <div class="field">
        <label for="about_team">Anggota tim</label>
        <textarea id="about_team" name="about_team" rows="5" maxlength="2000" placeholder="Nama | Peran | Bidang"><?= e($settings['about_team']) ?></textarea>
        <span class="hint">Satu orang per baris, dipisah tanda |. Selama kosong, bagian Tim tidak ditampilkan.</span>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Pembayaran</h2></div>
      <div class="field">
        <label for="payment_info">Rekening tujuan transfer</label>
        <textarea id="payment_info" name="payment_info" rows="4" maxlength="1000" placeholder="Nama bank, nomor rekening, dan atas nama. Satu baris per rekening."><?= e($settings['payment_info']) ?></textarea>
        <span class="hint">Hanya tampil di tagihan dan halaman pesanan klien, tidak di situs publik. Selama kosong, klien diminta menanyakan rekening lewat WhatsApp.</span>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Jam Operasional</h2></div>
      <div class="form-grid">
        <div class="field">
          <label for="site_hours_office">Jam Kantor</label>
          <input type="text" id="site_hours_office" name="site_hours_office" value="<?= e($settings['site_hours_office']) ?>">
        </div>
        <div class="field">
          <label for="site_hours_wa">Jam Respons WhatsApp</label>
          <input type="text" id="site_hours_wa" name="site_hours_wa" value="<?= e($settings['site_hours_wa']) ?>">
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Tautan Lain</h2></div>
      <div class="field">
        <label for="site_meeting_url">Link Meeting (Zoom/Meet, opsional)</label>
        <input type="url" id="site_meeting_url" name="site_meeting_url" value="<?= e($settings['site_meeting_url']) ?>">
      </div>
      <div class="form-grid">
        <div class="field">
          <label for="site_instagram">Instagram</label>
          <input type="url" id="site_instagram" name="site_instagram" value="<?= e($settings['site_instagram']) ?>">
        </div>
        <div class="field">
          <label for="site_linkedin">LinkedIn</label>
          <input type="url" id="site_linkedin" name="site_linkedin" value="<?= e($settings['site_linkedin']) ?>">
        </div>
      </div>
    </div>

    <div class="form-actions"><span class="num">Perubahan langsung tampil di situs publik.</span><button type="submit" class="btn btn-primary">Simpan Pengaturan</button></div>
  </form>

  <div class="card">
    <div class="card-head"><h2>Keamanan Akun</h2></div>
    <p style="font-size:.86rem;color:var(--muted);margin-bottom:1rem;">Kelola verifikasi dua faktor (2FA) untuk akun Anda.</p>
    <a href="<?= APP_URL ?>/admin/2fa/settings" class="btn btn-primary">Kelola 2FA</a>
  </div>
</div>
</div></main>

</body>
</html>
