<?php
$title = 'Detail Pesanan';
require_login();

use App\Services\UploadService;

try {
    $id = Validator::positiveInt($_GET['id'] ?? 0, 'ID Pesanan');
    $order = QueryValidator::requireOwned($pdo, 'orders', $id, current_user_id(), 'Pesanan');
} catch (Throwable $e) {
    flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Order tidak ditemukan.');
    redirect('/user/orders');
}

$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();

$payHistStmt = $pdo->prepare('SELECT * FROM payment_confirmations WHERE order_id = ? ORDER BY id DESC');
$payHistStmt->execute([$id]);
$paymentConfirmations = $payHistStmt->fetchAll();

$method = $order['payment_method'] ?? '';

$methodText = match ($method) {
    'bank_transfer' => 'Transfer Bank',
    'ewallet' => 'E-Wallet',
    'qris' => 'QRIS',
    'cod' => 'COD',
    default => 'Metode Pembayaran'
};

$subtotal = (float) ($order['subtotal'] ?? 0);
$shippingCost = (float) ($order['shipping_cost'] ?? 0);
$total = (float) ($order['total'] ?? 0);
$courier = $order['courier'] ?? '';
$shippingService = $order['shipping_service'] ?? '';
$trackingNumber = $order['tracking_number'] ?? '';
$orderStatus = strtolower(trim($order['order_status'] ?? 'new'));
$receivedConfirmedAt = $order['received_confirmed_at'] ?? '';

$trackingUrl = '';
if ($trackingNumber && $orderStatus !== 'cancelled') {
    $trackingUrl = 'https://cekresi.com/?noresi=' . urlencode($trackingNumber);
}

$trackingSteps = [
    'new' => 'Pesanan dibuat',
    'processed' => 'Pesanan diproses',
    'shipped' => 'Pesanan dikirim',
    'in_transit' => 'Dalam perjalanan',
    'completed' => 'Pesanan selesai',
];

$statusOrderMap = array_keys($trackingSteps);
$currentStepIndex = array_search($orderStatus, $statusOrderMap, true);
if ($currentStepIndex === false) {
    $currentStepIndex = -1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        if (isset($_POST['confirm_received'])) {
            if (!in_array($orderStatus, ['shipped', 'in_transit'], true)) {
                throw new ValidationException('Pesanan belum bisa dikonfirmasi sampai.');
            }
            if (!empty($receivedConfirmedAt)) {
                throw new ValidationException('Pesanan sudah dikonfirmasi diterima sebelumnya.');
            }

            $pdo->prepare("
                UPDATE orders
                SET order_status = 'completed', received_confirmed_at = NOW()
                WHERE id = ? AND user_id = ?
            ")->execute([$id, current_user_id()]);

            flash('success', 'Terima kasih, pesanan telah dikonfirmasi diterima.');
            redirect('/user/order-detail?id=' . $id);
        }

        if ($orderStatus === 'cancelled') {
            throw new ValidationException('Pesanan sudah dibatalkan.');
        }

        if ($method === 'cod' || !in_array($order['payment_status'], ['unpaid', 'pending', 'rejected'], true)) {
            throw new ValidationException('Status pesanan ini tidak memerlukan upload bukti pembayaran.');
        }

        $senderName = Validator::personName($_POST['sender_name'] ?? '', 'Nama Pengirim');
        $bankChoices = bank_options_by_method($method);
        $bankName = Validator::enum($_POST['bank_name'] ?? '', $bankChoices, 'Bank / Metode Pengirim');
        $amount = Validator::positiveFloat($_POST['transfer_amount'] ?? 0, 'Jumlah Transfer');

        if ($total > 0 && $amount < $total) {
            throw new ValidationException('Jumlah transfer tidak boleh kurang dari total tagihan (' . rupiah($total) . ').');
        }

        if (empty($_FILES['proof_image']) || ($_FILES['proof_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException('File bukti pembayaran wajib diupload.');
        }

        $proof = UploadService::uploadImage($_FILES['proof_image'], UPLOAD_PAYMENT_DIR);
        if (!$proof) {
            throw new ValidationException('Bukti pembayaran gagal diproses.');
        }

        $pdo->beginTransaction();

        $ins = $pdo->prepare('
            INSERT INTO payment_confirmations(
                order_id, sender_name, bank_name, transfer_amount, proof_image, verification_status
            ) VALUES(?,?,?,?,?,?)
        ');
        $ins->execute([$id, $senderName, $bankName, $amount, $proof, 'pending']);

        $pdo->prepare("UPDATE orders SET payment_status = 'waiting_verification' WHERE id = ? AND user_id = ?")
            ->execute([$id, current_user_id()]);

        $pdo->commit();
        flash('success', 'Bukti pembayaran berhasil diupload.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e->getMessage());
    }
    redirect('/user/order-detail?id=' . $id);
}

$bankSettings = $pdo->query("
    SELECT setting_key, setting_value
    FROM settings
    WHERE setting_key IN ('bank_name','bank_account_name','bank_account_number')
")->fetchAll();

$bank = [];
foreach ($bankSettings as $row) {
    $bank[$row['setting_key']] = $row['setting_value'];
}

$bankChoices = bank_options_by_method($method);

require BASE_PATH . '/views/layouts/header.php';
?>
<?php require BASE_PATH . '/views/partials/user_subnav.php'; ?>

<div class="catalog-head">
    <h1>Detail Pesanan</h1>
    <div class="inline-form">
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/user/orders">← Pesanan Saya</a>
        <a class="btn btn-sm" href="<?= BASE_URL ?>/user/invoice?id=<?= (int) $order['id'] ?>">Lihat Invoice</a>
    </div>
</div>

<div class="card">
    <h3>Informasi Pesanan</h3>

    <p>Invoice: <strong><?= e($order['order_code']) ?></strong></p>
    <p>Tanggal Pesan: <strong><?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></strong></p>
    <p>Status Order: <?= order_status_badge($orderStatus) ?></p>
    <p>Status Pembayaran: <?= order_status_badge($order['payment_status']) ?></p>
    <p>Metode Pembayaran: <strong><?= e($methodText) ?></strong></p>
    <p>
        Alamat Pengiriman:
        <?= e($order['recipient_name_snapshot']) ?> (<?= e($order['phone_snapshot']) ?>) —
        <?= e($order['address_line_snapshot']) ?>,
        <?= !empty($order['district_snapshot']) ? 'Kec. ' . e($order['district_snapshot']) . ', ' : '' ?>
        <?= e($order['city_snapshot']) ?>,
        <?= e($order['province_snapshot']) ?>
        <?= e($order['postal_code_snapshot']) ?>
    </p>

    <hr>

    <h3>Tracking Pengiriman</h3>

    <?php if ($orderStatus === 'cancelled'): ?>
        <p style="color:#dc2626;font-weight:600;">
            Pesanan dibatalkan. Pelacakan paket tidak tersedia.
        </p>
    <?php else: ?>
        <div style="display:grid;gap:12px;margin-top:12px;">
            <?php foreach ($trackingSteps as $statusKey => $label): ?>
                <?php
                    $stepIndex = array_search($statusKey, $statusOrderMap, true);
                    $isDone = $stepIndex !== false && $stepIndex <= $currentStepIndex;
                    $isCurrent = $statusKey === $orderStatus;
                ?>

                <div style="
                    display:flex;
                    align-items:center;
                    gap:12px;
                    padding:12px;
                    border-radius:12px;
                    background: <?= $isDone ? '#ecfdf5' : '#f8fafc' ?>;
                    border:1px solid <?= $isCurrent ? '#22c55e' : '#e5e7eb' ?>;
                ">
                    <div style="
                        width:28px;
                        height:28px;
                        border-radius:50%;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        font-weight:700;
                        background: <?= $isDone ? '#22c55e' : '#e5e7eb' ?>;
                        color: <?= $isDone ? '#ffffff' : '#64748b' ?>;
                    ">
                        <?= $isDone ? '✓' : $stepIndex + 1 ?>
                    </div>

                    <div>
                        <strong><?= e($label) ?></strong>
                        <?php if ($isCurrent): ?>
                            <br><small>Status saat ini</small>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (in_array($orderStatus, ['shipped', 'in_transit'], true) && empty($receivedConfirmedAt)): ?>
            <form method="post" style="margin-top:16px;">
                <?= csrf_input() ?>
                <input type="hidden" name="confirm_received" value="1">
                <button type="submit" class="btn" onclick="return confirm('Apakah Anda yakin barang sudah diterima?')">
                    Konfirmasi Barang Telah Sampai
                </button>
            </form>
        <?php elseif ($orderStatus === 'new' && $order['payment_status'] === 'pending'): ?>
            <form method="post" action="<?= BASE_URL ?>/order/cancel" style="margin-top:16px;">
                <?= csrf_input() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <button type="submit" class="btn btn-danger" onclick="return confirm('Yakin ingin membatalkan pesanan ini?')">
                    Batalkan Pesanan
                </button>
            </form>
        <?php endif; ?>

        <?php if (!empty($receivedConfirmedAt)): ?>
            <div style="background:#ecfdf5;border:1px solid #22c55e;padding:15px;border-radius:12px;margin-top:16px;">
                <strong style="color:#16a34a;">Anda telah mengonfirmasi bahwa barang sudah diterima.</strong><br>
                <small>Dikonfirmasi pada: <?= date('d-m-Y H:i', strtotime($receivedConfirmedAt)) ?></small>
            </div>
        <?php elseif ($orderStatus === 'completed'): ?>
            <div style="background:#eff6ff;border:1px solid #3b82f6;padding:15px;border-radius:12px;margin-top:16px;">
                <strong style="color:#2563eb;">✓ Pesanan telah selesai.</strong>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <hr>

    <h3>Informasi Pengiriman</h3>

    <?php if ($orderStatus === 'cancelled'): ?>
        <p>No Resi: <strong>Tidak tersedia karena pesanan dibatalkan.</strong></p>
    <?php else: ?>
        <?php if (!empty($shippingService)): ?>
            <p>Layanan: <strong><?= e($shippingService) ?></strong></p>
        <?php endif; ?>
        <?php if (!empty($courier)): ?>
            <p>Kurir: <strong><?= e(strtoupper($courier)) ?></strong></p>
        <?php endif; ?>

        <p>No Resi:
            <strong><?= $trackingNumber ? e($trackingNumber) : 'Belum tersedia, pesanan sedang diproses.' ?></strong>
        </p>

        <?php if ($trackingNumber && $trackingUrl): ?>
            <p>
                <a class="btn btn-outline" href="<?= e($trackingUrl) ?>" target="_blank">Lacak Paket</a>
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <p>Ongkos Kirim:
        <strong>
            <?= $shippingCost > 0 ? rupiah($shippingCost) : '<em style="color:#d97706;">Sedang dikonfirmasi admin</em>' ?>
        </strong>
    </p>

    <hr>

    <h3>Ringkasan Pembayaran</h3>
    <p>Subtotal: <strong><?= rupiah($subtotal) ?></strong></p>
    <p>Ongkir: <strong><?= $shippingCost > 0 ? rupiah($shippingCost) : 'Menunggu konfirmasi admin' ?></strong></p>
    <p>Total Bayar: <strong><?= rupiah($total) ?></strong></p>

    <hr>

    <h3><?= e($methodText) ?></h3>

    <?php if ($method === 'bank_transfer'): ?>
        <p><?= e($bank['bank_name'] ?? '') ?> - <?= e($bank['bank_account_number'] ?? '') ?> a.n <?= e($bank['bank_account_name'] ?? '') ?></p>
    <?php elseif ($method === 'ewallet'): ?>
        <p>DANA / OVO / GoPay / ShopeePay: 081234567890 a.n Glowé Skincare</p>
    <?php elseif ($method === 'qris'): ?>
        <p>Scan QRIS untuk melakukan pembayaran.</p>
        <p>
            <img src="<?= BASE_URL ?>/assets/img/qr_link_gambar.png" alt="QRIS" style="max-width:220px;border-radius:12px;border:1px solid #eee;padding:10px;background:#fff;">
        </p>
    <?php elseif ($method === 'cod'): ?>
        <p>Pembayaran dilakukan saat pesanan diterima.</p>
    <?php endif; ?>

    <p>
        <a class="btn btn-outline" target="_blank" href="<?= whatsapp_order_url($order['order_code'], (float) $order['total']) ?>">
            Hubungi Admin via WhatsApp
        </a>
    </p>

    <hr>

    <h3>Item Pesanan</h3>
    <ul>
        <?php foreach ($items as $item): ?>
            <li>
                <?= e($item['product_name']) ?>
                x <?= (int) $item['qty'] ?>
                = <?= rupiah($item['line_total']) ?>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<?php if (!empty($paymentConfirmations)): ?>
    <div class="card" style="margin-top:22px;">
        <h3>Riwayat Konfirmasi Pembayaran</h3>
        <?php foreach ($paymentConfirmations as $pc): ?>
            <div class="address-item">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                    <strong><?= e($pc['sender_name']) ?> (<?= e($pc['bank_name']) ?>) — <?= rupiah($pc['transfer_amount']) ?></strong>
                    <?= order_status_badge($pc['verification_status']) ?>
                </div>
                <p style="margin:6px 0;"><small>Dikirim pada: <?= e(date('d M Y, H:i', strtotime($pc['created_at']))) ?></small></p>
                <?php if (!empty($pc['admin_notes'])): ?>
                    <div class="alert <?= $pc['verification_status'] === 'rejected' ? 'error' : 'success' ?>" style="margin:8px 0;">
                        <strong>Catatan Admin:</strong> <?= nl2br(e($pc['admin_notes'])) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($pc['proof_image'])): ?>
                    <img src="<?= e(payment_proof_url($pc['proof_image'])) ?>" alt="Bukti Pembayaran" style="max-width:220px;border-radius:12px;border:1px solid #f3dce8;margin-top:8px;">
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($orderStatus !== 'cancelled' && $method !== 'cod' && in_array($order['payment_status'], ['unpaid', 'pending', 'rejected'], true)): ?>
    <div class="card" style="margin-top:22px;">
        <h3>
            <?php
            echo match ($method) {
                'bank_transfer' => 'Upload Bukti Transfer',
                'ewallet' => 'Upload Bukti Pembayaran E-Wallet',
                'qris' => 'Upload Bukti Pembayaran QRIS',
                default => 'Upload Bukti Pembayaran'
            };
            ?>
        </h3>

        <?php if ($shippingCost <= 0): ?>
            <div class="payment-hint-box" style="margin-bottom:14px;background:#fffbeb;border-color:#fde68a;color:#92400e;">
                <strong>Perhatian:</strong> Ongkos kirim untuk kota Anda sedang dikonfirmasi oleh admin. Sebaiknya tunggu admin memperbarui ongkos kirim sebelum melakukan transfer agar nominal pembayaran sesuai tagihan akhir.
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="form-grid">
            <?= csrf_input() ?>

            <label>Nama Pengirim
                <input type="text" name="sender_name" minlength="3" required placeholder="Nama pengirim sesuai rekening">
            </label>

            <label><?= $method === 'ewallet' ? 'E-Wallet Pengirim' : ($method === 'qris' ? 'Metode' : 'Bank Pengirim') ?>
                <select name="bank_name" required>
                    <?php foreach ($bankChoices as $choice): ?>
                        <option value="<?= e($choice) ?>"><?= e($choice) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Jumlah Transfer (Tagihan: <?= rupiah($total) ?>)
                <input type="number" name="transfer_amount" min="<?= max(1, (int) $total) ?>" value="<?= (int) $total ?>" required>
            </label>

            <label>Bukti Pembayaran
                <input type="file" name="proof_image" accept=".jpg,.jpeg,.png,.webp" required>
            </label>

            <button class="btn">Kirim Verifikasi</button>
        </form>
    </div>
<?php endif; ?>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
