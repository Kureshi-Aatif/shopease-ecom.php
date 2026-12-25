<?php
require_once '../includes/auth_user.php';
$pageTitle = 'Cart — ' . SITE_NAME;

$stmt = $conn->prepare("SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.sale_price, p.image, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ? ORDER BY c.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cartItems = $stmt->get_result();
$stmt->close();

$items = [];
$subtotal = 0;
while ($row = $cartItems->fetch_assoc()) {
    $row['display_price'] = $row['sale_price'] ?: $row['price'];
    $row['line_total']    = $row['display_price'] * $row['quantity'];
    $subtotal += $row['line_total'];
    $items[] = $row;
}

$shipping = $subtotal > 500 ? 0 : 49;
$tax      = round($subtotal * 0.05, 2);
$total    = $subtotal + $shipping + $tax;
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="container" style="padding:24px 0 40px">
    <div class="breadcrumb">
        <a href="dashboard.php">Home</a> <span>/</span> <span style="color:var(--dark)">Shopping Cart</span>
    </div>
    <h1 class="section-title">Shopping Cart <small style="font-size:1rem;color:var(--gray-400);font-weight:400">(<?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?>)</small></h1>

    <?php if (count($items) > 0): ?>
    <div class="cart-layout">
        <!-- Cart items -->
        <div class="cart-table-wrap">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th colspan="2">Product</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td style="width:80px">
                            <img class="cart-item-img"
                                 src="<?= $item['image'] ? SITE_URL.'/uploads/products/'.$item['image'] : SITE_URL.'/assets/images/no-image.png' ?>"
                                 alt="<?= htmlspecialchars($item['name']) ?>">
                        </td>
                        <td>
                            <a href="product.php?id=<?= $item['product_id'] ?>" class="cart-item-name">
                                <?= htmlspecialchars($item['name']) ?>
                            </a>
                            <?php if ($item['stock'] < $item['quantity']): ?>
                                <br><small style="color:var(--danger)">Only <?= $item['stock'] ?> available</small>
                            <?php endif; ?>
                        </td>
                        <td><?= formatPrice($item['display_price']) ?></td>
                        <td>
                            <form method="POST" action="cart_action.php" class="cart-qty-ctrl">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                <input type="hidden" name="redirect" value="cart.php">
                                <button type="button" class="qty-btn" onclick="this.nextElementSibling.stepDown(); this.form.submit()">−</button>
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>" class="qty-input" onchange="this.form.submit()">
                                <button type="button" class="qty-btn" onclick="this.previousElementSibling.stepUp(); this.form.submit()">+</button>
                            </form>
                        </td>
                        <td><strong><?= formatPrice($item['line_total']) ?></strong></td>
                        <td>
                            <form method="POST" action="cart_action.php">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                <input type="hidden" name="redirect" value="cart.php">
                                <button type="submit" class="btn-danger btn-sm" title="Remove" onclick="return confirm('Remove this item?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="padding:16px 20px;display:flex;justify-content:space-between;border-top:1px solid var(--gray-200)">
                <a href="products.php" class="btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Continue Shopping</a>
                <form method="POST" action="cart_action.php">
                    <input type="hidden" name="action" value="clear">
                    <input type="hidden" name="redirect" value="cart.php">
                    <button type="submit" class="btn-danger btn-sm" onclick="return confirm('Clear entire cart?')">
                        <i class="fas fa-trash-alt"></i> Clear Cart
                    </button>
                </form>
            </div>
        </div>

        <!-- Summary -->
        <div class="cart-summary">
            <h3>Order Summary</h3>
            <div class="summary-row"><span>Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
            <div class="summary-row">
                <span>Shipping</span>
                <span><?= $shipping === 0 ? '<span style="color:var(--success)">Free</span>' : formatPrice($shipping) ?></span>
            </div>
            <div class="summary-row"><span>Tax (5%)</span><span><?= formatPrice($tax) ?></span></div>
            <div class="summary-row total"><span>Total</span><span><?= formatPrice($total) ?></span></div>

            <?php if ($shipping > 0): ?>
                <p style="font-size:.82rem;color:var(--gray-400);margin:8px 0 16px">
                    <i class="fas fa-info-circle"></i> Add <?= formatPrice(500 - $subtotal) ?> more for free shipping!
                </p>
            <?php endif; ?>

            <a href="checkout.php" class="btn-primary btn-block" style="margin-top:16px">
                <i class="fas fa-credit-card"></i> Proceed to Checkout
            </a>
        </div>
    </div>
    <?php else: ?>
        <div class="empty-state" style="margin-top:40px">
            <i class="fas fa-shopping-cart"></i>
            <h3>Your cart is empty</h3>
            <p>Browse our products and add something you like!</p>
            <a href="products.php" class="btn-primary"><i class="fas fa-store"></i> Start Shopping</a>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
