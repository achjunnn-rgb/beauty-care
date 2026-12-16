<?php
use App\Models\Region;

$title = 'Manajemen Wilayah & Kode Pos Unik';
require_admin();

$regionModel = new Region($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_city') {
            $provinceId = Validator::positiveInt($_POST['province_id'] ?? 0, 'Provinsi');
            $type = Validator::enum($_POST['type'] ?? '', ['Kota', 'Kabupaten'], 'Tipe Wilayah');
            $name = Validator::requiredString($_POST['city_name'] ?? '', 'Nama Kota/Kabupaten', 3, 100);

            QueryValidator::requireExists($pdo, 'provinces', $provinceId, 'Provinsi');

            $dup = $pdo->prepare('SELECT id FROM cities WHERE province_id = ? AND type = ? AND LOWER(name) = LOWER(?) LIMIT 1');
            $dup->execute([$provinceId, $type, $name]);
            if ($dup->fetch()) {
                throw new ValidationException("$type $name sudah terdaftar pada provinsi tersebut.");
            }

            $pdo->prepare('INSERT INTO cities(province_id, type, name) VALUES(?,?,?)')
                ->execute([$provinceId, $type, $name]);
            admin_log('Menambahkan kota/kabupaten', ['province_id' => $provinceId, 'type' => $type, 'name' => $name]);
            flash('success', "$type $name berhasil ditambahkan.");
        } elseif ($action === 'create_district') {
            $cityId = Validator::positiveInt($_POST['city_id'] ?? 0, 'Kota/Kabupaten');
            $name = Validator::requiredString($_POST['district_name'] ?? '', 'Nama Kecamatan/Daerah', 3, 100);
            $postalCode = Validator::postalCode($_POST['postal_code'] ?? '');

            QueryValidator::requireExists($pdo, 'cities', $cityId, 'Kota/Kabupaten');
            QueryValidator::requireUnique($pdo, 'districts', 'postal_code', $postalCode, 'Kode Pos');

            $dup = $pdo->prepare('SELECT id FROM districts WHERE city_id = ? AND LOWER(name) = LOWER(?) LIMIT 1');
            $dup->execute([$cityId, $name]);
            if ($dup->fetch()) {
                throw new ValidationException("Kecamatan/Daerah $name sudah terdaftar di kota tersebut.");
            }

            $pdo->prepare('INSERT INTO districts(city_id, name, postal_code) VALUES(?,?,?)')
                ->execute([$cityId, $name, $postalCode]);
            admin_log('Menambahkan daerah & kode pos unik', ['city_id' => $cityId, 'name' => $name, 'postal_code' => $postalCode]);
            flash('success', "Daerah $name dengan kode pos unik $postalCode berhasil ditambahkan.");
        } elseif ($action === 'delete_district') {
            $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Daerah');
            QueryValidator::requireExists($pdo, 'districts', $id, 'Kecamatan/Daerah');
            QueryValidator::requireNoDependents($pdo, 'addresses', 'district_id', $id, 'Daerah tidak dapat dihapus karena masih digunakan oleh alamat pelanggan.');

            $pdo->prepare('DELETE FROM districts WHERE id = ?')->execute([$id]);
            admin_log('Menghapus daerah', ['district_id' => $id]);
            flash('success', 'Daerah berhasil dihapus.');
        } else {
            throw new ValidationException('Aksi tidak valid.');
        }
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memproses data wilayah.');
    }

    redirect('/admin/regions');
}

$filterCityId = (int) ($_GET['city_id'] ?? 0);
$provinces = $regionModel->provinces();
$cities = $regionModel->citiesWithProvince();
$districts = $regionModel->districtsAll();

if ($filterCityId > 0) {
    $districts = array_values(array_filter($districts, fn ($d) => (int) $d['city_id'] === $filterCityId));
}

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Wilayah Ternormalisasi & Kode Pos Unik</h1>

<div class="grid two-cols">
    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="create_city">
        <h3>Tambah Kota / Kabupaten</h3>

        <label>Provinsi
            <select name="province_id" required>
                <option value="">-- Pilih Provinsi --</option>
                <?php foreach ($provinces as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Tipe
            <select name="type" required>
                <option value="Kota">Kota</option>
                <option value="Kabupaten">Kabupaten</option>
            </select>
        </label>

        <label>Nama Kota / Kabupaten
            <input type="text" name="city_name" required minlength="3" placeholder="Contoh: Banyuwangi">
        </label>

        <button class="btn" type="submit">Simpan Kota</button>
    </form>

    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="create_district">
        <h3>Tambah Kecamatan / Daerah (Kode Pos Unik)</h3>

        <label>Kota / Kabupaten
            <select name="city_id" required>
                <option value="">-- Pilih Kota / Kabupaten --</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?> (<?= e($c['province_name']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Nama Kecamatan / Daerah
            <input type="text" name="district_name" required minlength="3" placeholder="Contoh: Kebayoran Lama">
        </label>

        <label>Kode Pos (5 Digit Unik)
            <input type="text" name="postal_code" required pattern="\d{5}" maxlength="5" inputmode="numeric" placeholder="Contoh: 12240">
        </label>

        <button class="btn" type="submit">Simpan Daerah</button>
    </form>
</div>

<div class="card">
    <div class="toolbar" style="box-shadow:none;padding:0;border:none;margin-bottom:18px;">
        <h3 style="margin:0;">Daftar Daerah & Kode Pos Unik (<?= count($districts) ?>)</h3>
        <form method="get" style="flex-grow:0;">
            <select name="city_id">
                <option value="0">Semua Kota / Kabupaten</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $filterCityId === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Provinsi</th>
                <th>Kota / Kabupaten</th>
                <th>Kecamatan / Daerah</th>
                <th>Kode Pos (Unik)</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($districts as $d): ?>
                <tr>
                    <td><?= e($d['province_name']) ?></td>
                    <td><?= e($d['city_full_name']) ?></td>
                    <td><?= e($d['name']) ?></td>
                    <td><span class="badge badge-blue"><?= e($d['postal_code']) ?></span></td>
                    <td>
                        <form method="post" class="inline-form">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="delete_district">
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button class="btn btn-danger btn-sm" data-confirm="Hapus daerah ini?">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
