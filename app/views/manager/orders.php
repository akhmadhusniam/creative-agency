<?php
$orders = $orders ?? [];
$allStatuses = $allStatuses ?? ['pending', 'confirmed', 'in_progress', 'revision', 'completed', 'cancelled'];
$allPriorities = $allPriorities ?? ['low', 'medium', 'high', 'urgent'];
$statusFilter = $statusFilter ?? '';
$priorityFilter = $priorityFilter ?? '';
$successMsg = Session::getFlash('success');
$errorMsg = Session::getFlash('error');
$label = static fn (string $v): string => ucwords(str_replace('_', ' ', $v));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
    <style>
        .manager-page { max-width: 1400px; margin: 2rem auto; padding: 2rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap; }
        .page-header p { color: #666; margin-top: 0.5rem; }
        .quick-nav { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }
        .quick-nav a { padding: 0.7rem 1.5rem; background: #122A1C; color: white; text-decoration: none; border-radius: 4px; font-size: 0.9rem; }
        .quick-nav a:hover { background: #0A1911; }
        .filters { display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; background: white; padding: 1.25rem 1.5rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .filters label { display: block; font-size: 0.8rem; font-weight: 600; color: #666; margin-bottom: 0.35rem; text-transform: uppercase; }
        .filters select { padding: 0.55rem 0.75rem; border: 1px solid #ddd; border-radius: 4px; min-width: 180px; background: white; }
        .section { background: white; padding: 2rem; border-radius: 8px; }
        .table-responsive { overflow-x: auto; }
        .orders-table { width: 100%; border-collapse: collapse; }
        .orders-table thead { background: #122A1C; color: white; }
        .orders-table th { padding: 1rem; text-align: left; font-weight: 600; font-size: 0.9rem; white-space: nowrap; }
        .orders-table td { padding: 0.8rem; border-bottom: 1px solid #D3DBD5; font-size: 0.9rem; vertical-align: middle; }
        .orders-table tbody tr:hover { background: #F7FBF3; }
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.8rem; white-space: nowrap; }
        .badge-pending { background: #fff3e7; color: #cc6600; }
        .badge-confirmed { background: #e7f0ff; color: #1e40af; }
        .badge-in_progress { background: #e7f3ff; color: #0066cc; }
        .badge-revision { background: #ffe7f0; color: #cc0066; }
        .badge-completed { background: #e7f5e7; color: #006600; }
        .badge-cancelled { background: #eee; color: #666; }
        .priority-low { background: #e7f5e7; }
        .priority-medium { background: #fff3e7; }
        .priority-high { background: #ffe7e7; }
        .priority-urgent { background: #f5e7ff; font-weight: bold; }
        .action-btn { padding: 0.4rem 0.8rem; background: #122A1C; color: white; border: none; cursor: pointer; border-radius: 3px; text-decoration: none; font-size: 0.8rem; display: inline-block; }
        .action-btn:hover { background: #0A1911; }
        .action-btn.light { background: #E4E9E5; color: #122A1C; }
        .action-btn.ok { background: #1f7a3a; }
        .action-btn.warn { background: #b45309; }
        .actions { display: flex; gap: 0.4rem; flex-wrap: wrap; }
        .actions form { margin: 0; }
        .empty-state { text-align: center; padding: 2rem; color: #999; }
        .muted { color: #999; }
        .alert { padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; }
        .alert-success { background: #e7f5e7; color: #006600; }
        .alert-error { background: #ffe7e7; color: #cc0000; }
    </style>
</head>
<body>
    <div class="manager-page">
        <div class="page-header">
            <div>
                <h1><?= e($title) ?></h1>
                <p><?= count($orders) ?> pesanan<?= ($statusFilter || $priorityFilter) ? ' sesuai filter' : '' ?></p>
            </div>
            <div class="quick-nav">
                <a href="<?= APP_URL ?>/manager/dashboard">Dashboard</a>
                <a href="<?= APP_URL ?>/manager/team">Tim</a>
                <a href="<?= APP_URL ?>/manager/analytics">Analytics</a>
            </div>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success"><?= e($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="alert alert-error"><?= e($errorMsg) ?></div>
        <?php endif; ?>

        <form class="filters" method="GET" action="<?= APP_URL ?>/manager/orders">
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <?php foreach ($allStatuses as $s): ?>
                        <option value="<?= e($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= e($label($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="priority">Prioritas</label>
                <select id="priority" name="priority">
                    <option value="">Semua prioritas</option>
                    <?php foreach ($allPriorities as $p): ?>
                        <option value="<?= e($p) ?>" <?= $priorityFilter === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="action-btn" style="padding:0.6rem 1.2rem;">Terapkan</button>
            <?php if ($statusFilter || $priorityFilter): ?>
                <a href="<?= APP_URL ?>/manager/orders" class="action-btn light" style="padding:0.6rem 1.2rem;">Reset</a>
            <?php endif; ?>
        </form>

        <div class="section">
            <?php if (empty($orders)): ?>
                <div class="empty-state">Tidak ada pesanan<?= ($statusFilter || $priorityFilter) ? ' yang sesuai filter' : '' ?>.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Order Code</th>
                                <th>Klien</th>
                                <th>Jasa</th>
                                <th>Designer</th>
                                <th>Status</th>
                                <th>Prioritas</th>
                                <th>Deadline</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $priority = $order['priority'] ?? 'medium';
                                $deadline = $order['deadline_date'] ?? null;
                                $overdue = $deadline && strtotime($deadline) < time() && !in_array($order['status'], ['completed', 'cancelled'], true);
                                ?>
                                <tr>
                                    <td><strong><?= e($order['order_code']) ?></strong></td>
                                    <td><?= e($order['client_name']) ?></td>
                                    <td><?= e($order['service_name']) ?></td>
                                    <td><?= $order['designer_name'] ? e($order['designer_name']) : '<span class="muted">Belum di-assign</span>' ?></td>
                                    <td><span class="badge badge-<?= e($order['status']) ?>"><?= e($label($order['status'])) ?></span></td>
                                    <td><span class="badge priority-<?= e($priority) ?>"><?= e(ucfirst($priority)) ?></span></td>
                                    <td <?= $overdue ? 'style="color:#cc0000;font-weight:bold;"' : '' ?>>
                                        <?= $deadline ? e(date('d M Y', strtotime($deadline))) : '-' ?>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <a href="<?= APP_URL ?>/manager/orders/<?= (int) $order['id'] ?>/edit" class="action-btn">Edit</a>
                                            <?php if ($order['status'] === 'in_progress'): ?>
                                                <form method="POST" action="<?= APP_URL ?>/manager/orders/<?= (int) $order['id'] ?>/approve">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="action-btn ok">Setujui</button>
                                                </form>
                                                <form method="POST" action="<?= APP_URL ?>/manager/orders/<?= (int) $order['id'] ?>/approve">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="action-btn warn">Revisi</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
