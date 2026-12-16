<?php
$title = 'Catalog';

try {
    $q = Validator::optionalString($_GET['q'] ?? '', 'Pencarian', 100);
    $brand = max(0, (int) ($_GET['brand'] ?? 0));
    $category = max(0, (int) ($_GET['category'] ?? 0));
    $sort = Validator::enum($_GET['sort'] ?? 'newest', ['newest', 'price_asc', 'price_desc', 'name_asc'], 'Urutan');
    $pg = QueryValidator::boundedPagination($_GET['page'] ?? 1, 8, 40);
} catch (ValidationException $e) {
    $q = '';
    $brand = 0;
    $category = 0;
    $sort = 'newest';
    $pg = QueryValidator::boundedPagination(1, 8, 40);
    flash('error', $e->getMessage());
}

$page = $pg['page'];
$limit = $pg['limit'];
$offset = $pg['offset'];

$brands = $pdo->query('SELECT * FROM brands ORDER BY name ASC')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

$where = " WHERE p.is_active = 1 AND (p.expired_date IS NULL OR p.expired_date >= CURDATE()) ";
$params = [];

if ($q !== '') {
    $where .= ' AND (p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ? OR c.name LIKE ?) ';
    $kw = "%$q%";
    array_push($params, $kw, $kw, $kw, $kw);
}
if ($brand > 0) {
    $where .= ' AND p.brand_id = ? ';
    $params[] = $brand;
}
if ($category > 0) {
    $where .= ' AND p.category_id = ? ';
    $params[] = $category;
}

$orderBy = match ($sort) {
    'price_asc' => 'p.price ASC, p.id DESC',
    'price_desc' => 'p.price DESC, p.id DESC',
    'name_asc' => 'p.name ASC, p.id DESC',
    default => 'p.id DESC',
};

$countSql = "
    SELECT COUNT(*) total
    FROM products p
    JOIN brands b ON b.id = p.brand_id
    JOIN categories c ON c.id = p.category_id
    $where
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetch()['total'];
$totalPages = max(1, (int) ceil($total / $limit));

$sql = "
    SELECT p.*, b.name AS brand_name, c.name AS category_name
    FROM products p
    JOIN brands b ON b.id = p.brand_id
    JOIN categories c ON c.id = p.category_id
    $where
    ORDER BY $orderBy
    LIMIT ? OFFSET ?
";
$stmt = $pdo->prepare($sql);
$idx = 1;
foreach ($params as $val) {
    $stmt->bindValue($idx++, $val);
}
$stmt->bindValue($idx++, $limit, PDO::PARAM_INT);
$stmt->bindValue($idx, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$hasActiveFilter = ($q !== '' || $brand > 0 || $category > 0 || $sort !== 'newest');

require BASE_PATH . '/views/layouts/header.php';
?>
<div class="catalog-head">
    <div>
        <h1>Catalog</h1>
        <p style="margin-bottom:0;">Menampilkan <?= count($products) ?> dari <?= $total ?> produk tersedia</p>
    </div>
    <?php if ($hasActiveFilter): ?>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/products">Reset Filter</a>
    <?php endif; ?>
</div>

<form class="card search-bar catalog-search-bar" method="get" action="<?= BASE_URL ?>/catalog">
    <input type="text" name="q" placeholder="Cari produk, brand, atau manfaat..." maxlength="100" value="<?= e($q) ?>">
    <select name="brand">
        <option value="0">Semua Brand</option>
        <?php foreach ($brands as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= $brand === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="category">
        <option value="0">Semua Kategori</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga Termurah</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga Termahal</option>
        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Nama A-Z</option>
    </select>
    <button class="btn" type="submit">Cari</button>
</form>

<?php if (empty($products)): ?>
    <div class="card" style="margin-top:24px;text-align:center;">
        <p style="margin-bottom:14px;">Tidak ada produk yang cocok dengan filter pencarian.</p>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/products">Tampilkan Semua Produk</a>
    </div>
<?php else: ?>
    <div class="grid products-grid">
        <?php foreach ($products as $product): ?>
            <article class="card product-card">
                <img class="product-thumb" src="<?= e(product_image_url($product['image'] ?? null)) ?>" alt="<?= e($product['name']) ?>">
                <h3><?= e($product['name']) ?></h3>
                <p class="product-brand"><?= e($product['brand_name']) ?> • <?= e($product['category_name']) ?></p>
                <?php if ((int) $product['stock'] <= 0): ?>
                    <p style="margin:0 0 8px;"><span class="badge badge-red">Stok Habis</span></p>
                <?php elseif ((int) $product['stock'] <= 5): ?>
                    <p style="margin:0 0 8px;"><span class="badge badge-yellow">Sisa <?= (int) $product['stock'] ?></span></p>
                <?php endif; ?>
                <p class="product-desc"><?= e(mb_strimwidth(strip_tags($product['description']), 0, 80, '...')) ?></p>
                <strong class="product-price"><?= rupiah($product['price']) ?></strong>
                <div class="product-action">
                    <a class="btn btn-outline product-link" href="<?= BASE_URL ?>/product?slug=<?= e($product['slug']) ?>">Detail</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a class="page-link <?= $i === $page ? 'active' : '' ?>" href="<?= BASE_URL ?>/catalog?q=<?= urlencode($q) ?>&brand=<?= $brand ?>&category=<?= $category ?>&sort=<?= urlencode($sort) ?>&page=<?= $i ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
