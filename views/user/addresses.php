<?php
use App\Models\Address;
use App\Models\Region;

$title = 'Alamat Saya';
require_login();

$userId = current_user_id();
$addressModel = new Address($pdo);
$regionModel = new Region($pdo);
$regionTree = $regionModel->frontendTree();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        try {
            $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Alamat');
            QueryValidator::requireOwned($pdo, 'addresses', $id, $userId, 'Alamat');
            QueryValidator::requireNoDependents(
                $pdo,
                'orders',
                'address_id',
                $id,
                'Alamat tidak dapat dihapus karena sudah digunakan pada riwayat pesanan.'
            );

            $addressModel->delete($id, $userId);
            flash('success', 'Alamat berhasil dihapus.');
        } catch (Throwable $e) {
            flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal menghapus alamat.');
        }
        redirect('/user/addresses');
    }

    if ($action === 'create') {
        flash_old($_POST);
        try {
            $verified = QueryValidator::verifyAddressPayload($pdo, $_POST, true);

            $addressModel->create([
                'user_id' => $userId,
                'label' => $verified['label'],
                'recipient_name' => $verified['recipient_name'],
                'phone' => $verified['phone'],
                'district_id' => $verified['district_id'],
                'address_line' => $verified['address_line'],
                'landmark' => $verified['landmark'],
                'notes' => $verified['notes'],
                'is_default' => $verified['is_default'],
                'verification_status' => 'verified',
                'is_verified' => 1,
                'verification_note' => 'Terverifikasi sistem (Kode Pos ' . $verified['region']['postal_code'] . ')',
                'verified_at' => date('Y-m-d H:i:s'),
            ]);

            consume_old();
            flash('success', 'Alamat berhasil diverifikasi dan disimpan.');
        } catch (Throwable $e) {
            flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal menyimpan alamat.');
        }
        redirect('/user/addresses');
    }

    flash('error', 'Aksi tidak valid.');
    redirect('/user/addresses');
}

$addresses = $addressModel->byUser($userId);

$addrValues = [
    'label' => old('label', 'Rumah'),
    'recipient_name' => old('recipient_name', current_user()['name'] ?? ''),
    'phone' => old('phone', current_user()['phone'] ?? ''),
    'province_id' => old('province_id', ''),
    'city_id' => old('city_id', ''),
    'district_id' => old('district_id', ''),
    'postal_code' => old('postal_code', ''),
    'address_line' => old('address_line', ''),
    'landmark' => old('landmark', ''),
    'notes' => old('notes', ''),
    'is_default' => old('is_default', ''),
];

require BASE_PATH . '/views/layouts/header.php';
?>
<?php require BASE_PATH . '/views/partials/user_subnav.php'; ?>
<h1>Alamat Saya</h1>
<p style="margin-top:-6px;">Pengisian alamat terintegrasi dengan wilayah ternormalisasi & verifikasi kode pos unik per daerah.</p>

<div class="grid two-cols">
    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="create">
        <h3>Tambah Alamat Baru</h3>

        <?php
        $formIdPrefix = 'add_addr';
        $showRecipientFields = true;
        $showDefaultToggle = true;
        require BASE_PATH . '/views/partials/address_region_fields.php';
        ?>

        <button class="btn" type="submit">Verifikasi & Simpan Alamat</button>
    </form>

    <div class="card">
        <h3>Daftar Alamat Tersimpan</h3>
        <?php if (empty($addresses)): ?>
            <p>Belum ada alamat tersimpan. Tambahkan alamat terverifikasi di samping.</p>
        <?php else: ?>
            <?php foreach ($addresses as $address): ?>
                <div class="address-item">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                        <strong>
                            [<?= e($address['label']) ?>] <?= e($address['recipient_name']) ?>
                            <?= !empty($address['is_default']) ? '<span class="badge badge-blue">Default</span>' : '' ?>
                        </strong>
                        <?php if (($address['verification_status'] ?? '') === 'verified' && (int) $address['is_verified'] === 1): ?>
                            <span class="badge badge-green">✓ Terverifikasi</span>
                        <?php elseif (($address['verification_status'] ?? '') === 'rejected'): ?>
                            <span class="badge badge-red">✕ Ditolak</span>
                        <?php else: ?>
                            <span class="badge badge-yellow">Perlu Verifikasi</span>
                        <?php endif; ?>
                    </div>

                    <p style="margin:4px 0;"><?= e($address['phone']) ?></p>
                    <p style="margin:4px 0;"><?= e($address['address_line']) ?></p>
                    <?php if (!empty($address['landmark'])): ?>
                        <p style="margin:4px 0;"><small>Patokan: <?= e($address['landmark']) ?></small></p>
                    <?php endif; ?>
                    <p style="margin:4px 0;">
                        Kec. <?= e($address['district_name']) ?>, <?= e($address['city']) ?>, <?= e($address['province']) ?> — <strong><?= e($address['postal_code']) ?></strong>
                    </p>
                    <?php if (!empty($address['verification_note'])): ?>
                        <p style="margin:4px 0;color:#64748b;"><small><?= e($address['verification_note']) ?></small></p>
                    <?php endif; ?>

                    <div class="inline-form" style="margin-top:10px;">
                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/user/address-edit?id=<?= (int) $address['id'] ?>">Edit / Verifikasi</a>
                        <form method="post" class="inline-form">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $address['id'] ?>">
                            <button class="btn btn-danger btn-sm" data-confirm="Hapus alamat ini?">Hapus</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
