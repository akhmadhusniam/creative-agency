<?php
// app/views/admin/users.php — daftar staf, link undangan, aktif/nonaktifkan
$activeAdmin  = 'users';
$pageTitle    = $title;
$pageSubtitle = 'Akun tim internal. Klien tidak tampil di sini.';
$pageActions  = '<a href="' . APP_URL . '/admin/users/create" class="btn btn-primary">+ Tambah Staf</a>';
require VIEW_PATH . '/partials/admin-nav.php';

$invite  = Session::getFlash('invite');
$isOwner = Session::userRole() === 'owner';
$me      = (int) Session::userId();
?>
<style>
.invite input{font-family:var(--fm);font-size:.8rem;width:100%;border:1px solid var(--line);border-radius:8px;padding:.6rem .75rem;background:var(--cream-2)}
.invite .row{display:flex;gap:.5rem;margin-top:.6rem}
.invite p{font-size:.88rem;color:var(--muted)}
.acts{display:flex;gap:.4rem;flex-wrap:wrap}
.who small{display:block;color:var(--muted);font-size:.78rem}
</style>

<?php if ($invite): ?>
  <div class="card invite">
    <div class="card-head"><h2>Link atur password untuk <?= e($invite['name']) ?></h2></div>
    <p>Kirim link ini ke <?= e($invite['name']) ?> lewat WhatsApp atau email. Link berlaku 3 hari, sekali pakai, dan hanya ditampilkan sekarang.</p>
    <div class="row">
      <input id="invite-link" readonly value="<?= e($invite['link']) ?>" aria-label="Link atur password" onclick="this.select()">
      <button type="button" class="btn btn-primary" onclick="navigator.clipboard.writeText(document.getElementById('invite-link').value);this.textContent='Tersalin'">Salin</button>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-head"><h2>Daftar staf</h2><span class="num"><?= count($users) ?> akun</span></div>
  <?php if (!$users): ?>
    <div class="empty"><h3>Belum ada staf</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Nama</th><th>Role</th><th>Divisi</th><th>Pesanan aktif</th><th>2FA</th><th>Status</th><th>Mulai kerja</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($users as $u):
            $privileged = in_array($u['role'], ['admin', 'owner'], true);
            $canManage  = $isOwner || !$privileged;
            $isSelf     = (int) $u['id'] === $me; ?>
            <tr>
              <td class="who"><b><?= e($u['name']) ?></b><?= $isSelf ? ' (Anda)' : '' ?><small><?= e($u['email']) ?></small></td>
              <td><?= e(RolePermission::getRoleLabel($u['role'])) ?></td>
              <td><?= e($u['department'] ?: '—') ?></td>
              <td><?= (int) $u['active_orders'] ?: '—' ?></td>
              <td><?= $privileged ? ($u['has_2fa'] ? '<span class="badge badge-paid">Aktif</span>' : '<span class="badge badge-pending">Belum</span>') : '—' ?></td>
              <td><span class="badge badge-<?= $u['is_active'] ? 'live' : 'draft' ?>"><?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
              <td><?= $u['hire_date'] ? tgl('d M Y', $u['hire_date']) : '—' ?></td>
              <td>
                <?php if ($canManage): ?>
                  <div class="acts">
                    <a href="<?= APP_URL ?>/admin/users/<?= (int) $u['id'] ?>/edit" class="btn btn-sm">Edit</a>
                    <?php if (!$isSelf): ?>
                      <form method="POST" action="<?= APP_URL ?>/admin/users/<?= (int) $u['id'] ?>/toggle" data-async onsubmit="return confirm(<?= e(json_encode(($u['is_active'] ? 'Nonaktifkan ' : 'Aktifkan kembali ') . $u['name'] . '?')) ?>)">
                        <?= csrfField() ?>
                        <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-ghost' ?>"><?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                      </form>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

</div></main>
</body>
</html>
