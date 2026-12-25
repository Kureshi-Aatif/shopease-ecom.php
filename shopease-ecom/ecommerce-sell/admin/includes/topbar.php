<?php $flash = getFlash(); ?>
<header class="admin-topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" onclick="document.getElementById('adminSidebar').classList.toggle('collapsed')">
            <i class="fas fa-bars"></i>
        </button>
        <span class="topbar-title"><?= $pageTitle ?? 'Dashboard' ?></span>
    </div>
    <div class="topbar-right">
        <a href="<?= SITE_URL ?>/user/dashboard.php" class="btn-outline btn-sm" style="padding:4px 10px;font-size:.8rem;border-radius:6px;" title="View Main Site">
            <i class="fas fa-home"></i> Store Front
        </a>
        <span class="topbar-admin">
            <i class="fas fa-user-shield"></i>
            <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?>
        </span>
        <a href="<?= SITE_URL ?>/logout.php" class="topbar-logout" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</header>
<?php if ($flash): ?>
<div class="flash-message alert alert-<?= $flash['type'] ?> admin-flash">
    <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
    <button class="flash-close" onclick="this.parentElement.remove()">×</button>
</div>
<?php endif; ?>
