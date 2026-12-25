<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'View User';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect(SITE_URL . '/admin/users.php'); }

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) { setFlash('danger','User not found.'); redirect(SITE_URL . '/admin/users.php'); }

// Orders
$orders = $conn->query("SELECT * FROM orders WHERE user_id = $id ORDER BY created_at DESC LIMIT 10");

// Handle inline edit
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $status    = $_POST['status'] ?? 'active';
    if (empty($full_name)) { $error = 'Name is required.'; }
    else {
        $stmt = $conn->prepare("UPDATE users SET full_name=?, phone=?, status=? WHERE id=?");
        $stmt->bind_param("sssi", $full_name, $phone, $status, $id);
        if ($stmt->execute()) { setFlash('success','User updated.'); redirect(SITE_URL.'/admin/view_user.php?id='.$id); }
        else { $error = 'Update failed.'; }
        $stmt->close();
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="admin-main">
        <?php include 'includes/topbar.php'; ?>
        <div class="admin-content">

            <div class="breadcrumb">
                <a href="dashboard.php">Dashboard</a> <span>/</span>
                <a href="users.php">Users</a> <span>/</span>
                <span style="color:var(--dark)"><?= htmlspecialchars($user['full_name']) ?></span>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1.5fr;gap:24px">
                <!-- Edit User -->
                <div class="form-section">
                    <div style="display:flex;align-items:center;gap:14px;margin-bottom:24px">
                        <div style="width:60px;height:60px;background:var(--primary-light);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:900;color:var(--primary)">
                            <?= strtoupper(substr($user['full_name'],0,1)) ?>
                        </div>
                        <div>
                            <h3 style="margin:0;font-size:1.2rem"><?= htmlspecialchars($user['full_name']) ?></h3>
                            <p style="color:var(--gray-400);margin:0;font-size:.88rem"><?= htmlspecialchars($user['email']) ?></p>
                        </div>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email (read-only)</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="active"   <?= $user['status']==='active'?'selected':'' ?>>Active</option>
                                <option value="inactive" <?= $user['status']==='inactive'?'selected':'' ?>>Inactive</option>
                                <option value="banned"   <?= $user['status']==='banned'?'selected':'' ?>>Banned</option>
                            </select>
                        </div>
                        <div style="display:flex;gap:8px">
                            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save</button>
                            <a href="users.php" class="btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
                        </div>
                    </form>

                    <div style="margin-top:20px;padding:16px;background:var(--gray-100);border-radius:10px;font-size:.88rem;color:var(--gray-600)">
                        <strong style="display:block;margin-bottom:8px">Account Details</strong>
                        <div><i class="fas fa-calendar"></i> Joined: <?= date('d M Y', strtotime($user['created_at'])) ?></div>
                        <?php if ($user['address']): ?>
                        <div style="margin-top:6px"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($user['address'] . ', ' . $user['city'] . ', ' . $user['state']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Orders -->
                <div class="card">
                    <div class="card-header"><span class="card-title"><i class="fas fa-box"></i> Order History</span></div>
                    <div style="overflow-x:auto">
                        <table class="data-table">
                            <thead><tr><th>Order #</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                            <?php if ($orders->num_rows > 0): ?>
                            <?php while ($o = $orders->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($o['order_number']) ?></strong></td>
                                <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                                <td><?= formatPrice($o['total']) ?></td>
                                <td><span class="badge badge-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                                <td><a href="view_order.php?id=<?= $o['id'] ?>" class="btn-info btn-sm"><i class="fas fa-eye"></i></a></td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--gray-400)">No orders</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>
