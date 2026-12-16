<?php
use App\Services\UploadService;

$title = 'Edit Produk';
require_admin();

try {
    $id = Validator::positiveInt($_GET['id'] ?? 0, 'ID Produk');
    $product = QueryValidator::requireExists($pdo, 'products', $id, 'Produk');
} catch (Throwable $e) {
    flash('error', 'Produk tidak ditemukan.');
    redirect('/admin/products');
}

$brands = $pdo->query('SELECT * FROM brands ORDER BY name ASC')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $brandId = Validator::positiveInt($_POST['brand_id'] ?? 0, 'Brand');
        $categoryId = Validator::positiveInt($_POST['category_id'] ?? 0, 'Kategori');
        $name = Validator::requiredString($_POST['name'] ?? '', 'Nama Produk', 3, 150);
        $description = Validator::requiredString($_POST['description'] ?? '', 'Deskripsi Produk', 5, 5000);
        $price = Validator::positiveFloat($_POST['price'] ?? 0, 'Harga Produk');
        $stock = Validator::nonNegativeInt($_POST['stock'] ?? 0, 'Stok Produk');
        $sku = Validator::optionalString($_POST['sku'] ?? '', 'SKU', 100);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $expireDate = null;
        if (!empty($_POST['expired_date'])) {
            $expireDate = Validator::date($_POST['expired_date'], 'Tanggal Kadaluarsa');
        }

        QueryValidator::requireExists($pdo, 'brands', $brandId, 'Brand');
        QueryValidator::requireExists($pdo, 'categories', $categoryId, 'Kategori');
        if ($sku !== '') {
            QueryValidator::requireUnique($pdo, 'products', 'sku', $sku, 'SKU', $id);
        }

        $image = $product['image'];
        $newImage = UploadService::uploadImage($_FILES['image'], UPLOAD_PRODUCT_DIR);
        if ($newImage) {
            $image = $newImage;
        }

        $update = $pdo->prepare('
            UPDATE products
            SET brand_id=?, category_id=?, name=?, description=?, price=?, stock=?, expired_date=?, sku=?, image=?, is_active=?
            WHERE id=?
        ');
        $update->execute([
            $brandId,
            $categoryId,
            $name,
            $description,
            $price,
            $stock,
            $expireDate,
            $sku ?: null,
            $image,
            $isActive,
            $id,
        ]);

        admin_log('Mengupdate produk', ['id' => $id, 'name' => $name]);
        flash('success', 'Produk berhasil diperbarui.');
        redirect('/admin/products');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
        redirect('/admin/products/edit?id=' . $id);
    }
}

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Edit Produk</h1>
<form method="post" enctype="multipart/form-data" class="card form-grid">
    <?= csrf_input() ?>
    <label>Brand
        <select name="brand_id" required>
            <?php foreach ($brands as $b): ?>
                <option value="<?= (int) $b['id'] ?>" <?= (int) $product['brand_id'] === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Kategori
        <select name="category_id" required>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Nama Produk<input type="text" name="name" minlength="3" maxlength="150" value="<?= e($product['name']) ?>" required></label>
    <label>SKU<input type="text" name="sku" maxlength="100" value="<?= e($product['sku'] ?? '') ?>"></label>
    <label>Harga
        <input type="number" name="price" min="1" step="100" value="<?= (float) $product['price'] ?>" required>
    </label>

    <label>Stok
        <input type="number" name="stock" min="0" value="<?= (int) $product['stock'] ?>" required>
    </label>

    <label>Tanggal Kadaluarsa
        <input type="date" name="expired_date" value="<?= e($product['expired_date'] ?? '') ?>">
    </label>

    <label>Deskripsi
        <textarea name="description" minlength="5" required><?= e($product['description']) ?></textarea>
    </label>
    <label>Gambar Baru<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
    <label><input type="checkbox" name="is_active" <?= $product['is_active'] ? 'checked' : '' ?>> Aktif</label>
    <button class="btn">Update</button>
</form>
<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
