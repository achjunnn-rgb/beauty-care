<?php
use App\Services\InvoiceService;

$title = 'Invoice';
require_login();

try {
    $id = Validator::positiveInt($_GET['id'] ?? 0, 'ID Pesanan');
} catch (ValidationException $e) {
    flash('error', 'Invoice tidak valid.');
    redirect('/user/orders');
}

$stmt = $pdo->prepare("
    SELECT o.*,
           u.name AS customer_name,
           COALESCE(o.recipient_name_snapshot, a.recipient_name) AS recipient_name,
           COALESCE(o.phone_snapshot, a.phone) AS phone,
           COALESCE(o.address_line_snapshot, a.address_line) AS address_line,
           COALESCE(o.district_snapshot, d.name) AS district_name,
           COALESCE(o.city_snapshot, CONCAT(c.type, ' ', c.name)) AS city,
           COALESCE(o.province_snapshot, p.name) AS province,
           COALESCE(o.postal_code_snapshot, d.postal_code) AS postal_code
    FROM orders o
    JOIN users u ON u.id = o.user_id
    LEFT JOIN addresses a ON a.id = o.address_id
    LEFT JOIN districts d ON d.id = a.district_id
    LEFT JOIN cities c ON c.id = d.city_id
    LEFT JOIN provinces p ON p.id = c.province_id
    WHERE o.id = ? AND o.user_id = ?
    LIMIT 1
");
$stmt->execute([$id, current_user_id()]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Invoice tidak ditemukan.');
    redirect('/user/orders');
}

$invoice = InvoiceService::ensureExists($pdo, $order);

$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();

require BASE_PATH . '/views/layouts/header.php';
?>
<div class="invoice card print-area">
    <div class="invoice-head">
        <div>
            <h1>INVOICE</h1>
            <p style="margin:0;"><strong><?= e($invoice['invoice_number'] ?? $order['order_code']) ?></strong> • Order: <?= e($order['order_code']) ?></p>
            <p style="margin:4px 0 0;"><small>Tanggal: <?= e(date('d M Y, H:i', strtotime($invoice['invoice_date'] ?? $order['created_at']))) ?></small></p>
        </div>
        <div class="inline-form">
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/order-detail?id=<?= (int) $order['id'] ?>">← Detail Pesanan</a>
            <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Print</button>
            <a class="btn btn-sm" href="<?= BASE_URL ?>/user/invoice-pdf?id=<?= (int) $order['id'] ?>" target="_blank">Cetak PDF</a>
        </div>
    </div>

    <hr style="border:none;border-top:1px solid #f0e6ed;margin:18px 0;">

    <div class="form-row-2" style="margin-bottom:16px;">
        <div>
            <p style="margin:4px 0;"><strong>Customer:</strong> <?= e($order['customer_name']) ?></p>
            <p style="margin:4px 0;"><strong>Penerima:</strong> <?= e($order['recipient_name']) ?> - <?= e($order['phone']) ?></p>
            <p style="margin:4px 0;">
                <strong>Alamat:</strong>
                <?= e($order['address_line']) ?>,
                <?= !empty($order['district_name']) ? 'Kec. ' . e($order['district_name']) . ', ' : '' ?>
                <?= e($order['city']) ?>,
                <?= e($order['province']) ?>
                <?= e($order['postal_code']) ?>
            </p>
        </div>
        <div>
            <p style="margin:4px 0;"><strong>Metode Pembayaran:</strong> <?= e(strtoupper(str_replace('_', ' ', $order['payment_method']))) ?></p>
            <p style="margin:4px 0;"><strong>Status Pembayaran:</strong> <?= order_status_badge($order['payment_status']) ?></p>
            <p style="margin:4px 0;"><strong>Status Pesanan:</strong> <?= order_status_badge($order['order_status']) ?></p>
        </div>
    </div>

    <div class="table-responsive">
    <table class="table">
        <thead><tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Total</th></tr></thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['product_name']) ?></td>
                    <td><?= (int) $item['qty'] ?></td>
                    <td><?= rupiah($item['product_price']) ?></td>
                    <td><?= rupiah($item['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <div class="checkout-total" style="margin-top:18px;">
        <p>Subtotal: <strong><?= rupiah($order['subtotal']) ?></strong></p>
        <p>Ongkir: <strong><?= rupiah($order['shipping_cost']) ?></strong></p>
        <hr>
        <h3>Total: <strong><?= rupiah($order['total']) ?></strong></h3>
    </div>
</div>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
