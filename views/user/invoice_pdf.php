<?php
require_login();

use App\Services\InvoiceService;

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

ob_start();
?>
<html>
<head>
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#182136;} table{width:100%;border-collapse:collapse;margin-top:12px;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#f8fafc;} h1{margin-bottom:4px;color:#ec148c;} .total{margin-top:20px;text-align:right;}
</style>
</head>
<body>
<h1>INVOICE - Beauty Care</h1>
<p><strong>No. Invoice:</strong> <?= e($invoice['invoice_number'] ?? $order['order_code']) ?> | <strong>Order:</strong> <?= e($order['order_code']) ?></p>
<p><strong>Tanggal:</strong> <?= e(date('d M Y, H:i', strtotime($invoice['invoice_date'] ?? $order['created_at']))) ?> | <strong>Status Pembayaran:</strong> <?= e(strtoupper(str_replace('_', ' ', $order['payment_status']))) ?></p>
<p><strong>Metode Pembayaran:</strong> <?= e(strtoupper(str_replace('_', ' ', $order['payment_method']))) ?></p>
<p><strong>Customer:</strong> <?= e($order['customer_name']) ?></p>
<p><strong>Penerima:</strong> <?= e($order['recipient_name']) ?> - <?= e($order['phone']) ?></p>
<p><strong>Alamat:</strong> <?= e($order['address_line']) ?>, <?= !empty($order['district_name']) ? 'Kec. ' . e($order['district_name']) . ', ' : '' ?><?= e($order['city']) ?>, <?= e($order['province']) ?> <?= e($order['postal_code']) ?></p>
<table>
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
<div class="total">
<p>Subtotal: <?= rupiah($order['subtotal']) ?></p>
<p>Ongkir: <?= rupiah($order['shipping_cost']) ?></p>
<p><strong>Total: <?= rupiah($order['total']) ?></strong></p>
</div>
</body>
</html>
<?php
$html = ob_get_clean();
InvoiceService::streamPdf($html, 'invoice-' . ($invoice['invoice_number'] ?? $order['order_code']) . '.pdf');
