<?php
require_once '../includes/auth_user.php';
$pageTitle = 'Checkout — ' . SITE_NAME;

// Fetch cart
$stmt = $conn->prepare("SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.sale_price, p.image, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cartResult = $stmt->get_result();
$stmt->close();

$items = [];
$subtotal = 0;
while ($row = $cartResult->fetch_assoc()) {
    $row['display_price'] = $row['sale_price'] ?: $row['price'];
    $row['line_total'] = $row['display_price'] * $row['quantity'];
    $subtotal += $row['line_total'];
    $items[] = $row;
}

if (count($items) === 0) {
    setFlash('warning', 'Your cart is empty.');
    redirect(SITE_URL . '/user/cart.php');
}

$shipping = $subtotal > 500 ? 0 : 49;
$tax      = round($subtotal * 0.05, 2);
$total    = $subtotal + $shipping + $tax;

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name      = trim($_POST['full_name'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $phone          = trim($_POST['phone'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $city           = trim($_POST['city'] ?? '');
    $state          = trim($_POST['state'] ?? '');
    $pincode        = trim($_POST['pincode'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cod';
    $notes          = trim($_POST['notes'] ?? '');

    if (empty($full_name) || empty($email) || empty($address)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Generate order number
        $order_number = 'ORD-' . strtoupper(substr(md5(uniqid()), 0, 8));

        $conn->begin_transaction();
        try {
            // Insert order
            $stmt = $conn->prepare("INSERT INTO orders (user_id, order_number, full_name, email, phone, address, city, state, pincode, subtotal, shipping, tax, total, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssssddddss", $user_id, $order_number, $full_name, $email, $phone, $address, $city, $state, $pincode, $subtotal, $shipping, $tax, $total, $payment_method, $notes);
            $stmt->execute();
            $order_id = $conn->insert_id;
            $stmt->close();

            // Insert order items & reduce stock
            foreach ($items as $item) {
                $iStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
                $iStmt->bind_param("iisdid", $order_id, $item['product_id'], $item['name'], $item['display_price'], $item['quantity'], $item['line_total']);
                $iStmt->execute();
                $iStmt->close();

                // Reduce stock
                $sStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                $sStmt->bind_param("iii", $item['quantity'], $item['product_id'], $item['quantity']);
                $sStmt->execute();
                $sStmt->close();
            }

            // Clear cart
            $del = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $del->bind_param("i", $user_id);
            $del->execute();
            $del->close();

            $conn->commit();
            setFlash('success', "Order #{$order_number} placed successfully! Thank you for shopping with us.");
            redirect(SITE_URL . '/user/orders.php');
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Order failed. Please try again.';
        }
    }
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="container" style="padding:24px 0 40px">
    <div class="breadcrumb">
        <a href="dashboard.php">Home</a> <span>/</span>
        <a href="cart.php">Cart</a> <span>/</span>
        <span style="color:var(--dark)">Checkout</span>
    </div>
    <h1 class="section-title">Checkout</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger mt-4"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="checkout.php">
        <div class="checkout-layout">
            <!-- Left: Shipping & Payment -->
            <div>
                <div class="form-section">
                    <h3><i class="fas fa-map-marker-alt"></i> Shipping Information</h3>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>Full Name <span class="req">*</span></label>
                            <input type="text" name="full_name" class="form-control" required
                                   value="<?= htmlspecialchars($_POST['full_name'] ?? $currentUser['full_name']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Email <span class="req">*</span></label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= htmlspecialchars($_POST['email'] ?? $currentUser['email']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="tel" name="phone" class="form-control"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? $currentUser['phone']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Pincode</label>
                            <input type="text" name="pincode" class="form-control" maxlength="10"
                                   value="<?= htmlspecialchars($_POST['pincode'] ?? $currentUser['pincode']) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Address <span class="req">*</span></label>
                        <textarea name="address" class="form-control" rows="3" required><?= htmlspecialchars($_POST['address'] ?? $currentUser['address']) ?></textarea>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>City</label>
                            <input type="text" name="city" class="form-control"
                                   value="<?= htmlspecialchars($_POST['city'] ?? $currentUser['city']) ?>">
                        </div>
                        <div class="form-group">
                            <label>State</label>
                            <input type="text" name="state" class="form-control"
                                   value="<?= htmlspecialchars($_POST['state'] ?? $currentUser['state']) ?>">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                    <div style="display:flex;flex-direction:column;gap:12px">
                        <label class="checkbox-label" style="padding:14px;border:2px solid var(--gray-300);border-radius:10px;cursor:pointer" id="cod_label">
                            <input type="radio" name="payment_method" value="cod" checked onchange="togglePaymentLabel()">
                            <i class="fas fa-money-bill-wave" style="color:var(--success);font-size:1.2rem"></i>
                            <div>
                                <strong>Cash on Delivery</strong>
                                <div style="font-size:.82rem;color:var(--gray-400)">Pay when your order arrives</div>
                            </div>
                        </label>
                        <label class="checkbox-label" style="padding:14px;border:2px solid var(--gray-300);border-radius:10px;cursor:pointer" id="online_label">
                            <input type="radio" name="payment_method" value="online" onchange="togglePaymentLabel()">
                            <i class="fas fa-credit-card" style="color:var(--primary);font-size:1.2rem"></i>
                            <div>
                                <strong>Online Payment</strong>
                                <div style="font-size:.82rem;color:var(--gray-400)">Credit/Debit Card, UPI, Net Banking</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="form-section">
                    <h3><i class="fas fa-comment-alt"></i> Order Notes (Optional)</h3>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Any special instructions for your order..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Right: Order Summary -->
            <div>
                <div class="cart-summary" style="position:sticky;top:80px">
                    <h3>Order Summary</h3>
                    <?php foreach ($items as $item): ?>
                    <div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--gray-200)">
                        <img src="<?= $item['image'] ? SITE_URL.'/uploads/products/'.$item['image'] : SITE_URL.'/assets/images/no-image.png' ?>"
                             style="width:48px;height:48px;object-fit:cover;border-radius:8px" alt="">
                        <div style="flex:1">
                            <div style="font-size:.88rem;font-weight:600"><?= htmlspecialchars($item['name']) ?></div>
                            <div style="font-size:.8rem;color:var(--gray-400)">Qty: <?= $item['quantity'] ?></div>
                        </div>
                        <strong style="font-size:.9rem"><?= formatPrice($item['line_total']) ?></strong>
                    </div>
                    <?php endforeach; ?>

                    <div class="summary-row" style="margin-top:14px"><span>Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
                    <div class="summary-row"><span>Shipping</span><span><?= $shipping === 0 ? '<span style="color:var(--success)">Free</span>' : formatPrice($shipping) ?></span></div>
                    <div class="summary-row"><span>Tax (5%)</span><span><?= formatPrice($tax) ?></span></div>
                    <div class="summary-row total"><span>Total</span><span><?= formatPrice($total) ?></span></div>

                    <button type="submit" class="btn-primary btn-block" style="margin-top:20px;font-size:1.05rem;padding:14px">
                        <i class="fas fa-check-circle"></i> Place Order
                    </button>
                    <a href="cart.php" class="btn-outline btn-block" style="margin-top:10px">
                        <i class="fas fa-arrow-left"></i> Back to Cart
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function togglePaymentLabel() {
    document.querySelectorAll('[id$="_label"]').forEach(l => l.style.borderColor = 'var(--gray-300)');
    const sel = document.querySelector('input[name="payment_method"]:checked');
    if (sel) sel.closest('label').style.borderColor = 'var(--primary)';
}
togglePaymentLabel();
</script>

<?php include '../includes/footer.php'; ?>
