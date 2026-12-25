<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'Products';

// Delete
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->bind_param("i", $did);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        if ($row['image'] && file_exists(UPLOAD_DIR . $row['image'])) {
            unlink(UPLOAD_DIR . $row['image']);
        }
        $conn->prepare("DELETE FROM products WHERE id = ?")->execute() ?: null;
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $did);
        $stmt->execute();
        $stmt->close();
    }
    setFlash('success', 'Product deleted successfully.');
    redirect(SITE_URL . '/admin/products.php');
}

// Toggle status
if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $conn->query("UPDATE products SET status = IF(status='active','inactive','active') WHERE id = $tid");
    setFlash('success', 'Product status updated.');
    redirect(SITE_URL . '/admin/products.php');
}

$search  = trim($_GET['q'] ?? '');
$catFilter = (int)($_GET['cat'] ?? 0);
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset  = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];
$types  = '';

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
    $types .= 'ss';
}
if ($catFilter) {
    $where[] = "p.category_id = ?";
    $params[] = $catFilter;
    $types .= 'i';
}
$whereStr = implode(' AND ', $where);

$countSql = "SELECT COUNT(*) as total FROM products p WHERE $whereStr";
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

$sql = "SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE $whereStr ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset";
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $products = $stmt->get_result();
    $stmt->close();
} else {
    $products = $conn->query($sql);
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
?>
<?php include 'includes/header.php'; ?>
<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="admin-main">
        <?php include 'includes/topbar.php'; ?>
        <div class="admin-content">

            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="fas fa-box-open"></i> Products (<?= $totalRows ?>)</span>
                    <a href="add_product.php" class="btn-primary btn-sm"><i class="fas fa-plus"></i> Add Product</a>
                </div>

                <!-- Filters -->
                <div style="padding:16px 20px;border-bottom:1px solid var(--gray-200);display:flex;gap:10px;flex-wrap:wrap">
                    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                        <input type="text" name="q" placeholder="Search products…"
                               value="<?= htmlspecialchars($search) ?>"
                               style="padding:8px 14px;border:2px solid var(--gray-300);border-radius:8px;font-size:.88rem;min-width:200px">
                        <select name="cat" style="padding:8px 14px;border:2px solid var(--gray-300);border-radius:8px;font-size:.88rem;background:#fff">
                            <option value="">All Categories</option>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= $cat['id'] ?>" <?= $catFilter == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                        <button type="submit" class="btn-primary btn-sm"><i class="fas fa-search"></i> Filter</button>
                        <?php if ($search || $catFilter): ?>
                            <a href="products.php" class="btn-outline btn-sm"><i class="fas fa-times"></i> Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Sale Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($products->num_rows > 0): ?>
                            <?php $i = $offset + 1; while ($p = $products->fetch_assoc()): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td>
                                    <img class="table-img"
                                         src="<?= $p['image'] ? SITE_URL.'/uploads/products/'.$p['image'] : SITE_URL.'/assets/images/no-image.png' ?>"
                                         alt="">
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($p['name']) ?></strong>
                                    <?php if ($p['featured']): ?><span class="badge" style="background:#fef3c7;color:#92400e;margin-left:4px">Featured</span><?php endif; ?>
                                    <?php if ($p['stock'] <= 5): ?><br><small style="color:var(--danger)"><i class="fas fa-exclamation-circle"></i> Low stock</small><?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($p['cat_name'] ?? '—') ?></td>
                                <td><?= formatPrice($p['price']) ?></td>
                                <td><?= $p['sale_price'] ? formatPrice($p['sale_price']) : '—' ?></td>
                                <td>
                                    <span style="color:<?= $p['stock'] <= 5 ? 'var(--danger)' : 'var(--success)' ?>;font-weight:700">
                                        <?= $p['stock'] ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="products.php?toggle=<?= $p['id'] ?>&<?= http_build_query($_GET) ?>"
                                       class="badge badge-<?= $p['status'] ?>"
                                       style="text-decoration:none;cursor:pointer"
                                       title="Click to toggle">
                                        <?= ucfirst($p['status']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn-warning btn-sm"><i class="fas fa-edit"></i></a>
                                        <a href="products.php?delete=<?= $p['id'] ?>"
                                           class="btn-danger btn-sm"
                                           onclick="return confirm('Delete product \'<?= addslashes($p['name']) ?>\'? This cannot be undone.')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--gray-400)">
                                <i class="fas fa-box-open" style="font-size:2rem;display:block;margin-bottom:8px"></i>
                                No products found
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
