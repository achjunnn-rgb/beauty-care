<?php
$title = 'Stock Movement';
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
        $type = Validator::enum($_POST['movement_type'] ?? '', ['in', 'out', 'adjustment'], 'Tipe Pergerakan Stok');
        $qty = $type === 'adjustment'
            ? Validator::nonNegativeInt($_POST['qty'] ?? 0, 'Qty')
            : Validator::positiveInt($_POST['qty'] ?? 0, 'Qty');
        $note = Validator::optionalString($_POST['note'] ?? '', 'Catatan', 255);

        if ($type === 'out' && $qty > (int) $product['stock']) {
            throw new ValidationException('Jumlah pengurangan stok melebihi stok saat ini (' . (int) $product['stock'] . ').');
        }

        $pdo->beginTransaction();

        if ($type === 'in') {
            $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')->execute([$qty, $productId]);
        } elseif ($type === 'out') {
            $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?')->execute([$qty, $productId, $qty]);
        } else {
            $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([$qty, $productId]);
        }

        $pdo->prepare('INSERT INTO stock_movements(product_id,movement_type,qty,note,created_by) VALUES(?,?,?,?,?)')
            ->execute([$productId, $type, $qty, $note, current_user_id()]);

        $pdo->commit();

        admin_log('Pergerakan stok produk', [
            'product_id' => $productId,
            'product_name' => $product['name'],
            'movement_type' => $type,
            'qty' => $qty,
            'note' => $note,
        ]);

        flash('success', 'Pergerakan stok disimpan.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Gagal menyimpan pergerakan stok.');
    }

    redirect('/admin/products/stock?id=' . $productId);
}

$movementsStmt = $pdo->prepare('SELECT * FROM stock_movements WHERE product_id = ? ORDER BY id DESC');
$movementsStmt->execute([$productId]);
$movements = $movementsStmt->fetchAll();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Stock Movement - <?= e($product['name']) ?> (Stok Saat Ini: <?= (int) $product['stock'] ?>)</h1>

<div class="grid two-cols">
    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <label>Tipe
            <select name="movement_type" required>
                <option value="in">Stock In</option>
                <option value="out">Stock Out</option>
                <option value="adjustment">Adjustment</option>
            </select>
        </label>

        <label>Qty
            <input type="number" name="qty" min="0" required>
        </label>

        <label>Catatan
            <textarea name="note" maxlength="255"></textarea>
        </label>

        <button class="btn">Simpan</button>
    </form>

    <div class="card">
        <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tipe</th>
                    <th>Qty</th>
                    <th>Catatan</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $movement): ?>
                    <tr>
                        <td><?= e($movement['movement_type']) ?></td>
                        <td><?= (int) $movement['qty'] ?></td>
                        <td><?= e($movement['note']) ?></td>
                        <td><?= e($movement['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>
