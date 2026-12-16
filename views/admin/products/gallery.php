<?php
use App\Services\UploadService;

$title = 'Kelola Gallery Produk';
require_admin();

try {
    $productId = Validator::positiveInt($_GET['id'] ?? 0, 'ID Produk');
    $product = QueryValidator::requireExists($pdo, 'products', $productId, 'Produk');
} catch (Throwable $e) {
    flash('error', 'Produk tidak ditemukan.');
    redirect('/admin/products');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $action = Validator::enum($_POST['action'] ?? '', ['upload', 'delete-image', 'make-primary'], 'Aksi Gallery');

        if ($action === 'upload') {
            $images = UploadService::uploadMultipleImages($_FILES['gallery'] ?? [], UPLOAD_PRODUCT_DIR);
            if (empty($images)) {
                throw new ValidationException('Pilih minimal 1 gambar valid untuk diupload.');
            }
            foreach ($images as $img) {
                $pdo->prepare('INSERT INTO product_images(product_id,image,is_primary) VALUES(?,?,?)')
                    ->execute([$productId, $img, 0]);
            }
            admin_log('Upload gallery product', ['product_id' => $productId, 'count' => count($images)]);
            flash('success', 'Gallery berhasil ditambahkan.');
        } elseif ($action === 'delete-image') {
            $imageId = Validator::positiveInt($_POST['image_id'] ?? 0, 'ID Gambar');
            $imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE id = ? AND product_id = ? LIMIT 1');
            $imgStmt->execute([$imageId, $productId]);
            $img = $imgStmt->fetch();

            if (!$img) {
                throw new ValidationException('Gambar tidak ditemukan pada produk ini.');
            }

            if (!empty($img['image']) && !str_starts_with($img['image'], 'http')) {
                delete_file_if_exists(UPLOAD_PRODUCT_DIR . $img['image']);
            }
            $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$imageId, $productId]);
            admin_log('Delete gallery image', ['product_id' => $productId, 'image_id' => $imageId]);
            flash('success', 'Gambar gallery dihapus.');
        } elseif ($action === 'make-primary') {
            $imageId = Validator::positiveInt($_POST['image_id'] ?? 0, 'ID Gambar');
            $imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE id = ? AND product_id = ? LIMIT 1');
            $imgStmt->execute([$imageId, $productId]);
            if (!$imgStmt->fetch()) {
                throw new ValidationException('Gambar tidak ditemukan pada produk ini.');
            }

            $pdo->beginTransaction();
            $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')->execute([$productId]);
            $pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE id = ? AND product_id = ?')->execute([$imageId, $productId]);
            $pdo->commit();

            admin_log('Set primary gallery image', ['product_id' => $productId, 'image_id' => $imageId]);
            flash('success', 'Primary image diperbarui.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e->getMessage());
    }

    redirect('/admin/products/gallery?id=' . $productId);
}

$galleryStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC');
$galleryStmt->execute([$productId]);
$gallery = $galleryStmt->fetchAll();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Gallery Produk - <?= e($product['name']) ?></h1>

<div class="card">
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="upload">
        <label>Upload Gallery
            <input type="file" name="gallery[]" multiple accept=".jpg,.jpeg,.png,.webp" required>
        </label>
        <button class="btn">Upload Gallery</button>
    </form>
</div>

<div class="grid products-grid">
    <?php foreach ($gallery as $img): ?>
        <div class="card">
            <img class="product-thumb" src="<?= e(product_image_url($img['image'])) ?>" alt="gallery">
            <p><?= $img['is_primary'] ? '<strong>Primary</strong>' : 'Gallery' ?></p>
            <div class="inline-form">
                <form method="post">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="make-primary">
                    <input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
                    <button class="btn btn-sm">Jadikan Primary</button>
                </form>

                <form method="post">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="delete-image">
                    <input type="hidden" name="image_id" value="<?= (int) $img['id'] ?>">
                    <button class="btn btn-danger btn-sm" data-confirm="Hapus gambar ini?">Hapus</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
