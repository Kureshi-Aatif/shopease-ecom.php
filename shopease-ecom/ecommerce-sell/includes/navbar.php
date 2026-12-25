<?php
$flash = getFlash();
?>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="<?= SITE_URL ?>/user/dashboard.php" class="nav-brand">
            <i class="fas fa-shopping-bag"></i> <?= SITE_NAME ?>
        </a>

        <div class="nav-search">
            <form action="<?= SITE_URL ?>/user/products.php" method="GET">
                <input type="text" name="q" placeholder="Search products..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <ul class="nav-links">
            <li><a href="<?= SITE_URL ?>/user/dashboard.php"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="<?= SITE_URL ?>/user/products.php"><i class="fas fa-store"></i> Shop</a></li>
            <li>
                <a href="<?= SITE_URL ?>/user/cart.php" class="cart-link">
                    <i class="fas fa-shopping-cart"></i> Cart
                    <?php if (($cartCount ?? 0) > 0): ?>
                        <span class="cart-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="<?= SITE_URL ?>/user/orders.php"><i class="fas fa-box"></i> Orders</a>
            </li>
            <li>
                <a href="<?= SITE_URL ?>/user/support.php"><i class="fas fa-headset"></i> Support</a>
            </li>
            <li class="nav-dropdown">
                <a href="#" class="nav-user-btn">
                    <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['user_name'] ?? 'Account') ?>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="dropdown-menu">
                    <li><a href="<?= SITE_URL ?>/user/profile.php"><i class="fas fa-user"></i> My Profile</a></li>
                    <li><a href="<?= SITE_URL ?>/user/orders.php"><i class="fas fa-box"></i> My Orders</a></li>
                    <li><a href="<?= SITE_URL ?>/user/support.php"><i class="fas fa-headset"></i> Customer Support</a></li>
                    <li class="divider"></li>
                    <li><a href="<?= SITE_URL ?>/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </li>
        </ul>

        <button class="nav-hamburger" onclick="toggleMobileNav()">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<?php if ($flash): ?>
<div class="flash-message alert alert-<?= $flash['type'] ?> container">
    <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
    <button class="flash-close" onclick="this.parentElement.remove()">×</button>
</div>
<?php endif; ?>

<script>
function toggleMobileNav() {
    document.querySelector('.nav-links').classList.toggle('open');
}
// Dropdown
document.addEventListener('click', function(e) {
    const dd = document.querySelector('.nav-dropdown');
    if (dd && dd.contains(e.target)) {
        dd.classList.toggle('active');
    } else if (dd) {
        dd.classList.remove('active');
    }
});
</script>
