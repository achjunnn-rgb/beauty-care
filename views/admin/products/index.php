<?php
$title = 'Manage Products';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $action = Validator::enum($_POST['action'] ?? '', ['delete'], 'Aksi Produk');
        $id = Validator::positiveInt($_POST['id'] ?? 0, 'ID Produk');

        $product = QueryValidator::requireExists($pdo, 'products', $id, 'Produk');

        // Check active orders referencing this product
        $checkStmt = $pdo->prepare("
            SELECT COUNT(oi.id)
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE oi.product_id = ?
              AND o.order_status NOT IN ('completed', 'cancelled')
        ");
        $checkStmt->execute([$id]);
        if ((int) $checkStmt->fetchColumn() > 0) {
            throw new ValidationException('Gagal dihapus: Produk tersebut sedang ada dalam transaksi aktif yang belum selesai.');
        }

        // Check if referenced by historical order_items
        QueryValidator::requireNoDependents(
            $pdo,
            'order_items',
            'product_id',
            $id,
            'Produk tidak dapat dihapus permanen karena memiliki riwayat transaksi. Nonaktifkan produk melalui menu Edit.'
        );

        $galleryStmt = $pdo->prepare('SELECT image FROM product_images WHERE product_id = ?');
        $galleryStmt->execute([$id]);
        $galleryImages = $galleryStmt->fetchAll();

        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        $pdo->commit();

        if (!empty($product['image']) && !str_starts_with($product['image'], 'http')) {
            delete_file_if_exists(UPLOAD_PRODUCT_DIR . $product['image']);
        }
        foreach ($galleryImages as $img) {
            if (!empty($img['image']) && !str_starts_with($img['image'], 'http')) {
                delete_file_if_exists(UPLOAD_PRODUCT_DIR . $img['image']);
            }
        }

        admin_log('Delete product', ['product_id' => $id]);
        flash('success', 'Produk berhasil dihapus permanen.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Terjadi kesalahan saat menghapus produk.');
    }

    redirect('/admin/products');
}

try {
    $q = Validator::optionalString($_GET['q'] ?? '', 'Pencarian', 100);
    $pg = QueryValidator::boundedPagination($_GET['page'] ?? 1, 10, 50);
} catch (ValidationException $e) {
    $q = '';
    $pg = QueryValidator::boundedPagination(1, 10, 50);
    flash('error', $e->getMessage());
}

$page = $pg['page'];
$limit = $pg['limit'];
$offset = $pg['offset'];

$countStmt = $pdo->prepare('SELECT COUNT(*) total FROM products WHERE name LIKE ?');
$countStmt->execute(["%$q%"]);
$total = (int) $countStmt->fetch()['total'];
$totalPages = max(1, (int) ceil($total / $limit));

$stmt = $pdo->prepare("
    SELECT p.*, b.name AS brand_name, c.name AS category_name
    FROM products p
    LEFT JOIN brands b ON b.id = p.brand_id
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.name LIKE ?
    ORDER BY p.id DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, "%$q%");
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Products</h1>
<div class="toolbar">
    <form method="get">
        <input type="text" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Cari produk...">
        <button class="btn">Cari</button>
    </form>
    <a class="btn" href="<?= BASE_URL ?>/admin/products/create">Tambah Produk</a>
</div>

<div class="table-responsive">
<table class="table admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nama</th>
            <th>Brand</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Kadaluarsa</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?= (int) $product['id'] ?></td>
                <td><?= e($product['name']) ?></td>
                <td><?= e($product['brand_name'] ?? '-') ?></td>
                <td><?= e($product['category_name'] ?? 'Tanpa Kategori') ?></td>
                <td><?= rupiah($product['price']) ?></td>
                <td><?= (int) $product['stock'] ?></td>
                <td>
                    <?php if (!empty($product['expired_date'])): ?>
                        <?php if (strtotime($product['expired_date']) < strtotime(date('Y-m-d'))): ?>
                            <span class="badge badge-red">
                                Expired: <?= e(date('d-m-Y', strtotime($product['expired_date']))) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-green">
                                <?= e(date('d-m-Y', strtotime($product['expired_date']))) ?>
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td><?= $product['is_active'] ? '<span class="badge badge-green">Aktif</span>' : '<span class="badge badge-red">Nonaktif</span>' ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/admin/products/edit?id=<?= (int) $product['id'] ?>">Edit</a> |
                    <a href="<?= BASE_URL ?>/admin/products/stock?id=<?= (int) $product['id'] ?>">Stok</a> |
                    <a href="<?= BASE_URL ?>/admin/products/gallery?id=<?= (int) $product['id'] ?>">Gallery</a>

                    <form method="post" class="inline-form" style="display:inline-flex" onsubmit="return confirm('Yakin ingin menghapus produk ini secara permanen?');">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a class="page-link <?= $i === $page ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/products?q=<?= urlencode($q) ?>&page=<?= $i ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>

<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
