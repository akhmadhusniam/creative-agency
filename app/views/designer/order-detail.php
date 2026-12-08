<?php
$order = $order ?? [];
$attachments = $attachments ?? [];
$successMsg = Session::getFlash('success');
$errorMsg = Session::getFlash('error');
$designerStatuses = [
    'confirmed'   => 'Confirmed',
    'in_progress' => 'In Progress',
    'revision'    => 'Revision',
    'completed'   => 'Completed',
];
$formatSize = static function (?int $bytes): string {
    if (!$bytes) return '-';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    if ($bytes < 1024) return $bytes . ' B';
    return number_format($bytes / 1024, 0, ',', '.') . ' KB';
};
$deadline = $order['deadline_date'] ?? null;
$isOverdue = $deadline && strtotime($deadline) < time() && !in_array($order['status'], ['completed', 'cancelled'], true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
    <style>
        .designer-page { max-width: 1100px; margin: 2rem auto; padding: 2rem; }
        .page-head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
        .page-head p { color: #666; margin-top: 0.5rem; }
        .grid { display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; }
        @media (max-width: 860px) { .grid { grid-template-columns: 1fr; } }
        .card { background: white; border: 1px solid #D3DBD5; border-radius: 8px; padding: 1.5rem; margin-bottom: 1.5rem; }
        .card h2 { font-size: 1.05rem; margin: 0 0 1rem; color: #122A1C; }
        .meta { display: grid; grid-template-columns: 140px 1fr; gap: 0.6rem 1rem; font-size: 0.95rem; }
        .meta dt { color: #666; }
        .meta dd { margin: 0; color: #122A1C; }
        .brief { white-space: pre-wrap; line-height: 1.6; color: #333; background: #F7FBF3; padding: 1rem; border-radius: 6px; }
        .status-badge, .priority-badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.85rem; }
        .status-pending { background: #fff3e7; color: #cc6600; }
        .status-confirmed { background: #e7f0ff; color: #1e40af; }
        .status-in_progress { background: #e7f3ff; color: #0066cc; }
        .status-revision { background: #ffe7f0; color: #cc0066; }
        .status-completed { background: #e7f5e7; color: #006600; }
        .status-cancelled { background: #eee; color: #666; }
        .priority-low { background: #e7f5e7; color: #006600; }
        .priority-medium { background: #fff3e7; color: #cc6600; }
        .priority-high { background: #ffe7e7; color: #cc0000; }
        .priority-urgent { background: #f5e7ff; color: #660099; font-weight: bold; }
        .overdue { color: #cc0000; font-weight: bold; }
        label { display: block; font-weight: 600; margin-bottom: 0.5rem; color: #122A1C; }
        select, input[type="file"] { box-sizing: border-box; width: 100%; padding: 0.65rem; border: 1px solid #ddd; border-radius: 4px; font-size: 0.95rem; margin-bottom: 1rem; background: white; }
        small.hint { display: block; color: #666; margin: -0.5rem 0 1rem; font-size: 0.8rem; }
        .btn { display: inline-block; padding: 0.6rem 1.1rem; font-size: 0.9rem; background: #122A1C; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; }
        .btn:hover { background: #0A1911; }
        .btn-light { background: #E4E9E5; color: #122A1C; }
        .btn-light:hover { background: #D3DBD5; }
        .btn-block { width: 100%; }
        .alert { padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; }
        .alert-success { background: #e7f5e7; color: #006600; }
        .alert-error { background: #ffe7e7; color: #cc0000; }
        .files { list-style: none; padding: 0; margin: 0; }
        .files li { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 0.75rem 0; border-bottom: 1px solid #E4E9E5; }
        .files li:last-child { border-bottom: none; }
        .files .name { font-weight: 600; color: #122A1C; word-break: break-all; }
        .files .sub { font-size: 0.8rem; color: #666; margin-top: 0.2rem; }
        .empty { color: #999; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="designer-page">
        <div class="page-head">
            <div>
                <h1>Pesanan <?= e($order['order_code']) ?></h1>
                <p><?= e($order['service_name']) ?> · untuk <?= e($order['client_name']) ?></p>
            </div>
            <div style="display:flex;align-items:center;gap:0.75rem;">
                <?php require VIEW_PATH . '/partials/notification-bell.php'; ?>
                <a href="<?= APP_URL ?>/designer/pending" class="btn btn-light">Pending Review</a>
                <a href="<?= APP_URL ?>/designer/dashboard" class="btn btn-light">← Dashboard</a>
            </div>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success"><?= e($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="alert alert-error"><?= e($errorMsg) ?></div>
        <?php endif; ?>

        <div class="grid">
            <div>
                <div class="card">
                    <h2>Detail Pesanan</h2>
                    <dl class="meta">
                        <dt>Status</dt>
                        <dd><span class="status-badge status-<?= e($order['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $order['status']))) ?></span></dd>
                        <dt>Prioritas</dt>
                        <dd><span class="priority-badge priority-<?= e($order['priority'] ?? 'medium') ?>"><?= e(ucfirst($order['priority'] ?? 'medium')) ?></span></dd>
                        <dt>Deadline</dt>
                        <dd class="<?= $isOverdue ? 'overdue' : '' ?>">
                            <?= $deadline ? e(date('d M Y', strtotime($deadline))) . ($isOverdue ? ' (lewat)' : '') : '-' ?>
                        </dd>
                        <dt>Manager</dt>
                        <dd><?= e($order['manager_name'] ?? '-') ?></dd>
                        <dt>Pembayaran</dt>
                        <dd><?= e(ucfirst($order['payment_status'] ?? 'belum ada')) ?></dd>
                        <dt>Dibuat</dt>
                        <dd><?= e(date('d M Y H:i', strtotime($order['created_at']))) ?></dd>
                    </dl>
                </div>

                <div class="card">
                    <h2>Brief Klien</h2>
                    <?php if (!empty($order['brief'])): ?>
                        <div class="brief"><?= e($order['brief']) ?></div>
                    <?php else: ?>
                        <p class="empty">Klien belum menulis brief.</p>
                    <?php endif; ?>
                    <?php if (!empty($order['notes'])): ?>
                        <h2 style="margin-top:1.5rem;">Catatan Internal</h2>
                        <div class="brief"><?= e($order['notes']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2>File & Aset (<?= count($attachments) ?>)</h2>
                    <?php if (empty($attachments)): ?>
                        <p class="empty">Belum ada file yang diunggah.</p>
                    <?php else: ?>
                        <ul class="files">
                            <?php foreach ($attachments as $file): ?>
                                <li>
                                    <div>
                                        <div class="name"><?= e($file['original_name'] ?: basename($file['file_path'])) ?></div>
                                        <div class="sub">
                                            <?= e($formatSize(isset($file['file_size']) ? (int) $file['file_size'] : null)) ?>
                                            · <?= e($file['uploader_name']) ?>
                                            · <?= e(date('d M Y H:i', strtotime($file['created_at']))) ?>
                                        </div>
                                    </div>
                                    <a class="btn btn-light" href="<?= APP_URL ?>/orders/<?= (int) $order['id'] ?>/files/<?= (int) $file['id'] ?>">Unduh</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <div class="card">
                    <h2>Kontak Klien</h2>
                    <dl class="meta" style="grid-template-columns: 70px 1fr;">
                        <dt>Nama</dt>
                        <dd><?= e($order['client_name']) ?></dd>
                        <dt>Email</dt>
                        <dd><a href="mailto:<?= e($order['client_email']) ?>"><?= e($order['client_email']) ?></a></dd>
                        <dt>Telepon</dt>
                        <dd><?= e($order['phone'] ?? '-') ?></dd>
                    </dl>
                </div>

                <?php if (!in_array($order['status'], ['completed', 'cancelled'], true)): ?>
                <div class="card">
                    <h2>Ubah Status</h2>
                    <form method="POST" action="<?= APP_URL ?>/designer/orders/<?= (int) $order['id'] ?>/status">
                        <?= csrfField() ?>
                        <label for="status">Status baru</label>
                        <select id="status" name="status" required>
                            <?php foreach ($designerStatuses as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-block">Simpan Status</button>
                    </form>
                </div>
                <?php endif; ?>

                <div class="card">
                    <h2>Unggah Aset / Revisi</h2>
                    <form method="POST" action="<?= APP_URL ?>/designer/orders/<?= (int) $order['id'] ?>/upload" enctype="multipart/form-data">
                        <?= csrfField() ?>
                        <label for="asset">Pilih file</label>
                        <input type="file" id="asset" name="asset" required
                               accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.zip,.psd,.ai,.fig">
                        <small class="hint">JPG, PNG, GIF, WEBP, PDF, ZIP, PSD, AI, FIG · maks 10 MB</small>
                        <button type="submit" class="btn btn-block">Unggah</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
