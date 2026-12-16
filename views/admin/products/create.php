<?php
use App\Services\UploadService;

$title = 'Tambah Produk';
require_admin();

$brands = $pdo->query('SELECT * FROM brands ORDER BY name ASC')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    flash_old($_POST);

    try {
        $brandId = Validator::positiveInt($_POST['brand_id'] ?? 0, 'Brand');
        $categoryId = Validator::positiveInt($_POST['category_id'] ?? 0, 'Kategori');
        $name = Validator::requiredString($_POST['name'] ?? '', 'Nama Produk', 3, 150);
        $description = Validator::requiredString($_POST['description'] ?? '', 'Deskripsi Produk', 5, 5000);
        $price = Validator::positiveFloat($_POST['price'] ?? 0, 'Harga Produk');
        $stock = Validator::nonNegativeInt($_POST['stock'] ?? 0, 'Stok Produk');
        $sku = Validator::optionalString($_POST['sku'] ?? '', 'SKU', 100);
        $expireDate = null;
        if (!empty($_POST['expired_date'])) {
            $expireDate = Validator::date($_POST['expired_date'], 'Tanggal Kadaluarsa');
        }

        QueryValidator::requireExists($pdo, 'brands', $brandId, 'Brand');
        QueryValidator::requireExists($pdo, 'categories', $categoryId, 'Kategori');
        if ($sku !== '') {
            QueryValidator::requireUnique($pdo, 'products', 'sku', $sku, 'SKU');
        }

        $slug = slugify($name) . '-' . time();
        $image = UploadService::uploadImage($_FILES['image'], UPLOAD_PRODUCT_DIR);

        $pdo->beginTransaction();

        $stmt = $pdo->prepare('
            INSERT INTO products
            (brand_id, category_id, name, slug, description, price, stock, expired_date, sku, image, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ');
        $stmt->execute([
            $brandId,
            $categoryId,
            $name,
            $slug,
            $description,
            $price,
            $stock,
            $expireDate,
            $sku ?: null,
            $image,
        ]);

        $productId = (int) $pdo->lastInsertId();

        if (!empty($_FILES['gallery'])) {
            $extraImages = UploadService::uploadMultipleImages($_FILES['gallery'], UPLOAD_PRODUCT_DIR);
            foreach ($extraImages as $index => $galleryImage) {
                $pdo->prepare('INSERT INTO product_images(product_id,image,is_primary) VALUES(?,?,?)')
                    ->execute([$productId, $galleryImage, $index === 0 ? 1 : 0]);
            }
        }

        $pdo->commit();
        consume_old();
        admin_log('Menambahkan produk', ['product_id' => $productId, 'name' => $name]);
        flash('success', 'Produk berhasil ditambahkan.');
        redirect('/admin/products');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e->getMessage());
        redirect('/admin/products/create');
    }
}

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Tambah Produk</h1>
<form method="post" enctype="multipart/form-data" class="card form-grid">
    <?= csrf_input() ?>
    <label>Brand
        <select name="brand_id" required>
            <option value="">-- Pilih Brand --</option>
            <?php foreach ($brands as $b): ?>
                <option value="<?= (int) $b['id'] ?>" <?= (int) old('brand_id', 0) === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Kategori
        <select name="category_id" required>
            <option value="">-- Pilih Kategori --</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) old('category_id', 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Nama Produk<input type="text" name="name" minlength="3" maxlength="150" value="<?= e(old('name')) ?>" required></label>
    <label>SKU<input type="text" name="sku" maxlength="100" value="<?= e(old('sku')) ?>"></label>
    <label>Harga<input type="number" name="price" min="1" step="100" value="<?= e(old('price')) ?>" required></label>
    <label>Stok<input type="number" name="stock" min="0" value="<?= e(old('stock', '0')) ?>" required></label>
    <label>Tanggal Kadaluarsa<input type="date" name="expired_date" value="<?= e(old('expired_date')) ?>"></label>
    <label>Deskripsi<textarea name="description" minlength="5" required><?= e(old('description')) ?></textarea></label>
    <label>Gambar Utama<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
    <label>Gallery Produk<input type="file" name="gallery[]" multiple accept=".jpg,.jpeg,.png,.webp"></label>
    <button class="btn">Simpan</button>
</form>
<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
