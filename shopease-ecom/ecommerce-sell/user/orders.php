<?php
require_once '../includes/auth_user.php';
$pageTitle = 'My Orders — ' . SITE_NAME;

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$offset  = ($page - 1) * $perPage;

$countStmt = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$countStmt->bind_param("i", $user_id);
$countStmt->execute();
$totalRows  = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $perPage);
$countStmt->close();

$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bind_param("iii", $user_id, $perPage, $offset);
$stmt->execute();
$orders = $stmt->get_result();
$stmt->close();
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="container" style="padding:24px 0 40px">
    <div class="breadcrumb">
        <a href="dashboard.php">Home</a> <span>/</span>
        <span style="color:var(--dark)">My Orders</span>
    </div>
    <h1 class="section-title">My Orders</h1>

    <?php if ($orders->num_rows > 0): ?>
    <div style="margin-top:24px">
        <?php while ($order = $orders->fetch_assoc()): ?>
        <div class="order-card">
            <div class="order-header">
                <div>
                    <span class="order-number">#<?= htmlspecialchars($order['order_number']) ?></span>
                    <span style="color:var(--gray-400);font-size:.85rem;margin-left:12px">
                        <i class="fas fa-clock"></i> <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
                    </span>
                </div>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                    <span class="badge badge-<?= $order['order_status'] ?>"><?= ucfirst($order['order_status']) ?></span>
                    <span class="badge badge-<?= $order['payment_status'] ?>"><?= ucfirst($order['payment_status']) ?></span>
                    <strong style="font-size:1rem"><?= formatPrice($order['total']) ?></strong>
                </div>
            </div>
            <div class="order-body">
                <?php
                $iStmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $iStmt->bind_param("i", $order['id']);
                $iStmt->execute();
                $oItems = $iStmt->get_result();
                $iStmt->close();
                ?>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                    <?php while ($oi = $oItems->fetch_assoc()): ?>
                        <span style="background:var(--gray-100);padding:4px 12px;border-radius:20px;font-size:.85rem;color:var(--gray-600)">
                            <?= htmlspecialchars($oi['product_name']) ?> × <?= $oi['quantity'] ?>
                        </span>
                    <?php endwhile; ?>
                </div>
                <div style="margin-top:12px;display:flex;gap:16px;font-size:.85rem;color:var(--gray-600);flex-wrap:wrap">
                    <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($order['city'] . ', ' . $order['state']) ?></span>
                    <span><i class="fas fa-credit-card"></i> <?= ucfirst($order['payment_method']) ?></span>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
        <div class="empty-state" style="margin-top:40px">
            <i class="fas fa-box"></i>
            <h3>No orders yet</h3>
            <p>Looks like you haven't placed any orders yet.</p>
            <a href="products.php" class="btn-primary"><i class="fas fa-store"></i> Start Shopping</a>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
