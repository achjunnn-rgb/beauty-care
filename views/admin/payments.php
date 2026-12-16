<?php
use App\Controllers\PaymentController;

$title = 'Payments';
require_admin();

$paymentController = new PaymentController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $paymentId = Validator::positiveInt($_POST['payment_id'] ?? 0, 'ID Pembayaran');
        $action = Validator::enum($_POST['action'] ?? '', ['verify', 'reject'], 'Aksi Verifikasi');
        $notes = Validator::optionalString($_POST['admin_notes'] ?? '', 'Catatan Admin', 500);

        if ($action === 'verify') {
            $paymentController->verify($pdo, $paymentId, (int) current_user_id(), $notes);
            admin_log('Verifikasi pembayaran', ['payment_id' => $paymentId, 'action' => 'verify']);
            flash('success', 'Pembayaran berhasil diverifikasi.');
        } else {
            $paymentController->reject($pdo, $paymentId, (int) current_user_id(), $notes);
            admin_log('Tolak pembayaran', ['payment_id' => $paymentId, 'action' => 'reject']);
            flash('success', 'Pembayaran ditolak.');
        }
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memperbarui status pembayaran.');
    }

    redirect('/admin/payments');
}

$list = $pdo->query("
    SELECT pc.*,
           o.order_code,
           o.total,
           u.name AS user_name,
           admin.name AS verified_by_name
    FROM payment_confirmations pc
    JOIN orders o ON o.id = pc.order_id
    JOIN users u ON u.id = o.user_id
    LEFT JOIN users admin ON admin.id = pc.verified_by
    ORDER BY pc.id DESC
")->fetchAll();
require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Payment Verification</h1>
<div class="grid">
<?php foreach ($list as $row): ?>
    <div class="card">
        <p><strong><?= e($row['order_code']) ?></strong> - <?= e($row['user_name']) ?></p>
        <p>Pengirim: <?= e($row['sender_name']) ?> (<?= e($row['bank_name']) ?>)</p>
        <p>Jumlah: <?= rupiah($row['transfer_amount']) ?> / Tagihan: <?= rupiah($row['total']) ?></p>
        <p>Status: <?= order_status_badge($row['verification_status']) ?></p>
        <?php if (!empty($row['admin_notes'])): ?>
            <p><strong>Catatan:</strong> <?= nl2br(e($row['admin_notes'])) ?></p>
        <?php endif; ?>
        <?php if (!empty($row['verified_by_name'])): ?>
            <p><strong>Diverifikasi oleh:</strong> <?= e($row['verified_by_name']) ?></p>
        <?php endif; ?>
        <?php if (!empty($row['verified_at'])): ?>
            <p><strong>Waktu verifikasi:</strong> <?= e($row['verified_at']) ?></p>
        <?php endif; ?>
        <?php if (!empty($row['proof_image'])): ?>
            <img class="proof-thumb" src="<?= e(payment_proof_url($row['proof_image'])) ?>" alt="proof">
        <?php endif; ?>
        <form method="post" class="form-grid compact">
            <?= csrf_input() ?>
            <input type="hidden" name="payment_id" value="<?= (int) $row['id'] ?>">
            <textarea name="admin_notes" maxlength="500" placeholder="Catatan admin"><?= e($row['admin_notes'] ?? '') ?></textarea>
            <div class="inline-form">
                <button class="btn" name="action" value="verify">Verify</button>
                <button class="btn btn-danger" name="action" value="reject">Reject</button>
            </div>
        </form>
    </div>
<?php endforeach; ?>
</div>
<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
