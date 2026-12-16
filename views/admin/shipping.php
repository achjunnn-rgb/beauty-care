<?php
use App\Models\Region;
use App\Models\Shipping;

$title = 'Shipping Rates';
require_admin();

$shippingModel = new Shipping($pdo);
$regionModel = new Region($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'create';

    try {
        if ($action === 'create') {
            $cityId = Validator::positiveInt($_POST['city_id'] ?? 0, 'Kota/Kabupaten');
            $label = Validator::enum($_POST['label'] ?? '', shipping_label_options(), 'Layanan Ongkir');
            $cost = Validator::nonNegativeFloat($_POST['cost'] ?? -1, 'Biaya Ongkir');
            $estimatedDays = Validator::requiredString($_POST['estimated_days'] ?? '2-3 hari', 'Estimasi Pengiriman', 2, 30);

            QueryValidator::requireExists($pdo, 'cities', $cityId, 'Kota/Kabupaten');

            $dupStmt = $pdo->prepare('SELECT id FROM shipping_rates WHERE city_id = ? AND label = ? LIMIT 1');
            $dupStmt->execute([$cityId, $label]);
            if ($dupStmt->fetch()) {
                throw new ValidationException("Tarif ongkir untuk kota dan layanan $label sudah terdaftar.");
            }

            $shippingModel->create($cityId, $label, $cost, $estimatedDays);
            admin_log('Menambahkan ongkir', ['city_id' => $cityId, 'label' => $label, 'cost' => $cost]);
            flash('success', 'Ongkir berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Ongkir');
            $cityId = Validator::positiveInt($_POST['city_id'] ?? 0, 'Kota/Kabupaten');
            $label = Validator::enum($_POST['label'] ?? '', shipping_label_options(), 'Layanan Ongkir');
            $cost = Validator::nonNegativeFloat($_POST['cost'] ?? -1, 'Biaya Ongkir');
            $estimatedDays = Validator::requiredString($_POST['estimated_days'] ?? '2-3 hari', 'Estimasi Pengiriman', 2, 30);
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            QueryValidator::requireExists($pdo, 'shipping_rates', $id, 'Data Ongkir');
            QueryValidator::requireExists($pdo, 'cities', $cityId, 'Kota/Kabupaten');

            $dupStmt = $pdo->prepare('SELECT id FROM shipping_rates WHERE city_id = ? AND label = ? AND id <> ? LIMIT 1');
            $dupStmt->execute([$cityId, $label, $id]);
            if ($dupStmt->fetch()) {
                throw new ValidationException("Tarif ongkir untuk kota dan layanan $label sudah terdaftar.");
            }

            $shippingModel->update($id, $cityId, $label, $cost, $estimatedDays, $isActive);
            admin_log('Mengupdate ongkir', ['id' => $id, 'city_id' => $cityId, 'label' => $label, 'cost' => $cost]);
            flash('success', 'Ongkir berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Ongkir');
            QueryValidator::requireExists($pdo, 'shipping_rates', $id, 'Data Ongkir');
            $shippingModel->delete($id);
            admin_log('Menghapus ongkir', ['id' => $id]);
            flash('success', 'Ongkir berhasil dihapus.');
        } else {
            throw new ValidationException('Aksi tidak valid.');
        }
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memproses data ongkir.');
    }

    redirect('/admin/shipping');
}

$editId = (int) ($_GET['edit'] ?? 0);
$editRate = $editId > 0 ? $shippingModel->find($editId) : null;

$cities = $regionModel->citiesWithProvince();
$rates = $shippingModel->all();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Shipping Rates (Kota Ternormalisasi)</h1>
<div class="grid admin-split-layout">
    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="<?= $editRate ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= (int) ($editRate['id'] ?? 0) ?>">

        <label>Kota / Kabupaten
            <select name="city_id" required>
                <option value="">-- Pilih Kota / Kabupaten --</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) ($editRate['city_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['full_name']) ?> (<?= e($c['province_name']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Layanan Pengiriman
            <select name="label" required>
                <?php foreach (shipping_label_options() as $opt): ?>
                    <option value="<?= e($opt) ?>" <?= ($editRate['label'] ?? 'Reguler') === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Biaya Ongkir (Rp)
            <input type="number" name="cost" min="0" step="500" value="<?= e((string) (int) ($editRate['cost'] ?? 0)) ?>" required>
        </label>

        <label>Estimasi Pengiriman
            <input type="text" name="estimated_days" value="<?= e($editRate['estimated_days'] ?? '2-3 hari') ?>" placeholder="Contoh: 1-2 hari" required>
        </label>

        <label>
            <input type="checkbox" name="is_active" <?= !isset($editRate['is_active']) || $editRate['is_active'] ? 'checked' : '' ?>>
            Aktif
        </label>

        <div class="inline-form">
            <button class="btn"><?= $editRate ? 'Update' : 'Simpan' ?></button>
            <?php if ($editRate): ?>
                <a class="btn btn-sm" style="background:#64748b;" href="<?= BASE_URL ?>/admin/shipping">Batal</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kota / Provinsi</th>
                    <th>Layanan</th>
                    <th>Biaya</th>
                    <th>Estimasi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rates as $rate): ?>
                    <tr>
                        <td>
                            <strong><?= e($rate['city']) ?></strong><br>
                            <small><?= e($rate['province_name']) ?></small>
                        </td>
                        <td><?= e($rate['label']) ?></td>
                        <td><?= rupiah($rate['cost']) ?></td>
                        <td><?= e($rate['estimated_days'] ?? '-') ?></td>
                        <td><?= $rate['is_active'] ? '<span class="badge badge-green">Aktif</span>' : '<span class="badge badge-red">Nonaktif</span>' ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/shipping?edit=<?= (int) $rate['id'] ?>">Edit</a>
                            <form method="post" class="inline-form" style="display:inline-flex">
                                <?= csrf_input() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $rate['id'] ?>">
                                <button class="btn btn-danger btn-sm" data-confirm="Hapus ongkir ini?">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
