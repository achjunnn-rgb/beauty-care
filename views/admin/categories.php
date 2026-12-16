<?php
use App\Models\Category;

$title = 'Categories';
require_admin();

$categoryModel = new Category($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'create';

    try {
        if ($action === 'create') {
            $name = Validator::requiredString($_POST['name'] ?? '', 'Nama Kategori', 2, 100);
            QueryValidator::requireUnique($pdo, 'categories', 'name', $name, 'Nama Kategori');

            $categoryModel->create($name);
            admin_log('Menambahkan kategori', ['name' => $name]);
            flash('success', 'Kategori ditambahkan.');
        } elseif ($action === 'update') {
            $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Kategori');
            $name = Validator::requiredString($_POST['name'] ?? '', 'Nama Kategori', 2, 100);

            QueryValidator::requireExists($pdo, 'categories', $id, 'Kategori');
            QueryValidator::requireUnique($pdo, 'categories', 'name', $name, 'Nama Kategori', $id);

            $categoryModel->update($id, $name);
            admin_log('Mengupdate kategori', ['id' => $id, 'name' => $name]);
            flash('success', 'Kategori diperbarui.');
        } elseif ($action === 'delete') {
            $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Kategori');
            QueryValidator::requireExists($pdo, 'categories', $id, 'Kategori');
            QueryValidator::requireNoDependents($pdo, 'products', 'category_id', $id, 'Kategori tidak dapat dihapus karena masih digunakan oleh produk.');

            $categoryModel->delete($id);
            admin_log('Menghapus kategori', ['id' => $id]);
            flash('success', 'Kategori berhasil dihapus.');
        } else {
            throw new ValidationException('Aksi tidak valid.');
        }
    } catch (Throwable $e) {
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal memproses kategori.');
    }

    redirect('/admin/categories');
}

$editId = (int) ($_GET['edit'] ?? 0);
$editCategory = $editId > 0 ? $categoryModel->find($editId) : null;
$categories = $categoryModel->all();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Categories</h1>
<div class="grid admin-split-layout">
    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= (int) ($editCategory['id'] ?? 0) ?>">

        <label>Nama Kategori
            <input type="text" name="name" minlength="2" maxlength="100" value="<?= e($editCategory['name'] ?? '') ?>" required>
        </label>

        <div class="inline-form">
            <button class="btn"><?= $editCategory ? 'Update' : 'Simpan' ?></button>
            <?php if ($editCategory): ?>
                <a class="btn btn-sm" style="background:#64748b;" href="<?= BASE_URL ?>/admin/categories">Batal</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= e($category['name']) ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/categories?edit=<?= (int) $category['id'] ?>">Edit</a>
                            <form method="post" class="inline-form" style="display:inline-flex">
                                <?= csrf_input() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                <button class="btn btn-danger btn-sm" data-confirm="Hapus kategori ini?">Hapus</button>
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
