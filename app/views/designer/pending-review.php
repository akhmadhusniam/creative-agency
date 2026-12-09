<?php $orders = $orders ?? []; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
    <style>
        .page { max-width: 1200px; margin: 2rem auto; padding: 2rem; }
        .orders-table { width: 100%; border-collapse: collapse; background: white; }
        .orders-table thead { background: #122A1C; color: white; }
        .orders-table th, .orders-table td { padding: 1rem; text-align: left; }
        .orders-table td { border-bottom: 1px solid #D3DBD5; }
        .btn { padding: 0.5rem 1rem; font-size: 0.85rem; background: #122A1C; color: white; border-radius: 4px; text-decoration: none; display: inline-block; }
        .empty-state { text-align: center; padding: 3rem; color: #999; }
    </style>
</head>
<body>
    <div class="page">
        <p><a href="<?= APP_URL ?>/designer/dashboard" class="btn">← Dashboard</a></p>
        <h1><?= e($title) ?></h1>

        <?php if (empty($orders)): ?>
            <div class="empty-state">Tidak ada pesanan yang sedang dikerjakan atau direvisi.</div>
        <?php else: ?>
            <table class="orders-table">
                <thead>
                    <tr><th>Order Code</th><th>Klien</th><th>Jasa</th><th>Status</th><th>Update Terakhir</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['order_code']) ?></strong></td>
                            <td><?= e($order['client_name']) ?></td>
                            <td><?= e($order['service_name']) ?></td>
                            <td><?= e(ucfirst($order['status'])) ?></td>
                            <td><?= date('d M Y H:i', strtotime($order['updated_at'])) ?></td>
                            <td><a href="<?= APP_URL ?>/designer/orders/<?= (int) $order['id'] ?>" class="btn">Lihat</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
