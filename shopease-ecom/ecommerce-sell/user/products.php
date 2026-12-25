<?php
require_once '../includes/auth_user.php';
$pageTitle = 'Shop — ' . SITE_NAME;

$search   = trim($_GET['q'] ?? '');
$catSlug  = trim($_GET['cat'] ?? '');
$sort     = $_GET['sort'] ?? 'newest';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 12;
$offset   = ($page - 1) * $perPage;

// Build query
$where = ["p.status = 'active'"];
$params = [];
$types  = '';

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

$catId = null;
if ($catSlug) {
    $s = $conn->prepare("SELECT id, name FROM categories WHERE slug = ?");
    $s->bind_param("s", $catSlug);
    $s->execute();
    $catRow = $s->get_result()->fetch_assoc();
    $s->close();
    if ($catRow) {
        $catId = $catRow['id'];
        $where[] = "p.category_id = ?";
        $params[] = $catId;
        $types .= 'i';
    }
}

$orderBy = match ($sort) {
    'price_asc'  => 'COALESCE(p.sale_price, p.price) ASC',
    'price_desc' => 'COALESCE(p.sale_price, p.price) DESC',
    'name_asc'   => 'p.name ASC',
    default      => 'p.created_at DESC',
};

$whereStr = implode(' AND ', $where);

// Count
$countSql = "SELECT COUNT(*) as total FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE $whereStr";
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

// Fetch products
$sql = "SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE $whereStr ORDER BY $orderBy LIMIT $perPage OFFSET $offset";
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $products = $stmt->get_result();
    $stmt->close();
} else {
    $products = $conn->query($sql);
}

$allCategories = $conn->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name");

function buildUrl($extra = []) {
    $p = array_merge($_GET, $extra);
    return '?' . http_build_query(array_filter($p, fn($v) => $v !== ''));
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="container" style="padding:24px 0 40px">
    <!-- Top bar -->
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px">
        <div>
            <h1 class="section-title"><?= $catRow['name'] ?? ($search ? "Search: \"$search\"" : 'All Products') ?></h1>
            <p style="color:var(--gray-400);font-size:.88rem;margin-top:6px"><?= $totalRows ?> product<?= $totalRows !== 1 ? 's' : '' ?> found</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <form method="GET" style="display:flex;gap:8px">
                <?php if ($catSlug): ?><input type="hidden" name="cat" value="<?= htmlspecialchars($catSlug) ?>"><?php endif; ?>
                <input type="text" name="q" placeholder="Search..." value="<?= htmlspecialchars($search) ?>"
                       style="padding:8px 14px;border:2px solid var(--gray-300);border-radius:8px;font-size:.9rem">
                <button type="submit" class="btn-primary btn-sm"><i class="fas fa-search"></i></button>
            </form>
            <select onchange="window.location=this.value" style="padding:9px 14px;border:2px solid var(--gray-300);border-radius:8px;font-size:.9rem;background:#fff;cursor:pointer">
                <option value="<?= buildUrl(['sort'=>'newest','page'=>1]) ?>" <?= $sort==='newest'?'selected':'' ?>>Newest</option>
                <option value="<?= buildUrl(['sort'=>'price_asc','page'=>1]) ?>" <?= $sort==='price_asc'?'selected':'' ?>>Price: Low → High</option>
                <option value="<?= buildUrl(['sort'=>'price_desc','page'=>1]) ?>" <?= $sort==='price_desc'?'selected':'' ?>>Price: High → Low</option>
                <option value="<?= buildUrl(['sort'=>'name_asc','page'=>1]) ?>" <?= $sort==='name_asc'?'selected':'' ?>>Name A–Z</option>
            </select>
        </div>
    </div>

    <!-- Category chips -->
    <div class="category-filters">
        <a href="products.php<?= $search ? '?q='.urlencode($search) : '' ?>" class="cat-chip <?= !$catSlug ? 'active' : '' ?>">All</a>
        <?php while ($cat = $allCategories->fetch_assoc()): ?>
            <a href="<?= buildUrl(['cat'=>$cat['slug'],'page'=>1]) ?>" class="cat-chip <?= $catSlug === $cat['slug'] ? 'active' : '' ?>">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
        <?php endwhile; ?>
    </div>

    <!-- Products grid -->
    <?php if ($products->num_rows > 0): ?>
    <div class="products-grid">
        <?php 
        $idx = 0;
        while ($p = $products->fetch_assoc()): 
            $idx++;
            $discount = '';
            if ($p['sale_price'] && $p['price'] > $p['sale_price']) {
                $pct = round((($p['price'] - $p['sale_price']) / $p['price']) * 100);
                $discount = "-{$pct}%";
            }
            $displayPrice = $p['sale_price'] ?: $p['price'];
            $imgSrc = $p['image'] ? SITE_URL.'/uploads/products/'.$p['image'] : SITE_URL.'/assets/images/no-image.png';
            ?>
            <div class="product-card reveal reveal-up" data-delay="<?= ($idx % 4) * 100 ?>">
                <div class="product-img-wrap">
                    <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                    <?php if ($discount): ?><span class="product-badge"><?= $discount ?></span><?php endif; ?>
                    <?php if ($p['stock'] == 0): ?><span class="product-badge" style="background:#6b7280">Out of Stock</span><?php endif; ?>
                    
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
                    <?php if ($p['stock'] > 0): ?>
                    <form method="POST" action="cart_action.php" style="flex:1">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="redirect" value="products.php<?= '?' . http_build_query($_GET) ?>">
                        <button type="submit" class="btn-primary btn-sm btn-block"><i class="fas fa-cart-plus"></i> Add</button>
                    </form>
                    <?php else: ?>
                        <button class="btn-primary btn-sm btn-block" disabled style="opacity:.5">Out of Stock</button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h3>No products found</h3>
            <p>Try a different search term or category.</p>
            <a href="products.php" class="btn-primary">Browse All</a>
        </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="<?= buildUrl(['page'=>$page-1]) ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
        <?php endif; ?>
        <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
            <a href="<?= buildUrl(['page'=>$i]) ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="<?= buildUrl(['page'=>$page+1]) ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
