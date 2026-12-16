<?php
$title = 'Orders';
require_admin();

$allowedOrderStatus = ['', 'new', 'processed', 'shipped', 'in_transit', 'completed', 'cancelled'];
$allowedPaymentStatus = ['', 'pending', 'waiting_verification', 'paid', 'rejected'];

try {
    $status = Validator::enum($_GET['status'] ?? '', $allowedOrderStatus, 'Status Order');
    $payment = Validator::enum($_GET['payment'] ?? '', $allowedPaymentStatus, 'Status Pembayaran');
    $pg = QueryValidator::boundedPagination($_GET['page'] ?? 1, 10, 50);
} catch (ValidationException $e) {
    $status = '';
    $payment = '';
    $pg = QueryValidator::boundedPagination(1, 10, 50);
    flash('error', $e->getMessage());
}

$page = $pg['page'];
$limit = $pg['limit'];
$offset = $pg['offset'];

$where = ' WHERE 1=1 ';
$params = [];

if ($status !== '') {
    $where .= ' AND o.order_status = ? ';
    $params[] = $status;
}

if ($payment !== '') {
    $where .= ' AND o.payment_status = ? ';
    $params[] = $payment;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) total FROM orders o $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetch()['total'];
$totalPages = max(1, (int) ceil($total / $limit));

$stmt = $pdo->prepare("
    SELECT o.*, u.name AS user_name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    $where
    ORDER BY o.id DESC
    LIMIT ? OFFSET ?
");
$idx = 1;
foreach ($params as $val) {
    $stmt->bindValue($idx++, $val);
}
$stmt->bindValue($idx++, $limit, PDO::PARAM_INT);
$stmt->bindValue($idx, $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

require BASE_PATH . '/views/layouts/admin_header.php';
?>

<h1>Orders</h1>

<form method="get" class="toolbar">
    <select name="status">
        <option value="">Semua Status Order</option>
        <?php foreach (['new', 'processed', 'shipped', 'in_transit', 'completed', 'cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>
                <?= ucfirst(str_replace('_', ' ', $s)) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="payment">
        <option value="">Semua Status Pembayaran</option>
        <?php foreach (['pending', 'waiting_verification', 'paid', 'rejected'] as $p): ?>
            <option value="<?= $p ?>" <?= $payment === $p ? 'selected' : '' ?>>
                <?= ucfirst(str_replace('_', ' ', $p)) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button class="btn">Filter</button>
</form>

<div class="table-responsive">
<table class="table admin-table">
    <thead>
        <tr>
            <th>Invoice</th>
            <th>User</th>
            <th>Ongkir</th>
            <th>Total</th>
            <th>Resi</th>
            <th>Order Status</th>
            <th>Payment</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><?= e($order['order_code']) ?></td>
                <td><?= e($order['user_name']) ?></td>
                <td><?= rupiah($order['shipping_cost'] ?? 0) ?></td>
                <td><?= rupiah($order['total']) ?></td>
                <td>
                    <?php if (!empty($order['tracking_number'])): ?>
                        <span style="font-family:monospace;font-size:13px;"><?= e($order['tracking_number']) ?></span>
                        <?php if (!empty($order['courier'])): ?>
                            <br><small style="color:#64748b;"><?= e(strtoupper($order['courier'])) ?></small>
                        <?php endif; ?>
                    <?php else: ?>
                        <em style="color:#94a3b8;">Belum ada resi</em>
                    <?php endif; ?>
                </td>
                <td><?= order_status_badge($order['order_status']) ?></td>
                <td><?= order_status_badge($order['payment_status']) ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/admin/order-detail?id=<?= (int) $order['id'] ?>">Detail</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a
            class="page-link <?= $i === $page ? 'active' : '' ?>"
            href="<?= BASE_URL ?>/admin/orders?status=<?= urlencode($status) ?>&payment=<?= urlencode($payment) ?>&page=<?= $i ?>"
        >
            <?= $i ?>
        </a>
    <?php endfor; ?>
</div>

<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
