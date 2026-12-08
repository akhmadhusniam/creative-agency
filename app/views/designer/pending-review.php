<?php
$orders = $orders ?? [];
$successMsg = Session::getFlash('success');
$errorMsg = Session::getFlash('error');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
    <style>
        .designer-page { max-width: 1200px; margin: 2rem auto; padding: 2rem; }
        .page-head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap; }
        .page-head p { color: #666; margin-top: 0.5rem; }
        .orders-table { width: 100%; border-collapse: collapse; background: white; }
        .orders-table thead { background: #122A1C; color: white; }
        .orders-table th { padding: 1rem; text-align: left; font-weight: 600; }
        .orders-table td { padding: 1rem; border-bottom: 1px solid #D3DBD5; }
        .orders-table tbody tr:hover { background: #F7FBF3; }
        .status-badge, .priority-badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.85rem; }
        .priority-badge { font-size: 0.75rem; margin-left: 0.5rem; }
        .status-in_progress { background: #e7f3ff; color: #0066cc; }
        .status-revision { background: #ffe7f0; color: #cc0066; }
        .priority-low { background: #e7f5e7; color: #006600; }
        .priority-high { background: #ffe7e7; color: #cc0000; }
        .priority-urgent { background: #f5e7ff; color: #660099; font-weight: bold; }
        .btn { padding: 0.5rem 1rem; font-size: 0.85rem; background: #122A1C; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn:hover { background: #0A1911; }
        .btn-light { background: #E4E9E5; color: #122A1C; }
        .empty-state { text-align: center; padding: 3rem; color: #999; background: white; border: 1px solid #D3DBD5; border-radius: 8px; }
        .alert { padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; }
        .alert-success { background: #e7f5e7; color: #006600; }
        .alert-error { background: #ffe7e7; color: #cc0000; }
    </style>
</head>
<body>
    <div class="designer-page">
        <div class="page-head">
            <div>
                <h1><?= e($title) ?></h1>
                <p>Pesanan yang sedang dikerjakan atau perlu direvisi</p>
            </div>
            <div style="display:flex;align-items:center;gap:0.75rem;">
                <?php require VIEW_PATH . '/partials/notification-bell.php'; ?>
                <a href="<?= APP_URL ?>/designer/dashboard" class="btn btn-light">← Dashboard</a>
            </div>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success"><?= e($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="alert alert-error"><?= e($errorMsg) ?></div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <p>Tidak ada pesanan yang sedang dikerjakan atau direvisi.</p>
            </div>
        <?php else: ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order Code</th>
                        <th>Klien</th>
                        <th>Jasa</th>
                        <th>Status</th>
                        <th>Manager</th>
                        <th>Deadline</th>
                        <th>Diperbarui</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php $overdue = !empty($order['deadline_date']) && strtotime($order['deadline_date']) < time(); ?>
                        <tr>
                            <td><strong><?= e($order['order_code']) ?></strong></td>
                            <td><?= e($order['client_name']) ?></td>
                            <td><?= e($order['service_name']) ?></td>
                            <td>
                                <span class="status-badge status-<?= e($order['status']) ?>">
                                    <?= e(ucwords(str_replace('_', ' ', $order['status']))) ?>
                                </span>
                                <?php if (($order['priority'] ?? 'medium') !== 'medium'): ?>
                                    <span class="priority-badge priority-<?= e($order['priority']) ?>"><?= e(ucfirst($order['priority'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($order['manager_name'] ?? '-') ?></td>
                            <td <?= $overdue ? 'style="color:#cc0000;font-weight:bold;"' : '' ?>>
                                <?= !empty($order['deadline_date']) ? e(date('d M Y', strtotime($order['deadline_date']))) : '-' ?>
                            </td>
                            <td><?= e(date('d M Y H:i', strtotime($order['updated_at']))) ?></td>
                            <td><a href="<?= APP_URL ?>/designer/orders/<?= (int) $order['id'] ?>" class="btn">Lihat</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
