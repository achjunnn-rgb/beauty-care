<?php
use App\Models\Address;

$title = 'Verifikasi Alamat Pelanggan';
require_admin();

$addressModel = new Address($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $id = Validator::positiveInt($_POST['address_id'] ?? 0, 'ID Alamat');
        $action = Validator::enum($_POST['action'] ?? '', ['verify', 'reject'], 'Aksi Verifikasi');
        $note = Validator::optionalString($_POST['verification_note'] ?? '', 'Catatan Verifikasi', 255);

        QueryValidator::requireExists($pdo, 'addresses', $id, 'Alamat');

        $status = $action === 'verify' ? 'verified' : 'rejected';
        $isVerified = $action === 'verify' ? 1 : 0;
        if ($status === 'rejected' && $note === '') {
            $note = 'Alamat perlu diperbaiki/dilengkapi oleh pelanggan.';
        }

        $pdo->prepare('
            UPDATE addresses
            SET verification_status = ?, is_verified = ?, verification_note = ?, verified_at = NOW(), verified_by = ?
            WHERE id = ?
        ')->execute([$status, $isVerified, $note, current_user_id(), $id]);

        admin_log('Verifikasi alamat pelanggan', [
            'address_id' => $id,
            'status' => $status,
            'note' => $note,
        ]);

        flash('success', 'Status verifikasi alamat diperbarui.');
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memproses verifikasi alamat.');
    }

    redirect('/admin/addresses');
}

$addresses = $addressModel->allForAdmin();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Verifikasi Alamat Pelanggan</h1>

<div class="card">
    <div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Pelanggan</th>
                <th>Penerima</th>
                <th>Wilayah & Kode Pos</th>
                <th>Alamat Detail</th>
                <th>Status</th>
                <th>Aksi Verifikasi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($addresses as $addr): ?>
                <tr>
                    <td>
                        <strong><?= e($addr['user_name']) ?></strong><br>
                        <small><?= e($addr['user_email']) ?></small>
                    </td>
                    <td>
                        [<?= e($addr['label']) ?>] <?= e($addr['recipient_name']) ?><br>
                        <small><?= e($addr['phone']) ?></small>
                    </td>
                    <td>
                        Kec. <?= e($addr['district_name']) ?><br>
                        <?= e($addr['city']) ?>, <?= e($addr['province']) ?><br>
                        <span class="badge badge-blue"><?= e($addr['postal_code']) ?></span>
                    </td>
                    <td>
                        <?= e($addr['address_line']) ?>
                        <?php if (!empty($addr['landmark'])): ?>
                            <br><small>Patokan: <?= e($addr['landmark']) ?></small>
                        <?php endif; ?>
                        <?php if (!empty($addr['verification_note'])): ?>
                            <br><small style="color:#64748b;">Catatan: <?= e($addr['verification_note']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= order_status_badge($addr['verification_status']) ?></td>
                    <td>
                        <form method="post" class="form-grid" style="gap:8px;min-width:155px;">
                            <?= csrf_input() ?>
                            <input type="hidden" name="address_id" value="<?= (int) $addr['id'] ?>">
                            <input type="text" name="verification_note" value="<?= e($addr['verification_note'] ?? '') ?>" placeholder="Catatan verifikasi" style="min-height:36px;padding:6px 10px;">
                            <div class="inline-form">
                                <button class="btn btn-sm" type="submit" name="action" value="verify">Verify</button>
                                <button class="btn btn-danger btn-sm" type="submit" name="action" value="reject">Reject</button>
                            </div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
