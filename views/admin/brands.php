<?php
use App\Models\Brand;

$title = 'Brands';
require_admin();

$brandModel = new Brand($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'create';

    try {
        if ($action === 'create') {
            $name = Validator::requiredString($_POST['name'] ?? '', 'Nama Brand', 2, 100);
            $description = Validator::optionalString($_POST['description'] ?? '', 'Deskripsi', 1000);
            QueryValidator::requireUnique($pdo, 'brands', 'name', $name, 'Nama Brand');

            $brandModel->create($name, $description);
            admin_log('Menambahkan brand', ['name' => $name, 'description' => $description]);
            flash('success', 'Brand ditambahkan.');
        } elseif ($action === 'update') {
            $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Brand');
            $name = Validator::requiredString($_POST['name'] ?? '', 'Nama Brand', 2, 100);
            $description = Validator::optionalString($_POST['description'] ?? '', 'Deskripsi', 1000);

            QueryValidator::requireExists($pdo, 'brands', $id, 'Brand');
            QueryValidator::requireUnique($pdo, 'brands', 'name', $name, 'Nama Brand', $id);

            $brandModel->update($id, $name, $description);
            admin_log('Mengubah brand', ['brand_id' => $id, 'name' => $name, 'description' => $description]);
            flash('success', 'Brand diperbarui.');
        } elseif ($action === 'delete') {
            $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Brand');
            QueryValidator::requireExists($pdo, 'brands', $id, 'Brand');
            QueryValidator::requireNoDependents($pdo, 'products', 'brand_id', $id, 'Brand tidak dapat dihapus karena masih memiliki produk.');

            $brandModel->delete($id);
            admin_log('Menghapus brand', ['id' => $id]);
            flash('success', 'Brand berhasil dihapus.');
        } else {
            throw new ValidationException('Aksi tidak valid.');
        }
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memproses data brand.');
    }

    redirect('/admin/brands');
}

$editId = (int) ($_GET['edit'] ?? 0);
$editBrand = $editId > 0 ? $brandModel->find($editId) : null;
$brands = $brandModel->all();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Brands</h1>

<div class="grid admin-split-layout">
    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="<?= $editBrand ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= (int) ($editBrand['id'] ?? 0) ?>">

        <label>Nama Brand
            <input type="text" name="name" minlength="2" maxlength="100" value="<?= e($editBrand['name'] ?? '') ?>" required>
        </label>

        <label>Deskripsi
            <textarea name="description" maxlength="1000"><?= e($editBrand['description'] ?? '') ?></textarea>
        </label>

        <div class="inline-form">
            <button class="btn"><?= $editBrand ? 'Update' : 'Simpan' ?></button>
            <?php if ($editBrand): ?>
                <a class="btn btn-sm" style="background:#64748b;" href="<?= BASE_URL ?>/admin/brands">Batal</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Deskripsi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($brands as $brand): ?>
                    <tr>
                        <td><?= e($brand['name']) ?></td>
                        <td><?= e($brand['description']) ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/brands?edit=<?= (int) $brand['id'] ?>">Edit</a>
                            <form method="post" class="inline-form" style="display:inline-flex">
                                <?= csrf_input() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $brand['id'] ?>">
                                <button class="btn btn-danger btn-sm" data-confirm="Hapus brand ini?">Hapus</button>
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
