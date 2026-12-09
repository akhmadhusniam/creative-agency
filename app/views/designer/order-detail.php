<?php
$success  = Session::getFlash('success');
$errorMsg = Session::getFlash('error');
$designerStatuses = ['confirmed', 'in_progress', 'revision', 'completed'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
    <style>
        .detail-container { max-width: 900px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 8px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; background: #E4E9E5; padding: 1rem; border-radius: 4px; margin-bottom: 2rem; }
        .info-item strong { display: block; font-size: 0.85rem; color: #666; text-transform: uppercase; margin-bottom: 0.25rem; }
        .section { margin-bottom: 2rem; }
        .section h2 { font-size: 1.1rem; border-bottom: 2px solid #E4E9E5; padding-bottom: 0.5rem; }
        .brief { white-space: pre-wrap; background: #F7FBF3; padding: 1rem; border-radius: 4px; }
        .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; }
        .alert-success { background: #e7f5e7; color: #006600; }
        .alert-error { background: #ffe7e7; color: #cc0000; }
        select { padding: 0.6rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
        .btn { padding: 0.6rem 1.2rem; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 0.95rem; }
        .btn-primary { background: #122A1C; color: white; }
        .btn-secondary { background: #E4E9E5; color: #122A1C; }
    </style>
</head>
<body>
    <div class="detail-container">
        <p><a href="<?= APP_URL ?>/designer/dashboard" class="btn btn-secondary">← Kembali</a></p>
        <h1><?= e($title) ?></h1>

        <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($errorMsg): ?><div class="alert alert-error"><?= e($errorMsg) ?></div><?php endif; ?>

        <div class="info-grid">
            <div class="info-item"><strong>Klien</strong><?= e($order['client_name']) ?></div>
            <div class="info-item"><strong>Kontak</strong><?= e($order['client_email']) ?><?= $order['phone'] ? ' · ' . e($order['phone']) : '' ?></div>
            <div class="info-item"><strong>Jasa</strong><?= e($order['service_name']) ?></div>
            <div class="info-item"><strong>Manager</strong><?= e($order['manager_name'] ?? '-') ?></div>
            <div class="info-item"><strong>Prioritas</strong><?= e(ucfirst($order['priority'] ?? 'medium')) ?></div>
            <div class="info-item"><strong>Deadline</strong><?= !empty($order['deadline_date']) ? date('d M Y', strtotime($order['deadline_date'])) : '-' ?></div>
            <div class="info-item"><strong>Status</strong><?= e(ucfirst($order['status'])) ?></div>
            <div class="info-item"><strong>Pembayaran</strong><?= e(ucfirst($order['payment_status'] ?? 'belum ada')) ?></div>
        </div>

        <div class="section">
            <h2>Brief Klien</h2>
            <div class="brief"><?= e($order['brief'] ?? '') ?: '-' ?></div>
        </div>

        <div class="section">
            <h2>Ubah Status</h2>
            <form method="POST" action="<?= APP_URL ?>/designer/orders/<?= (int) $order['id'] ?>/status">
                <?= csrfField() ?>
                <select name="status" required>
                    <?php foreach ($designerStatuses as $s): ?>
                        <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>
</body>
</html>
