<?php
// app/views/finance/payments.php — antrean konfirmasi + daftar semua tagihan
$activeAdmin  = 'payments';
$pageTitle    = $title;
$pageSubtitle = 'Cocokkan transfer yang masuk, lalu konfirmasi atau tandai gagal.';
require VIEW_PATH . '/finance/_shell.php';

$queue = array_filter($todo, static fn($p) => $p['status'] === 'pending');
$refunds = array_filter($todo, static fn($p) => $p['status'] === 'paid');
$today = date('Y-m-d');
$filterUrl = static fn(string $status) => APP_URL . '/finance/payments?' . e(http_build_query(array_filter(['status' => $status, 'q' => $search], 'strlen')));
?>
<style>
.filters{display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:1.25rem}
.filters a{padding:.4rem .95rem;border:1px solid var(--line);border-radius:999px;font-size:.82rem;color:var(--muted)}
.filters a.active{background:var(--ink);border-color:var(--ink);color:#fff}
.bill{border:1px solid var(--line);border-radius:var(--radius);padding:1.1rem 1.25rem;display:grid;grid-template-columns:minmax(200px,1fr) 2fr;gap:1rem 1.5rem;scroll-margin-top:1rem}
.bill + .bill{margin-top:.8rem}
.bill:target{border-color:var(--ink);box-shadow:0 0 0 3px var(--accent)}
.bill h3{font-family:var(--ff-head);font-size:.98rem;font-weight:700}
.bill .meta{font-size:.82rem;color:var(--muted);line-height:1.6}
.bill .amount{font-family:var(--ff-head);font-size:1.25rem;font-weight:800;margin-top:.35rem}
.bill form{display:grid;grid-template-columns:1fr 1fr;gap:.7rem}
.bill .field{margin:0}
.bill .field.full{grid-column:1/-1}
.bill .acts{grid-column:1/-1;display:flex;gap:.5rem;flex-wrap:wrap;justify-content:flex-end}
.bill .warn{grid-column:1/-1;font-size:.85rem;color:var(--danger)}
@media(max-width:760px){.bill,.bill form{grid-template-columns:1fr}}
</style>

<form class="filter-bar" method="GET">
  <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
  <div class="filter-group">
    <label for="q">Cari tagihan</label>
    <input type="search" id="q" name="q" maxlength="150" placeholder="Kode, invoice, nama, email" value="<?= e($search) ?>">
  </div>
  <button type="submit" class="btn btn-primary">Cari</button>
  <?php if ($search !== ''): ?><a href="<?= APP_URL ?>/finance/payments" class="btn btn-ghost">Reset</a><?php endif; ?>
</form>

<div class="filters">
  <a href="<?= $filterUrl('') ?>" class="<?= $statusFilter === '' ? 'active' : '' ?>">Semua</a>
  <?php foreach (PAYMENT_STATUS_LABELS as $key => $label): ?>
    <a href="<?= $filterUrl($key) ?>" class="<?= $statusFilter === $key ? 'active' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($queue): ?>
  <div class="card">
    <div class="card-head"><h2>Menunggu konfirmasi (<?= count($queue) ?>)</h2></div>
    <?php foreach ($queue as $p): $cancelled = $p['order_status'] === 'cancelled'; $pid = (int) $p['id']; ?>
      <div class="bill" id="pay-<?= $pid ?>">
        <div>
          <h3><?= e($p['order_code']) ?></h3>
          <div class="meta"><?= e($p['client_name']) ?> · <?= e($p['service_name']) ?><br>Tagihan dibuat <?= tgl('d M Y', $p['created_at']) ?></div>
          <div class="amount"><?= formatRupiah((float) $p['amount']) ?></div>
          <a href="<?= APP_URL ?>/finance/invoice/<?= $pid ?>" target="_blank" class="meta">Lihat tagihan ↗</a>
          <?php if (!empty($p['proof_path'])): ?>
            <br><a href="<?= APP_URL ?>/finance/payments/<?= $pid ?>/proof" target="_blank" rel="noopener" class="meta"><b>Bukti transfer klien ↗</b> · <?= tgl('d M Y H:i', $p['proof_uploaded_at']) ?></a>
          <?php else: ?>
            <br><span class="meta">Belum ada bukti transfer dari klien.</span>
          <?php endif; ?>
        </div>

        <?php if ($cancelled): ?>
          <form method="POST" action="<?= APP_URL ?>/finance/payments/<?= $pid ?>/fail" data-async>
            <?= csrfField() ?>
            <p class="warn">Pesanan ini sudah dibatalkan — tagihannya tidak bisa disetujui. Tandai gagal agar tidak terhitung lagi.</p>
            <div class="field full"><label for="fn-<?= $pid ?>">Catatan</label><input id="fn-<?= $pid ?>" name="notes" maxlength="1000" value="Pesanan dibatalkan"></div>
            <div class="acts"><button type="submit" class="btn btn-danger">Tandai gagal</button></div>
          </form>
        <?php else: ?>
          <form method="POST" action="<?= APP_URL ?>/finance/payments/<?= $pid ?>/approve" data-async>
            <?= csrfField() ?>
            <div class="field">
              <label for="m-<?= $pid ?>">Metode <span class="req">*</span></label>
              <select id="m-<?= $pid ?>" name="payment_method" required>
                <?php foreach (PAYMENT_METHODS as $m): ?><option><?= e($m) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="d-<?= $pid ?>">Tanggal uang diterima <span class="req">*</span></label>
              <input type="date" id="d-<?= $pid ?>" name="paid_date" value="<?= $today ?>" max="<?= $today ?>" required>
            </div>
            <div class="field full">
              <label for="n-<?= $pid ?>">Catatan</label>
              <input id="n-<?= $pid ?>" name="notes" maxlength="1000" placeholder="Mis. bank pengirim, nama rekening, nomor referensi">
            </div>
            <div class="acts">
              <button type="submit" formaction="<?= APP_URL ?>/finance/payments/<?= $pid ?>/fail" formnovalidate class="btn btn-ghost" onclick="return confirm('Tandai tagihan <?= e($p['order_code']) ?> gagal?')">Tandai gagal</button>
              <button type="submit" class="btn btn-accent">Konfirmasi lunas</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($refunds): ?>
  <div class="card">
    <div class="card-head"><h2>Perlu pengembalian dana (<?= count($refunds) ?>)</h2></div>
    <?php foreach ($refunds as $p): $pid = (int) $p['id']; ?>
      <div class="bill" id="pay-<?= $pid ?>">
        <div>
          <h3><?= e($p['order_code']) ?></h3>
          <div class="meta"><?= e($p['client_name']) ?> · <?= e($p['service_name']) ?><br>Pesanan dibatalkan setelah lunas</div>
          <div class="amount"><?= formatRupiah((float) $p['amount']) ?></div>
          <a href="<?= APP_URL ?>/finance/invoice/<?= $pid ?>" target="_blank" class="meta">Lihat invoice ↗</a>
        </div>
        <form method="POST" action="<?= APP_URL ?>/finance/payments/<?= $pid ?>/refund" data-async>
          <?= csrfField() ?>
          <div class="field">
            <label for="ra-<?= $pid ?>">Jumlah dikembalikan (Rp) <span class="req">*</span></label>
            <input type="number" id="ra-<?= $pid ?>" name="refund_amount" min="1" max="<?= (float) $p['amount'] ?>" step="any" value="<?= (float) $p['amount'] ?>" required>
          </div>
          <div class="field">
            <label for="rd-<?= $pid ?>">Tanggal transfer <span class="req">*</span></label>
            <input type="date" id="rd-<?= $pid ?>" name="refund_date" value="<?= $today ?>" max="<?= $today ?>" required>
          </div>
          <div class="field full">
            <label for="rn-<?= $pid ?>">Rincian untuk klien (wajib bila tidak kembali penuh)</label>
            <input id="rn-<?= $pid ?>" name="refund_note" maxlength="1000" placeholder="Mis. sketsa awal Rp 250.000 sudah dikerjakan">
          </div>
          <div class="acts"><button type="submit" class="btn btn-accent">Catat pengembalian</button></div>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-head"><h2><?= $statusFilter !== '' ? e(PAYMENT_STATUS_LABELS[$statusFilter] ?? 'Tagihan') : 'Semua tagihan' ?></h2><span class="num"><?= list_count($payments, 'tagihan') ?></span></div>
  <?php if (!$payments): ?>
    <div class="empty"><h3>Tidak ada tagihan untuk filter ini</h3></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Pesanan</th><th>Klien</th><th>Jumlah</th><th>Metode</th><th>Status</th><th>Status pesanan</th><th>Tanggal</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><b><?= e($p['order_code']) ?></b></td>
              <td><?= e($p['client_name']) ?></td>
              <td><?= formatRupiah((float) $p['amount']) ?><?php if ($p['status'] === 'refunded'): ?><br><small class="num">kembali <?= formatRupiah((float) $p['refund_amount']) ?></small><?php endif; ?></td>
              <td><?= e($p['payment_method'] ?: '—') ?></td>
              <td><span class="badge badge-<?= e($p['status']) ?>"><?= e(PAYMENT_STATUS_LABELS[$p['status']] ?? $p['status']) ?></span></td>
              <td><span class="badge badge-<?= e($p['order_status']) ?>"><?= e(ORDER_STATUS_LABELS[$p['order_status']] ?? $p['order_status']) ?></span></td>
              <td><?= tgl('d M Y', $p['paid_date'] ?? $p['created_at']) ?></td>
              <td>
                <?php if ($p['status'] === 'pending'): ?>
                  <a href="#pay-<?= (int) $p['id'] ?>" class="btn btn-sm btn-primary">Proses</a>
                <?php elseif ($p['status'] === 'paid' && $p['order_status'] === 'cancelled'): ?>
                  <a href="#pay-<?= (int) $p['id'] ?>" class="btn btn-sm btn-primary">Kembalikan dana</a>
                <?php elseif (in_array($p['status'], ['paid', 'refunded'], true)): ?>
                  <a href="<?= APP_URL ?>/finance/invoice/<?= (int) $p['id'] ?>" class="btn btn-sm" target="_blank">Invoice</a>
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
