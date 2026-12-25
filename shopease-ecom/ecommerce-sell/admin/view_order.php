<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'View Order';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect(SITE_URL . '/admin/orders.php'); }

$stmt = $conn->prepare("SELECT o.*, u.full_name as user_name, u.email as user_email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) { setFlash('danger','Order not found.'); redirect(SITE_URL.'/admin/orders.php'); }

// Order items
$items = $conn->query("SELECT * FROM order_items WHERE order_id = $id");

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_status   = $_POST['order_status'] ?? $order['order_status'];
    $payment_status = $_POST['payment_status'] ?? $order['payment_status'];
    $stmt = $conn->prepare("UPDATE orders SET order_status=?, payment_status=? WHERE id=?");
    $stmt->bind_param("ssi", $order_status, $payment_status, $id);
    if ($stmt->execute()) { setFlash('success','Order updated.'); redirect(SITE_URL.'/admin/view_order.php?id='.$id); }
    $stmt->close();
}

$statusFlow = ['pending','processing','shipped','delivered','cancelled'];
$payStatuses = ['pending','paid','failed'];
?>
<?php include 'includes/header.php'; ?>
<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="admin-main">
        <?php include 'includes/topbar.php'; ?>
        <div class="admin-content">

            <div class="breadcrumb">
                <a href="dashboard.php">Dashboard</a> <span>/</span>
                <a href="orders.php">Orders</a> <span>/</span>
                <span style="color:var(--dark)">#<?= htmlspecialchars($order['order_number']) ?></span>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px">
                <!-- Left: Items + Shipping -->
                <div>
                    <!-- Order Items -->
                    <div class="card" style="margin-bottom:20px">
                        <div class="card-header">
                            <span class="card-title"><i class="fas fa-box"></i> Order Items</span>
                            <span class="badge badge-<?= $order['order_status'] ?>"><?= ucfirst($order['order_status']) ?></span>
                        </div>
                        <div style="overflow-x:auto">
                            <table class="data-table">
                                <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr></thead>
                                <tbody>
                                <?php while ($item = $items->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($item['product_name']) ?></strong></td>
                                    <td><?= formatPrice($item['product_price']) ?></td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td><strong><?= formatPrice($item['subtotal']) ?></strong></td>
                                </tr>
                                <?php endwhile; ?>
                                </tbody>
                                <tfoot>
                                    <tr style="background:var(--gray-100)">
                                        <td colspan="3" style="text-align:right;font-weight:700;padding:12px 16px">Subtotal:</td>
                                        <td style="font-weight:700;padding:12px 16px"><?= formatPrice($order['subtotal']) ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" style="text-align:right;padding:8px 16px;color:var(--gray-600)">Shipping:</td>
                                        <td style="padding:8px 16px"><?= $order['shipping'] > 0 ? formatPrice($order['shipping']) : '<span style="color:var(--success)">Free</span>' ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" style="text-align:right;padding:8px 16px;color:var(--gray-600)">Tax (5%):</td>
                                        <td style="padding:8px 16px"><?= formatPrice($order['tax']) ?></td>
                                    </tr>
                                    <tr style="background:var(--primary-light)">
                                        <td colspan="3" style="text-align:right;font-weight:900;font-size:1.05rem;padding:12px 16px">TOTAL:</td>
                                        <td style="font-weight:900;font-size:1.05rem;padding:12px 16px;color:var(--primary)"><?= formatPrice($order['total']) ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Shipping Address -->
                    <div class="form-section">
                        <h3><i class="fas fa-map-marker-alt"></i> Shipping Address</h3>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;font-size:.9rem;color:var(--gray-600)">
                            <div><strong>Name:</strong> <?= htmlspecialchars($order['full_name']) ?></div>
                            <div><strong>Phone:</strong> <?= htmlspecialchars($order['phone'] ?? '—') ?></div>
                            <div><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></div>
                            <div><strong>Pincode:</strong> <?= htmlspecialchars($order['pincode'] ?? '—') ?></div>
                            <div style="grid-column:1/-1"><strong>Address:</strong> <?= htmlspecialchars($order['address']) ?></div>
                            <div><strong>City:</strong> <?= htmlspecialchars($order['city'] ?? '—') ?></div>
                            <div><strong>State:</strong> <?= htmlspecialchars($order['state'] ?? '—') ?></div>
                        </div>
                        <?php if ($order['notes']): ?>
                        <div style="margin-top:12px;padding:12px;background:var(--gray-100);border-radius:8px">
                            <strong>Notes:</strong> <?= htmlspecialchars($order['notes']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right: Status Update + Summary -->
                <div>
                    <!-- Update Status -->
                    <div class="form-section" style="margin-bottom:20px">
                        <h3><i class="fas fa-edit"></i> Update Order</h3>
                        <form method="POST">
                            <div class="form-group">
                                <label>Order Status</label>
                                <select name="order_status" class="form-control">
                                    <?php foreach ($statusFlow as $s): ?>
                                    <option value="<?= $s ?>" <?= $order['order_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Payment Status</label>
                                <select name="payment_status" class="form-control">
                                    <?php foreach ($payStatuses as $ps): ?>
                                    <option value="<?= $ps ?>" <?= $order['payment_status']===$ps?'selected':'' ?>><?= ucfirst($ps) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn-primary btn-block"><i class="fas fa-save"></i> Update Status</button>
                        </form>
                    </div>

                    <!-- Order Info -->
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Order Info</h3>
                        <div style="display:flex;flex-direction:column;gap:10px;font-size:.88rem;color:var(--gray-600)">
                            <div><strong>Order #:</strong> <?= htmlspecialchars($order['order_number']) ?></div>
                            <div><strong>Date:</strong> <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
                            <div><strong>Payment:</strong> <?= ucfirst($order['payment_method']) ?></div>
                            <div>
                                <strong>Customer:</strong>
                                <a href="view_user.php?id=<?= $order['user_id'] ?>"><?= htmlspecialchars($order['user_name'] ?? $order['full_name']) ?></a>
                            </div>
                            <div><strong>Order Status:</strong> <span class="badge badge-<?= $order['order_status'] ?>"><?= ucfirst($order['order_status']) ?></span></div>
                            <div><strong>Payment Status:</strong> <span class="badge badge-<?= $order['payment_status'] ?>"><?= ucfirst($order['payment_status']) ?></span></div>
                        </div>
                        <div style="margin-top:16px">
                            <a href="orders.php" class="btn-outline btn-block"><i class="fas fa-arrow-left"></i> Back to Orders</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>
