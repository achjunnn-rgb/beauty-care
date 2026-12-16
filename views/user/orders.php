<?php
$title = 'Pesanan Saya';
require_login();

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([current_user_id()]);
$orders = $stmt->fetchAll();

require BASE_PATH . '/views/layouts/header.php';
?>
<?php require BASE_PATH . '/views/partials/user_subnav.php'; ?>

<h1>Pesanan Saya</h1>

<div class="card">
    <div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Tanggal</th>
                <th>Total</th>
                <th>Status</th>
                <th>Pembayaran</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($orders)): ?>
            <tr>
                <td colspan="6" style="text-align:center;padding:28px 12px;">
                    Belum ada pesanan. <a href="<?= BASE_URL ?>/products" style="color:var(--primary-dark);font-weight:700;">Mulai belanja sekarang</a>
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><strong><?= e($order['order_code']) ?></strong></td>
                    <td><?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></td>
                    <td><?= rupiah($order['total']) ?></td>
                    <td><?= order_status_badge($order['order_status']) ?></td>
                    <td><?= order_status_badge($order['payment_status']) ?></td>
                    <td>
                        <div class="inline-form">
                            <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/user/order-detail?id=<?= (int) $order['id'] ?>">Detail</a>
                            <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/user/invoice?id=<?= (int) $order['id'] ?>">Invoice</a>

                            <?php if (in_array($order['order_status'], ['shipped', 'in_transit'], true)): ?>
                                <form method="post" action="<?= BASE_URL ?>/order/confirm" style="display:inline;">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <button class="btn btn-sm" onclick="return confirm('Yakin pesanan sudah diterima?')">
                                        Pesanan Diterima
                                    </button>
                                </form>
                            <?php elseif ($order['order_status'] === 'new' && $order['payment_status'] === 'pending'): ?>
                                <form method="post" action="<?= BASE_URL ?>/order/cancel" style="display:inline;">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <button class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                        Batalkan
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
