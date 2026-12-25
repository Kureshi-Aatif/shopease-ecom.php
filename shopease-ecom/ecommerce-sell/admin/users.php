<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'Manage Users';

// Status change
if (isset($_GET['status']) && isset($_GET['id'])) {
    $uid    = (int)$_GET['id'];
    $status = in_array($_GET['status'], ['active','inactive','banned']) ? $_GET['status'] : 'active';
    $stmt   = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $uid);
    $stmt->execute();
    $stmt->close();
    setFlash('success', 'User status updated to ' . ucfirst($status) . '.');
    redirect(SITE_URL . '/admin/users.php');
}

// Delete
if (isset($_GET['delete'])) {
    $did  = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $did);
    $stmt->execute();
    $stmt->close();
    setFlash('success', 'User deleted.');
    redirect(SITE_URL . '/admin/users.php');
}

$search  = trim($_GET['q'] ?? '');
$statusF = trim($_GET['status_filter'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset  = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];
$types  = '';

if ($search) {
    $where[] = "(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
    $types .= 'sss';
}
if ($statusF) {
    $where[] = "status = ?";
    $params[] = $statusF;
    $types .= 's';
}
$whereStr = implode(' AND ', $where);

$countSql = "SELECT COUNT(*) as total FROM users WHERE $whereStr";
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

$sql = "SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) as order_count FROM users u WHERE $whereStr ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset";
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $users = $stmt->get_result();
    $stmt->close();
} else {
    $users = $conn->query($sql);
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
                    <span class="card-title"><i class="fas fa-users"></i> Users (<?= $totalRows ?>)</span>
                </div>

                <!-- Filters -->
                <div style="padding:16px 20px;border-bottom:1px solid var(--gray-200);display:flex;gap:10px;flex-wrap:wrap">
                    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                        <input type="text" name="q" placeholder="Search by name, email, phone…"
                               value="<?= htmlspecialchars($search) ?>"
                               style="padding:8px 14px;border:2px solid var(--gray-300);border-radius:8px;font-size:.88rem;min-width:220px">
                        <select name="status_filter" style="padding:8px 14px;border:2px solid var(--gray-300);border-radius:8px;font-size:.88rem;background:#fff">
                            <option value="">All Status</option>
                            <option value="active"   <?= $statusF==='active'?'selected':'' ?>>Active</option>
                            <option value="inactive" <?= $statusF==='inactive'?'selected':'' ?>>Inactive</option>
                            <option value="banned"   <?= $statusF==='banned'?'selected':'' ?>>Banned</option>
                        </select>
                        <button type="submit" class="btn-primary btn-sm"><i class="fas fa-search"></i> Filter</button>
                        <?php if ($search || $statusF): ?>
                            <a href="users.php" class="btn-outline btn-sm"><i class="fas fa-times"></i> Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Orders</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users->num_rows > 0): ?>
                            <?php $i = $offset + 1; while ($u = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px">
                                        <div style="width:36px;height:36px;background:var(--primary-light);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;color:var(--primary);font-size:.9rem;flex-shrink:0">
                                            <?= strtoupper(substr($u['full_name'],0,1)) ?>
                                        </div>
                                        <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                                <td>
                                    <a href="orders.php?user_id=<?= $u['id'] ?>" style="color:var(--primary);font-weight:600">
                                        <?= $u['order_count'] ?>
                                    </a>
                                </td>
                                <td><span class="badge badge-<?= $u['status'] ?>"><?= ucfirst($u['status']) ?></span></td>
                                <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="view_user.php?id=<?= $u['id'] ?>" class="btn-info btn-sm" title="View"><i class="fas fa-eye"></i></a>
                                        <!-- Status dropdown -->
                                        <div style="position:relative;display:inline-block" class="status-dd">
                                            <button type="button" class="btn-warning btn-sm" onclick="toggleDd(this)" title="Change Status">
                                                <i class="fas fa-user-cog"></i>
                                            </button>
                                            <div class="dd-menu" style="display:none;position:absolute;right:0;top:100%;background:#fff;border-radius:8px;box-shadow:var(--shadow-lg);min-width:140px;z-index:100;padding:4px 0">
                                                <a href="users.php?id=<?= $u['id'] ?>&status=active"   style="display:block;padding:8px 14px;color:var(--success);font-size:.88rem">✓ Set Active</a>
                                                <a href="users.php?id=<?= $u['id'] ?>&status=inactive" style="display:block;padding:8px 14px;color:var(--gray-600);font-size:.88rem">— Set Inactive</a>
                                                <a href="users.php?id=<?= $u['id'] ?>&status=banned"   style="display:block;padding:8px 14px;color:var(--danger);font-size:.88rem">✕ Ban User</a>
                                            </div>
                                        </div>
                                        <a href="users.php?delete=<?= $u['id'] ?>"
                                           class="btn-danger btn-sm"
                                           onclick="return confirm('Delete user <?= addslashes($u['full_name']) ?>? All their data will be removed.')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-400)">
                                <i class="fas fa-users" style="font-size:2rem;display:block;margin-bottom:8px"></i>No users found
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

<script>
function toggleDd(btn) {
    document.querySelectorAll('.dd-menu').forEach(d => { if (d !== btn.nextElementSibling) d.style.display='none'; });
    const menu = btn.nextElementSibling;
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('.status-dd')) {
        document.querySelectorAll('.dd-menu').forEach(d => d.style.display = 'none');
    }
});
</script>
