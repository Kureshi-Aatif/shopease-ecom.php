<?php
require_once '../includes/auth_user.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect(SITE_URL . '/user/products.php'); }

$stmt = $conn->prepare("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ? AND p.status = 'active'");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    setFlash('danger', 'Product not found.');
    redirect(SITE_URL . '/user/products.php');
}

// Related products
$relStmt = $conn->prepare("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' LIMIT 4");
$relStmt->bind_param("ii", $product['category_id'], $id);
$relStmt->execute();
$related = $relStmt->get_result();
$relStmt->close();

$displayPrice = $product['sale_price'] ?: $product['price'];
$discount = '';
if ($product['sale_price'] && $product['price'] > $product['sale_price']) {
    $pct = round((($product['price'] - $product['sale_price']) / $product['price']) * 100);
    $discount = "-{$pct}%";
}
$imgSrc = $product['image'] ? SITE_URL . '/uploads/products/' . $product['image'] : SITE_URL . '/assets/images/no-image.png';

$pageTitle = htmlspecialchars($product['name']) . ' — ' . SITE_NAME;
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="container">
    <div class="breadcrumb">
        <a href="dashboard.php">Home</a> <span>/</span>
        <a href="products.php">Shop</a> <span>/</span>
        <?php if ($product['cat_name']): ?>
            <a href="products.php?cat=<?= urlencode(makeSlug($product['cat_name'])) ?>"><?= htmlspecialchars($product['cat_name']) ?></a> <span>/</span>
        <?php endif; ?>
        <span style="color:var(--dark)"><?= htmlspecialchars($product['name']) ?></span>
    </div>

    <div class="product-detail-layout">
        <!-- Image -->
        <div class="product-detail-img">
            <img src="img-1" alt="<?= htmlspecialchars($product['name']) ?>">
        </div>

        <!-- Info -->
        <div class="product-detail-info">
            <?php if ($product['cat_name']): ?>
                <div class="product-category" style="font-size:.8rem;margin-bottom:6px"><?= htmlspecialchars($product['cat_name']) ?></div>
            <?php endif; ?>
            <h1><?= htmlspecialchars($product['name']) ?></h1>

            <div class="product-detail-price">
                <?= formatPrice($displayPrice) ?>
                <?php if ($product['sale_price']): ?>
                    <span class="old"><?= formatPrice($product['price']) ?></span>
                    <span style="font-size:1rem;color:var(--success);font-weight:700"><?= $discount ?> OFF</span>
                <?php endif; ?>
            </div>

            <div class="product-meta">
                <span><strong>Availability:</strong>
                    <?php if ($product['stock'] > 0): ?>
                        <span style="color:var(--success)"><i class="fas fa-check-circle"></i> In Stock (<?= $product['stock'] ?> left)</span>
                    <?php else: ?>
                        <span style="color:var(--danger)"><i class="fas fa-times-circle"></i> Out of Stock</span>
                    <?php endif; ?>
                </span>
            </div>

            <p style="color:var(--gray-600);font-size:.95rem;line-height:1.7;margin:16px 0">
                <?= nl2br(htmlspecialchars($product['description'] ?? 'No description available.')) ?>
            </p>

            <?php if ($product['stock'] > 0): ?>
            <form method="POST" action="cart_action.php">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                <input type="hidden" name="redirect" value="product.php?id=<?= $product['id'] ?>">
                <div class="qty-row">
                    <label style="font-weight:700;font-size:.9rem">Quantity:</label>
                    <div class="cart-qty-ctrl">
                        <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
                        <input type="number" name="quantity" id="qtyInput" value="1" min="1" max="<?= $product['stock'] ?>" class="qty-input">
                        <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
                    </div>
                </div>
                <div style="display:flex;gap:12px;flex-wrap:wrap">
                    <button type="submit" class="btn-primary" style="padding:14px 32px">
                        <i class="fas fa-cart-plus"></i> Add to Cart
                    </button>
                    <a href="cart.php" class="btn-outline" style="padding:14px 24px">
                        <i class="fas fa-shopping-cart"></i> View Cart
                    </a>
                </div>
            </form>
            <?php else: ?>
                <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> This product is currently out of stock.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Related -->
    <?php if ($related->num_rows > 0): ?>
    <div style="padding:32px 0">
        <h2 class="section-title">Related Products</h2>
        <div class="products-grid" style="padding-top:16px">
            <?php while ($p = $related->fetch_assoc()): ?>
            <?php
            $dp = $p['sale_price'] ?: $p['price'];
            $ri = $p['image'] ? SITE_URL.'/uploads/products/'.$p['image'] : SITE_URL.'/assets/images/no-image.png';
            ?>
            <div class="product-card">
                <div class="product-img-wrap">
                    <img src="<?= $ri ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                </div>
                <div class="product-body">
                    <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                    <div class="product-price"><?= formatPrice($dp) ?></div>
                </div>
                <div class="product-actions">
                    <a href="product.php?id=<?= $p['id'] ?>" class="btn-primary btn-sm btn-block"><i class="fas fa-eye"></i> View</a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function changeQty(d) {
    const inp = document.getElementById('qtyInput');
    const max = parseInt(inp.max);
    const val = parseInt(inp.value) + d;
    if (val >= 1 && val <= max) inp.value = val;
}
</script>

<?php include '../includes/footer.php'; ?>
