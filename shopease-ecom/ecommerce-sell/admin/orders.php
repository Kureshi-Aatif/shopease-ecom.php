<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'Orders';

$search     = trim($_GET['q'] ?? '');
$statusF    = trim($_GET['status_filter'] ?? '');
$userId     = (int)($_GET['user_id'] ?? 0);
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = 12;
$offset     = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];
$types  = '';

if ($search) {
    $where[] = "(o.order_number LIKE ? OR o.full_name LIKE ? OR o.email LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
    $types .= 'sss';
}
if ($statusF) {
    $where[] = "o.order_status = ?";
    $params[] = $statusF;
    $types .= 's';
}
if ($userId) {
    $where[] = "o.user_id = ?";
    $params[] = $userId;
    $types .= 'i';
}
$whereStr = implode(' AND ', $where);

$countSql = "SELECT COUNT(*) as total FROM orders o WHERE $whereStr";
if ($params) {
    $stmt = $conn->prepare($countSql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $totalRows = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
} else {
    $totalRows = $conn->query($countSql)->fetch_assoc()['total'];
}
$totalPages = ceil($totalRows / $perPage);

$sql = "SELECT o.*, u.full_name as user_name FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE $whereStr ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset";
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $orders = $stmt->get_result();
    $stmt->close();
} else {
    $orders = $conn->query($sql);
}
?>
<?php include 'includes/header.php'; ?>
<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="admin-main">
        <?php include 'includes/topbar.php'; ?>
        <div class="admin-content">

            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="fas fa-shopping-cart"></i> Orders (<?= $totalRows ?>)</span>
                </div>

                <!-- Filters -->
                <div style="padding:16px 20px;border-bottom:1px solid var(--gray-200);display:flex;gap:10px;flex-wrap:wrap">
                    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                        <input type="text" name="q" placeholder="Order #, customer name, email…"
                               value="<?= htmlspecialchars($search) ?>"
                               style="padding:8px 14px;border:2px solid var(--gray-300);border-radius:8px;font-size:.88rem;min-width:220px">
                        <select name="status_filter" style="padding:8px 14px;border:2px solid var(--gray-300);border-radius:8px;font-size:.88rem;background:#fff">
                            <option value="">All Status</option>
                            <option value="pending"    <?= $statusF==='pending'?'selected':'' ?>>Pending</option>
                            <option value="processing" <?= $statusF==='processing'?'selected':'' ?>>Processing</option>
                            <option value="shipped"    <?= $statusF==='shipped'?'selected':'' ?>>Shipped</option>
                            <option value="delivered"  <?= $statusF==='delivered'?'selected':'' ?>>Delivered</option>
                            <option value="cancelled"  <?= $statusF==='cancelled'?'selected':'' ?>>Cancelled</option>
                        </select>
                        <button type="submit" class="btn-primary btn-sm"><i class="fas fa-search"></i> Filter</button>
                        <?php if ($search || $statusF || $userId): ?>
                            <a href="orders.php" class="btn-outline btn-sm"><i class="fas fa-times"></i> Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Order Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($orders->num_rows > 0): ?>
                            <?php while ($o = $orders->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($o['order_number']) ?></strong></td>
                                <td>
                                    <div style="font-weight:600"><?= htmlspecialchars($o['full_name']) ?></div>
                                    <div style="font-size:.8rem;color:var(--gray-400)"><?= htmlspecialchars($o['email']) ?></div>
                                </td>
                                <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                                <td><strong><?= formatPrice($o['total']) ?></strong></td>
                                <td>
                                    <span class="badge badge-<?= $o['payment_status'] ?>"><?= ucfirst($o['payment_method']) ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span>
                                </td>
                                <td>
                                    <a href="view_order.php?id=<?= $o['id'] ?>" class="btn-info btn-sm"><i class="fas fa-eye"></i> View</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--gray-400)">
                                <i class="fas fa-shopping-cart" style="font-size:2rem;display:block;margin-bottom:8px"></i>No orders found
                            </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET,['page'=>$page-1])) ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    <?php for ($pi = max(1,$page-2); $pi <= min($totalPages,$page+2); $pi++): ?>
                        <a href="?<?= http_build_query(array_merge($_GET,['page'=>$pi])) ?>" class="page-btn <?= $pi===$page?'active':'' ?>"><?= $pi ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET,['page'=>$page+1])) ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>
