<?php
use App\Models\Address;
use App\Models\Region;

$title = 'Edit & Verifikasi Alamat';
require_login();

$userId = current_user_id();
$addressModel = new Address($pdo);
$regionModel = new Region($pdo);

try {
    $id = Validator::positiveInt($_GET['id'] ?? 0, 'ID Alamat');
    $address = $addressModel->findForUser($id, $userId);
    if (!$address) {
        throw new ValidationException('Alamat tidak ditemukan.');
    }
} catch (Throwable $e) {
    flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Alamat tidak valid.');
    redirect('/user/addresses');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    flash_old($_POST);

    try {
        $verified = QueryValidator::verifyAddressPayload($pdo, $_POST, true);

        $addressModel->updateForUser($id, $userId, [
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
            'verification_note' => 'Diperbarui & terverifikasi (Kode Pos ' . $verified['region']['postal_code'] . ')',
            'verified_at' => date('Y-m-d H:i:s'),
        ]);

        consume_old();
        flash('success', 'Alamat berhasil diperbarui dan terverifikasi.');
        redirect('/user/addresses');
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memperbarui alamat.');
        redirect('/user/address-edit?id=' . $id);
    }
}

$regionTree = $regionModel->frontendTree();

$addrValues = [
    'label' => old('label', $address['label']),
    'recipient_name' => old('recipient_name', $address['recipient_name']),
    'phone' => old('phone', $address['phone']),
    'province_id' => old('province_id', $address['province_id']),
    'city_id' => old('city_id', $address['city_id']),
    'district_id' => old('district_id', $address['district_id']),
    'postal_code' => old('postal_code', $address['postal_code']),
    'address_line' => old('address_line', $address['address_line']),
    'landmark' => old('landmark', $address['landmark'] ?? ''),
    'notes' => old('notes', $address['notes'] ?? ''),
    'is_default' => old('is_default', $address['is_default']),
];

require BASE_PATH . '/views/layouts/header.php';
?>
<?php require BASE_PATH . '/views/partials/user_subnav.php'; ?>
<h1>Edit & Verifikasi Alamat</h1>
<form method="post" class="card form-grid">
    <?= csrf_input() ?>

    <?php
    $formIdPrefix = 'edit_addr';
    $showRecipientFields = true;
    $showDefaultToggle = true;
    require BASE_PATH . '/views/partials/address_region_fields.php';
    ?>

    <div class="inline-form">
        <button class="btn" type="submit">Update & Verifikasi Alamat</button>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/user/addresses">Batal</a>
    </div>
</form>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
