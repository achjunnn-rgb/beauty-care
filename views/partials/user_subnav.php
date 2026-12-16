<nav class="user-subnav" aria-label="Navigasi Akun">
    <a href="<?= BASE_URL ?>/user/dashboard" class="<?= nav_active('/user/dashboard') ?>">
        <i class="fa-regular fa-id-card"></i> Profil Akun
    </a>
    <a href="<?= BASE_URL ?>/user/addresses" class="<?= nav_active('/user/addresses', '/user/address-edit') ?>">
        <i class="fa-solid fa-location-dot"></i> Alamat Saya
    </a>
    <a href="<?= BASE_URL ?>/user/orders" class="<?= nav_active('/user/orders', '/user/order-detail', '/user/invoice') ?>">
        <i class="fa-solid fa-bag-shopping"></i> Pesanan Saya
    </a>
</nav>
