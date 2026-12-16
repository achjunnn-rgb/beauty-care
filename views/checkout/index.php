<?php
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Shipping;

$title = 'Checkout';
require_login();

$userId = current_user_id();
$cartModel = new Cart($pdo);
$cartItemModel = new CartItem($pdo);
$addressModel = new Address($pdo);
$shippingModel = new Shipping($pdo);

$cart = $cartModel->findByUser($userId);
if (!$cart) {
    flash('error', 'Keranjang kamu masih kosong.');
    redirect('/cart');
}

$items = $cartItemModel->byCart((int) $cart['id']);
if (!$items) {
    flash('error', 'Keranjang kamu masih kosong.');
    redirect('/cart');
}

$addresses = $addressModel->byUser($userId);
if (!$addresses) {
    flash('error', 'Isi dan verifikasi alamat terlebih dahulu sebelum checkout.');
    redirect('/user/addresses');
}

$verifiedAddresses = array_values(array_filter(
    $addresses,
    fn ($a) => (int) ($a['is_verified'] ?? 0) === 1 && ($a['verification_status'] ?? '') === 'verified'
));

$shippingRatesRaw = $shippingModel->allActive();
$shippingRatesJson = json_encode($shippingRatesRaw, JSON_UNESCAPED_UNICODE);

$bankRows = $pdo->query("
    SELECT setting_key, setting_value
    FROM settings
    WHERE setting_key IN ('bank_name','bank_account_name','bank_account_number')
")->fetchAll();
$bankInfo = [];
foreach ($bankRows as $row) {
    $bankInfo[$row['setting_key']] = $row['setting_value'];
}

$subtotal = cart_subtotal();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $addressId = Validator::positiveInt($_POST['address_id'] ?? 0, 'Alamat');
        $paymentMethod = Validator::enum($_POST['payment_method'] ?? '', ['bank_transfer', 'ewallet', 'qris', 'cod'], 'Metode Pembayaran');
        $notes = Validator::optionalString($_POST['notes'] ?? '', 'Catatan', 500);
        $shippingRateId = !empty($_POST['shipping_rate_id']) ? Validator::positiveInt($_POST['shipping_rate_id'], 'Layanan Pengiriman') : 0;

        $address = QueryValidator::verifiedAddressForUser($pdo, $addressId, $userId);
        $cityId = (int) $address['city_id'];

        $cityRates = $shippingModel->byCity($cityId);
        $shippingCost = 0.0;
        $shippingService = 'Menunggu konfirmasi admin';

        if (!empty($cityRates)) {
            $chosenRate = null;
            if ($shippingRateId > 0) {
                foreach ($cityRates as $r) {
                    if ((int) $r['id'] === $shippingRateId) {
                        $chosenRate = $r;
                        break;
                    }
                }
                if (!$chosenRate) {
                    throw new ValidationException('Layanan pengiriman tidak sesuai dengan kota tujuan.');
                }
            } else {
                $chosenRate = $cityRates[0];
            }

            $shippingCost = (float) $chosenRate['cost'];
            $shippingService = $chosenRate['label'] . ' (' . $chosenRate['estimated_days'] . ')';
        }

        $recalculatedSubtotal = 0.0;
        foreach ($items as $cartItem) {
            $stockStmt = $pdo->prepare('SELECT id, name, price, stock, is_active, expired_date FROM products WHERE id = ? LIMIT 1');
            $stockStmt->execute([(int) $cartItem['product_id']]);
            $dbProduct = $stockStmt->fetch();

            $isExpired = !empty($dbProduct['expired_date']) && $dbProduct['expired_date'] < date('Y-m-d');
            if (
                !$dbProduct ||
                (int) $dbProduct['is_active'] !== 1 ||
                $isExpired ||
                (int) $dbProduct['stock'] < (int) $cartItem['qty']
            ) {
                throw new ValidationException('Checkout dibatalkan karena stok/status produk "' . ($cartItem['name'] ?? '') . '" tidak mencukupi atau sudah tidak tersedia.');
            }
            $recalculatedSubtotal += (float) $cartItem['price_at_added'] * (int) $cartItem['qty'];
        }

        $orderCode = 'INV-' . date('YmdHis') . '-' . random_int(100, 999);
        $total = $recalculatedSubtotal + $shippingCost;

        $pdo->beginTransaction();

        $orderStmt = $pdo->prepare('
            INSERT INTO orders(
                order_code, user_id, address_id,
                recipient_name_snapshot, phone_snapshot, address_line_snapshot,
                district_snapshot, city_snapshot, province_snapshot, postal_code_snapshot,
                subtotal, shipping_cost, courier, shipping_service, total,
                payment_method, payment_status, order_status, notes
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ');

        $orderStmt->execute([
            $orderCode,
            $userId,
            $addressId,
            $address['recipient_name'],
            $address['phone'],
            $address['address_line'],
            $address['district_name'],
            $address['city'],
            $address['province'],
            $address['postal_code'],
            $recalculatedSubtotal,
            $shippingCost,
            null,
            $shippingService,
            $total,
            $paymentMethod,
            'pending',
            'new',
            $notes,
        ]);

        $orderId = (int) $pdo->lastInsertId();

        $itemStmt = $pdo->prepare('
            INSERT INTO order_items(order_id, product_id, product_name, product_price, qty, line_total)
            VALUES(?,?,?,?,?,?)
        ');
        $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
        $movementStmt = $pdo->prepare("
            INSERT INTO stock_movements(product_id, movement_type, qty, note, created_by)
            VALUES(?, 'out', ?, ?, ?)
        ");

        foreach ($items as $item) {
            $qty = (int) $item['qty'];
            $lineTotal = (float) $item['price_at_added'] * $qty;

            $itemStmt->execute([
                $orderId,
                (int) $item['product_id'],
                $item['name'],
                (float) $item['price_at_added'],
                $qty,
                $lineTotal,
            ]);

            $stockStmt->execute([$qty, (int) $item['product_id'], $qty]);
            if ($stockStmt->rowCount() === 0) {
                throw new RuntimeException('Stok produk gagal diperbarui.');
            }

            $movementStmt->execute([
                (int) $item['product_id'],
                $qty,
                'Pengurangan stok otomatis untuk order ' . $orderCode,
                $userId,
            ]);
        }

        $cartModel->clear((int) $cart['id']);
        $pdo->commit();

        flash('success', 'Checkout berhasil. Silakan lanjutkan pembayaran sesuai metode yang dipilih.');
        redirect('/user/order-detail?id=' . $orderId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e instanceof ValidationException ? $e->getMessage() : 'Checkout gagal diproses.');
        redirect('/checkout');
    }
}

require BASE_PATH . '/views/layouts/header.php';
?>

<div class="catalog-head">
    <h1>Checkout</h1>
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/cart">← Kembali ke Keranjang</a>
</div>

<?php if (empty($verifiedAddresses)): ?>
    <div class="alert error">
        Anda belum memiliki alamat yang terverifikasi. Silakan verifikasi alamat Anda terlebih dahulu di halaman <a href="<?= BASE_URL ?>/user/addresses" style="text-decoration:underline;font-weight:700;">Kelola Alamat</a>.
    </div>
<?php endif; ?>

<form method="post" class="card form-grid" id="checkoutForm">
    <?= csrf_input() ?>

    <div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
            <label for="address_id" style="font-weight:600;">Pilih Alamat Pengiriman (Terverifikasi)</label>
            <a href="<?= BASE_URL ?>/user/addresses" style="color:var(--primary-dark);font-size:.9rem;font-weight:600;">+ Tambah / Kelola Alamat</a>
        </div>
        <select name="address_id" id="address_id" required>
            <?php foreach ($addresses as $address): ?>
                <?php $isVer = ((int) ($address['is_verified'] ?? 0) === 1 && ($address['verification_status'] ?? '') === 'verified'); ?>
                <option
                    value="<?= (int) $address['id'] ?>"
                    data-city-id="<?= (int) $address['city_id'] ?>"
                    data-verified="<?= $isVer ? '1' : '0' ?>"
                    <?= !$isVer ? 'disabled' : '' ?>
                >
                    [<?= e($address['label']) ?>] <?= e($address['recipient_name']) ?> — Kec. <?= e($address['district_name']) ?>, <?= e($address['city']) ?> (<?= e($address['postal_code']) ?>)
                    <?= $isVer ? '✓ Terverifikasi' : '✕ Belum Terverifikasi' ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-row-2">
        <label>Layanan Pengiriman
            <select name="shipping_rate_id" id="shipping_rate_id">
                <option value="">Otomatis</option>
            </select>
        </label>

        <label>Ongkos Kirim
            <input type="text" id="shipping_cost_display" readonly placeholder="Otomatis dari kota terverifikasi">
        </label>
    </div>

    <small id="ongkir_note" style="color:#64748b;margin-top:-6px;display:block;">
        Ongkir dihitung otomatis berdasarkan kota terverifikasi.
    </small>

    <label>Metode Pembayaran
        <select name="payment_method" id="payment_method_select" required>
            <option value="bank_transfer">Transfer Bank</option>
            <option value="ewallet">E-Wallet (DANA / OVO / GoPay / ShopeePay)</option>
            <option value="qris">QRIS</option>
            <option value="cod">COD (Bayar di Tempat)</option>
        </select>
    </label>

    <div id="payment_preview_box" class="payment-hint-box"></div>

    <label>Catatan Pesanan (Opsional)
        <textarea name="notes" maxlength="500" placeholder="Catatan tambahan untuk penjual atau kurir..."></textarea>
    </label>

    <div class="card" style="background:#fafafa;">
        <h3>Ringkasan Belanja</h3>

        <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Qty</th>
                    <th>Harga</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= (int) $item['qty'] ?></td>
                        <td><?= rupiah($item['price_at_added']) ?></td>
                        <td><?= rupiah($item['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <div class="checkout-total">
            <p>Subtotal: <strong><?= rupiah($subtotal) ?></strong></p>
            <p>Ongkir: <strong id="ongkirText">—</strong></p>
            <hr>
            <h3>Total Bayar: <strong id="grandTotalText"><?= rupiah($subtotal) ?></strong></h3>
        </div>

        <input type="hidden" id="subtotal" value="<?= (float) $subtotal ?>">
    </div>

    <button class="btn" type="submit" <?= empty($verifiedAddresses) ? 'disabled' : '' ?>>Buat Pesanan</button>
</form>

<script>
const addressSelect = document.getElementById('address_id');
const rateSelect = document.getElementById('shipping_rate_id');
const shippingDisplay = document.getElementById('shipping_cost_display');
const ongkirText = document.getElementById('ongkirText');
const grandTotalText = document.getElementById('grandTotalText');
const subtotal = parseFloat(document.getElementById('subtotal').value || 0);
const ongkirNote = document.getElementById('ongkir_note');
const paySelect = document.getElementById('payment_method_select');
const payHintBox = document.getElementById('payment_preview_box');

const shippingRates = <?= $shippingRatesJson ?>;
const bankInfo = <?= json_encode([
    'bank_name' => $bankInfo['bank_name'] ?? 'BCA',
    'bank_account_number' => $bankInfo['bank_account_number'] ?? '1234567890',
    'bank_account_name' => $bankInfo['bank_account_name'] ?? 'PT Glowe Skincare',
], JSON_UNESCAPED_UNICODE) ?>;

function formatRupiah(number) {
    return 'Rp' + Number(number).toLocaleString('id-ID');
}

function updatePaymentPreview() {
    const m = paySelect.value;
    if (m === 'bank_transfer') {
        payHintBox.innerHTML = '<strong>Petunjuk Transfer Bank:</strong> Transfer ke <strong>' + bankInfo.bank_name + ' ' + bankInfo.bank_account_number + '</strong> a.n <strong>' + bankInfo.bank_account_name + '</strong>, lalu upload bukti transfer pada halaman Detail Pesanan.';
    } else if (m === 'ewallet') {
        payHintBox.innerHTML = '<strong>Petunjuk E-Wallet:</strong> Transfer ke DANA / OVO / GoPay / ShopeePay <strong>081234567890</strong> a.n <strong>Glowé Skincare</strong>, lalu upload bukti pembayaran.';
    } else if (m === 'qris') {
        payHintBox.innerHTML = '<strong>Petunjuk QRIS:</strong> Kode QRIS akan muncul di halaman Detail Pesanan setelah pesanan dibuat.';
    } else {
        payHintBox.innerHTML = '<strong>Petunjuk COD:</strong> Siapkan uang tunai sesuai total tagihan saat kurir mengantarkan paket Anda.';
    }
}

function updateServiceOptions() {
    const selectedOption = addressSelect.options[addressSelect.selectedIndex];
    const cityId = parseInt(selectedOption ? selectedOption.dataset.cityId || 0 : 0, 10);
    const cityRates = shippingRates.filter(r => parseInt(r.city_id, 10) === cityId);

    rateSelect.innerHTML = '';

    if (cityRates.length > 0) {
        cityRates.forEach(r => {
            const opt = document.createElement('option');
            opt.value = r.id;
            opt.dataset.cost = r.cost;
            opt.textContent = r.label + ' (' + r.estimated_days + ') — ' + formatRupiah(r.cost);
            rateSelect.appendChild(opt);
        });
        rateSelect.disabled = false;
    } else {
        const opt = document.createElement('option');
        opt.value = '';
        opt.dataset.cost = 0;
        opt.textContent = 'Ditentukan Admin';
        rateSelect.appendChild(opt);
        rateSelect.disabled = true;
    }

    updateTotalDisplay(cityRates.length > 0);
}

function updateTotalDisplay(hasRate) {
    const selectedRateOpt = rateSelect.options[rateSelect.selectedIndex];
    const cost = hasRate && selectedRateOpt ? parseFloat(selectedRateOpt.dataset.cost || 0) : 0;

    if (hasRate) {
        shippingDisplay.value = formatRupiah(cost);
        ongkirText.textContent = formatRupiah(cost);
        grandTotalText.textContent = formatRupiah(subtotal + cost);
        ongkirNote.textContent = 'Ongkir dihitung otomatis dari master kota tujuan.';
        ongkirNote.style.color = '#16a34a';
    } else {
        shippingDisplay.value = 'Menunggu konfirmasi admin';
        ongkirText.textContent = 'Ditentukan admin';
        grandTotalText.textContent = formatRupiah(subtotal);
        ongkirNote.textContent = 'Ongkir untuk kota ini belum tersedia otomatis dan akan ditentukan oleh admin setelah pesanan dibuat.';
        ongkirNote.style.color = '#d97706';
    }
}

updatePaymentPreview();
updateServiceOptions();
paySelect.addEventListener('change', updatePaymentPreview);
addressSelect.addEventListener('change', updateServiceOptions);
rateSelect.addEventListener('change', function() {
    updateTotalDisplay(!rateSelect.disabled);
});
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
