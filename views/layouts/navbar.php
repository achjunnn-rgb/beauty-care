<header class="site-header">
    <div class="nav-container topbar clean-navbar">
        <a class="brand" href="<?= BASE_URL ?>/">Beauty Care</a>

        <nav class="nav-center">
            <a href="<?= BASE_URL ?>/" class="<?= nav_active('/') ?>">Home</a>
            <a href="<?= BASE_URL ?>/products" class="<?= nav_active('/products', '/catalog', '/product') ?>">Products</a>
            <a href="<?= BASE_URL ?>/blog" class="<?= nav_active('/blog') ?>">Blog</a>
            <a href="<?= BASE_URL ?>/contact" class="<?= nav_active('/contact') ?>">Help</a>
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard" class="<?= nav_active('/admin') ?>">Admin Panel</a>
            <?php endif; ?>
        </nav>

        <div class="nav-icons">
            <?php if (is_logged_in()): ?>
                <?php if (!is_admin()): ?>
                    <a href="<?= BASE_URL ?>/cart" title="Keranjang" class="nav-icon-btn <?= nav_active('/cart', '/checkout') ?>">
                        <i class="fa-solid fa-bag-shopping"></i>
                        <span>(<?= cart_count() ?>)</span>
                    </a>
                <?php endif; ?>
                <a
                    href="<?= BASE_URL ?><?= is_admin() ? '/admin/dashboard' : '/user/dashboard' ?>"
                    title="Akun"
                    class="nav-icon-btn <?= nav_active('/user') ?>"
                >
                    <i class="fa-regular fa-user"></i>
                    <span><?= e(mb_strimwidth(current_user()['name'] ?? 'Akun', 0, 14, '...')) ?></span>
                </a>
                <a href="<?= BASE_URL ?>/logout" title="Logout" class="nav-logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/cart" title="Keranjang" class="nav-icon-btn <?= nav_active('/cart') ?>">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span>(<?= cart_count() ?>)</span>
                </a>
                <a href="<?= BASE_URL ?>/login" title="Login" class="nav-icon-btn <?= nav_active('/login') ?>">
                    <i class="fa-regular fa-user"></i>
                    <span>Login</span>
                </a>
                <a href="<?= BASE_URL ?>/register" title="Register" class="nav-btn-register <?= nav_active('/register') ?>">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Daftar</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
