<?php
require_once '../includes/auth_user.php';
$pageTitle = 'Home — ' . SITE_NAME;

// Fetch featured products
$featured = $conn->query("SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' AND p.featured = 1 ORDER BY p.created_at DESC LIMIT 8");

// Fetch categories
$categories = $conn->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name");

// Recent orders
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 3");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recentOrders = $stmt->get_result();
$stmt->close();
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<!-- Enhanced Animated Hero -->
<section class="hero-banner">
    <div class="container">
        <div class="hero-banner-wrap">
            <div class="hero-content reveal reveal-left active">
                <h1>Welcome back,<br><?= htmlspecialchars($currentUser['full_name']) ?>! 👋</h1>
                <p>Discover hand-crafted premium deals, modern tech gadgets, and fashion items at unmatched prices.</p>
                <div style="display:flex; gap:14px; flex-wrap:wrap;">
                    <a href="products.php" class="btn-primary"><i class="fas fa-shopping-bag"></i> Shop Collection</a>
                    <a href="products.php?cat=electronics" class="btn-outline" style="background:rgba(255,255,255,0.15); color:#fff; border-color:rgba(255,255,255,0.4)">
                        <i class="fas fa-bolt"></i> Trending Deals
                    </a>
                </div>
            </div>
            <div class="hero-img-box reveal reveal-right active">
                <img src="<?= SITE_URL ?>/assets/images/hero-banner.jpg" alt="Shop Banner">
            </div>
        </div>
    </div>
</section>

<!-- Animated Visual Categories Grid -->
<div class="container mt-4">
    <div class="section-header reveal reveal-up">
        <h2 class="section-title">Shop by Category</h2>
        <a href="products.php" style="color:var(--primary);font-weight:600;font-size:.9rem">View All →</a>
    </div>
    
    <div class="category-cards-grid">
        <?php 
        $catImages = [
            'electronics'  => 'cat-electronics.jpg',
            'clothing'     => 'cat-clothing.jpg',
            'books'        => 'cat-books.jpg',
            'home-kitchen' => 'cat-home.jpg',
            'sports'       => 'cat-sports.jpg'
        ];
        $i = 0;
        while ($cat = $categories->fetch_assoc()): 
            $i++;
            $cImg = $cat['image'] ?? ($catImages[$cat['slug']] ?? 'no-image.png');
            $catImgSrc = SITE_URL . '/assets/images/' . $cImg;
        ?>
            <a href="products.php?cat=<?= urlencode($cat['slug']) ?>" class="category-card reveal zoom-in" data-delay="<?= $i * 100 ?>">
                <img src="<?= $catImgSrc ?>" alt="<?= htmlspecialchars($cat['name']) ?>" loading="lazy">
                <div class="category-card-content">
                    <h3><?= htmlspecialchars($cat['name']) ?></h3>
                    <p><?= htmlspecialchars($cat['description'] ?? 'Explore Items') ?></p>
                </div>
            </a>
        <?php endwhile; ?>
    </div>
</div>

<!-- Featured Products Grid with Quick View & Animations -->
<div class="container" style="padding-bottom:40px">
    <div class="section-header mt-4 reveal reveal-up">
        <h2 class="section-title">Featured Products</h2>
        <a href="products.php" style="color:var(--primary);font-weight:600;font-size:.9rem">See All →</a>
    </div>

    <?php if ($featured->num_rows > 0): ?>
    <div class="products-grid">
        <?php 
        $index = 0;
        while ($p = $featured->fetch_assoc()): 
            $index++;
            $discount = '';
            if ($p['sale_price'] && $p['price'] > $p['sale_price']) {
                $pct = round((($p['price'] - $p['sale_price']) / $p['price']) * 100);
                $discount = "-{$pct}%";
            }
            $displayPrice = $p['sale_price'] ?: $p['price'];
            $imgSrc = $p['image'] ? SITE_URL . '/uploads/products/' . $p['image'] : SITE_URL . '/assets/images/no-image.png';
            ?>
            <div class="product-card reveal reveal-up" data-delay="<?= ($index % 4) * 100 ?>">
                <div class="product-img-wrap">
                    <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                    <?php if ($discount): ?><span class="product-badge"><?= $discount ?></span><?php endif; ?>
                    <span class="product-badge featured">Featured</span>
                    
                    <div class="product-quick-view">
                        <button class="btn-quick-view">
                            <i class="fas fa-search-plus"></i> Quick View
                        </button>
                    </div>
                </div>
                <div class="product-body">
                    <div class="product-category"><?= htmlspecialchars($p['cat_name'] ?? '') ?></div>
                    <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                    <div class="product-price-wrap">
                        <span class="product-price"><?= formatPrice($displayPrice) ?></span>
                        <?php if ($p['sale_price']): ?>
                            <span class="product-old-price"><?= formatPrice($p['price']) ?></span>
                            <span class="product-discount"><?= $discount ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="product-actions">
                    <a href="product.php?id=<?= $p['id'] ?>" class="btn-outline btn-sm"><i class="fas fa-eye"></i> Details</a>
                    <form method="POST" action="cart_action.php" style="flex:1">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="redirect" value="dashboard.php">
                        <button type="submit" class="btn-primary btn-sm btn-block">
                            <i class="fas fa-cart-plus"></i> Add
                        </button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
        <div class="empty-state reveal zoom-in">
            <i class="fas fa-box-open"></i>
            <h3>No featured products yet</h3>
            <a href="products.php" class="btn-primary mt-4">Browse All Products</a>
        </div>
    <?php endif; ?>

    <!-- Recent Orders -->
    <?php if ($recentOrders->num_rows > 0): ?>
    <div class="mt-4 mb-4 reveal reveal-up">
        <div class="section-header">
            <h2 class="section-title">Recent Orders</h2>
            <a href="orders.php" style="color:var(--primary);font-weight:600;font-size:.9rem">View All →</a>
        </div>
        <?php while ($order = $recentOrders->fetch_assoc()): ?>
        <div class="order-card" style="margin-top:16px">
            <div class="order-header">
                <div>
                    <span class="order-number">#<?= htmlspecialchars($order['order_number']) ?></span>
                    <span style="color:var(--gray-400);font-size:.85rem;margin-left:10px"><?= date('d M Y', strtotime($order['created_at'])) ?></span>
                </div>
                <div style="display:flex;gap:8px;align-items:center">
                    <span class="badge badge-<?= $order['order_status'] ?>"><?= ucfirst($order['order_status']) ?></span>
                    <strong><?= formatPrice($order['total']) ?></strong>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
