<?php
$currentPage = basename($_SERVER['PHP_SELF']);
function isActive($pages, $current) {
    return in_array($current, (array)$pages) ? 'active' : '';
}
?>
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <i class="fas fa-shopping-bag"></i>
        <span><?= SITE_NAME ?> Admin</span>
    </div>

    <div class="sidebar-admin-info">
        <div class="admin-avatar"><i class="fas fa-user-shield"></i></div>
        <div>
            <div class="admin-name"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></div>
            <div class="admin-role"><?= ucfirst($_SESSION['admin_role'] ?? 'admin') ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-title">Main</div>
        <a href="<?= SITE_URL ?>/admin/dashboard.php" class="sidebar-link <?= isActive('dashboard.php', $currentPage) ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>

        <div class="nav-section-title">Catalog</div>
        <a href="<?= SITE_URL ?>/admin/products.php" class="sidebar-link <?= isActive(['products.php','add_product.php','edit_product.php'], $currentPage) ?>">
            <i class="fas fa-box-open"></i> Products
        </a>
        <a href="<?= SITE_URL ?>/admin/categories.php" class="sidebar-link <?= isActive(['categories.php'], $currentPage) ?>">
            <i class="fas fa-tags"></i> Categories
        </a>

        <div class="nav-section-title">Sales</div>
        <a href="<?= SITE_URL ?>/admin/orders.php" class="sidebar-link <?= isActive(['orders.php','view_order.php'], $currentPage) ?>">
            <i class="fas fa-shopping-cart"></i> Orders
        </a>

        <div class="nav-section-title">People</div>
        <a href="<?= SITE_URL ?>/admin/users.php" class="sidebar-link <?= isActive(['users.php','view_user.php'], $currentPage) ?>">
            <i class="fas fa-users"></i> Users
        </a>

        <div class="nav-section-title mt-auto">Account</div>
        <a href="<?= SITE_URL ?>/logout.php" class="sidebar-link text-danger">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</aside>
