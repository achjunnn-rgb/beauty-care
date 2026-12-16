<?php
$title = 'Order Detail';
require_admin();

try {
    $id = Validator::positiveInt($_GET['id'] ?? 0, 'ID Pesanan');
} catch (ValidationException $e) {
    flash('error', 'Order tidak valid.');
    redirect('/admin/orders');
}

$stmt = $pdo->prepare("
    SELECT
        o.*,
        u.name AS user_name,
        u.email,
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
    WHERE o.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Order tidak ditemukan.');
    redirect('/admin/orders');
}

$allowedStatus = ['new', 'processed', 'shipped', 'in_transit', 'completed', 'cancelled'];
$allowedCouriers = array_merge([''], courier_options());
$allowedServices = array_merge([''], shipping_service_options());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $orderStatus = Validator::enum($_POST['order_status'] ?? '', $allowedStatus, 'Status Order');
        $courier = Validator::enum($_POST['courier'] ?? '', $allowedCouriers, 'Kurir');
        $shippingService = Validator::optionalString($_POST['shipping_service'] ?? '', 'Layanan Pengiriman', 100);
        if ($shippingService !== '' && !in_array($shippingService, shipping_service_options(), true) && $shippingService !== ($order['shipping_service'] ?? '')) {
            throw new ValidationException('Pilihan layanan pengiriman tidak valid.');
        }

        $trackingNumber = Validator::optionalString($_POST['tracking_number'] ?? '', 'Nomor Resi', 100);
        if ($trackingNumber !== '' && !preg_match('/^[a-zA-Z0-9\-]{5,100}$/', $trackingNumber)) {
            throw new ValidationException('Nomor resi hanya boleh berisi huruf, angka, dan tanda hubung (min. 5 karakter).');
        }

        if (in_array($orderStatus, ['shipped', 'in_transit'], true)) {
            if ($courier === '') {
                throw new ValidationException('Pilih kurir pengiriman saat status dikirim / dalam perjalanan.');
            }
            if ($trackingNumber === '') {
                throw new ValidationException('Masukkan nomor resi saat status dikirim / dalam perjalanan.');
            }
        }

        $shippingCost = Validator::nonNegativeFloat($_POST['shipping_cost'] ?? $order['shipping_cost'], 'Ongkos Kirim');
        $subtotalVal = (float) ($order['subtotal'] ?? 0);
        $newTotal = $subtotalVal + $shippingCost;

        $pdo->prepare('
            UPDATE orders
            SET order_status = ?, tracking_number = ?, courier = ?, shipping_service = ?, shipping_cost = ?, total = ?
            WHERE id = ?
        ')->execute([
            $orderStatus,
            $trackingNumber ?: null,
            $courier ?: null,
            $shippingService ?: null,
            $shippingCost,
            $newTotal,
            $id,
        ]);

        admin_log('Update status, resi, kurir & ongkir pesanan', [
            'order_id' => $id,
            'status' => $orderStatus,
            'tracking_number' => $trackingNumber,
            'courier' => $courier,
            'shipping_service' => $shippingService,
            'shipping_cost' => $shippingCost,
        ]);

        flash('success', 'Data pesanan berhasil diperbarui.');
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memperbarui pesanan.');
    }

    redirect('/admin/order-detail?id=' . $id);
}

$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();

$subtotal = (float) ($order['subtotal'] ?? 0);
$shippingCost = (float) ($order['shipping_cost'] ?? 0);
$total = (float) ($order['total'] ?? 0);
$courier = $order['courier'] ?? '';
$shippingService = $order['shipping_service'] ?? '';
$trackingNumber = $order['tracking_number'] ?? '';

require BASE_PATH . '/views/layouts/admin_header.php';
?>

<h1>Order Detail</h1>

<div class="card">
    <h3>Informasi Pesanan</h3>

    <p><strong>Invoice:</strong> <?= e($order['order_code']) ?></p>
    <p><strong>User:</strong> <?= e($order['user_name']) ?> (<?= e($order['email']) ?>)</p>
    <p><strong>Penerima:</strong> <?= e($order['recipient_name']) ?> - <?= e($order['phone']) ?></p>
    <p>
        <strong>Alamat:</strong>
        <?= e($order['address_line']) ?>,
        <?= !empty($order['district_name']) ? 'Kec. ' . e($order['district_name']) . ', ' : '' ?>
        <?= e($order['city']) ?>,
        <?= e($order['province']) ?>
        <?= e($order['postal_code']) ?>
    </p>

    <hr>

    <p><strong>Subtotal:</strong> <?= rupiah($subtotal) ?></p>
    <p><strong>Layanan:</strong> <?= $shippingService ? e($shippingService) : '<em style="color:#94a3b8;">Belum dipilih</em>' ?></p>
    <p><strong>Kurir:</strong> <?= $courier ? e(strtoupper($courier)) : '<em style="color:#94a3b8;">Belum diisi</em>' ?></p>
    <p><strong>No Resi:</strong> <?= $trackingNumber ? e($trackingNumber) : '<em style="color:#94a3b8;">Belum diisi</em>' ?></p>
    <p><strong>Ongkir:</strong> <?= rupiah($shippingCost) ?></p>
    <p><strong>Total Bayar:</strong> <?= rupiah($total) ?></p>

    <hr>

    <p><strong>Metode Pembayaran:</strong> <?= e($order['payment_method']) ?></p>
    <p><strong>Status Pembayaran:</strong> <?= order_status_badge($order['payment_status']) ?></p>
    <p><strong>Status Order:</strong> <?= order_status_badge($order['order_status']) ?></p>

    <?php if (!empty($order['received_confirmed_at'])): ?>
        <div style="background:#ecfdf5;border:1px solid #22c55e;padding:15px;border-radius:12px;margin-top:14px;">
            <strong style="color:#16a34a;">User telah mengonfirmasi barang sampai.</strong><br>
            <small>Dikonfirmasi pada: <?= date('d-m-Y H:i', strtotime($order['received_confirmed_at'])) ?></small>
        </div>
    <?php else: ?>
        <div style="background:#f8fafc;border:1px solid #e5e7eb;padding:15px;border-radius:12px;margin-top:14px;">
            <strong style="color:#64748b;">User belum mengonfirmasi barang sampai.</strong>
        </div>
    <?php endif; ?>

    <?php if (!empty($order['notes'])): ?>
        <p><strong>Catatan:</strong><br><?= nl2br(e($order['notes'])) ?></p>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Item Pesanan</h3>

    <div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Qty</th>
                <th>Harga</th>
                <th>Total</th>
            </tr>
        </thead>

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
</div>

<div class="card">
    <h3>Update Status, Pengiriman & Resi</h3>

    <form method="post" class="form-grid">
        <?= csrf_input() ?>

        <label>Status Order
            <select name="order_status" required>
                <?php foreach ($allowedStatus as $s): ?>
                    <option value="<?= $s ?>" <?= $order['order_status'] === $s ? 'selected' : '' ?>>
                        <?= ucfirst(str_replace('_', ' ', $s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="form-row-2">
            <label>Kurir / Jasa Pengiriman
                <select name="courier">
                    <option value="">-- Pilih Kurir --</option>
                    <?php foreach (courier_options() as $cOpt): ?>
                        <option value="<?= e($cOpt) ?>" <?= strcasecmp($courier, $cOpt) === 0 ? 'selected' : '' ?>>
                            <?= e($cOpt) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Layanan Pengiriman
                <select name="shipping_service">
                    <option value="">-- Pilih Layanan --</option>
                    <?php foreach (shipping_service_options() as $sOpt): ?>
                        <option value="<?= e($sOpt) ?>" <?= $shippingService === $sOpt ? 'selected' : '' ?>>
                            <?= e($sOpt) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if ($shippingService && !in_array($shippingService, shipping_service_options(), true)): ?>
                        <option value="<?= e($shippingService) ?>" selected><?= e($shippingService) ?></option>
                    <?php endif; ?>
                </select>
            </label>
        </div>

        <label>Nomor Resi
            <input
                type="text"
                name="tracking_number"
                value="<?= e($trackingNumber) ?>"
                placeholder="Contoh: JNE1234567890"
            >
        </label>

        <label>Ongkos Kirim (Rp)
            <input
                type="number"
                name="shipping_cost"
                value="<?= (int) $shippingCost ?>"
                min="0"
                step="500"
                required
            >
            <small style="color:#64748b;">Subtotal: <?= rupiah($subtotal) ?> — Total akan dihitung otomatis.</small>
        </label>

        <button class="btn">Update Pesanan</button>
    </form>
</div>

<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
