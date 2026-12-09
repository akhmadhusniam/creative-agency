<?php
$orders = $orders ?? [];
$success  = Session::getFlash('success');
$errorMsg = Session::getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
    <style>
        .page { max-width: 1300px; margin: 2rem auto; padding: 2rem; }
        .filters { display: flex; gap: 0.75rem; margin-bottom: 1.5rem; align-items: center; }
        .filters select { padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; }
        .orders-table { width: 100%; border-collapse: collapse; background: white; }
        .orders-table thead { background: #122A1C; color: white; }
        .orders-table th, .orders-table td { padding: 0.85rem; text-align: left; }
        .orders-table td { border-bottom: 1px solid #D3DBD5; }
        .btn { padding: 0.5rem 1rem; font-size: 0.85rem; background: #122A1C; color: white; border: none; border-radius: 4px; text-decoration: none; display: inline-block; cursor: pointer; }
        .btn-secondary { background: #E4E9E5; color: #122A1C; }
        .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; }
        .alert-success { background: #e7f5e7; color: #006600; }
        .alert-error { background: #ffe7e7; color: #cc0000; }
        .overdue { color: #cc0000; font-weight: bold; }
        .empty-state { text-align: center; padding: 3rem; color: #999; }
    </style>
</head>
<body>
    <div class="page">
        <p><a href="<?= APP_URL ?>/manager/dashboard" class="btn btn-secondary">← Dashboard</a></p>
        <h1><?= e($title) ?></h1>

        <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
        <?php if ($errorMsg): ?><div class="alert alert-error"><?= e($errorMsg) ?></div><?php endif; ?>

        <form method="GET" class="filters">
            <select name="status">
                <option value="">Semua status</option>
                <?php foreach ($allStatuses as $s): ?>
                    <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="priority">
                <option value="">Semua prioritas</option>
                <?php foreach ($allPriorities as $p): ?>
                    <option value="<?= $p ?>" <?= $priorityFilter === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Filter</button>
        </form>

        <?php if (empty($orders)): ?>
            <div class="empty-state">Tidak ada pesanan.</div>
        <?php else: ?>
            <table class="orders-table">
                <thead>
                    <tr><th>Order Code</th><th>Klien</th><th>Jasa</th><th>Designer</th><th>Status</th><th>Prioritas</th><th>Deadline</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php $late = !empty($order['deadline_date']) && strtotime($order['deadline_date']) < time()
                            && !in_array($order['status'], ['completed', 'cancelled'], true); ?>
                        <tr>
                            <td><strong><?= e($order['order_code']) ?></strong></td>
                            <td><?= e($order['client_name']) ?></td>
                            <td><?= e($order['service_name']) ?></td>
                            <td><?= e($order['designer_name'] ?? '-') ?></td>
                            <td><?= e(ucfirst($order['status'])) ?></td>
                            <td><?= e(ucfirst($order['priority'] ?? 'medium')) ?></td>
                            <td class="<?= $late ? 'overdue' : '' ?>">
                                <?= !empty($order['deadline_date']) ? date('d M Y', strtotime($order['deadline_date'])) : '-' ?>
                            </td>
                            <td><a href="<?= APP_URL ?>/manager/orders/<?= (int) $order['id'] ?>/edit" class="btn">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
