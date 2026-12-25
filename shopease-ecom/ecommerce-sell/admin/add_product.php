<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'Add Product';
$error = '';

$categories = $conn->query("SELECT * FROM categories WHERE status='active' ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $cat_id      = (int)($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $sale_price  = $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
    $stock       = (int)($_POST['stock'] ?? 0);
    $status      = $_POST['status'] ?? 'active';
    $featured    = isset($_POST['featured']) ? 1 : 0;
    $slug        = makeSlug($name);

    if (empty($name) || $price <= 0) {
        $error = 'Product name and price are required.';
    } else {
        // Check slug uniqueness
        $check = $conn->prepare("SELECT id FROM products WHERE slug = ?");
        $check->bind_param("s", $slug);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) $slug .= '-' . time();
        $check->close();

        // Handle image upload
        $imageName = null;
        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Invalid image format. Allowed: jpg, jpeg, png, gif, webp';
            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                $error = 'Image size must be under 2MB.';
            } else {
                $imageName = 'prod_' . time() . '_' . mt_rand(100,999) . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . $imageName)) {
                    $error = 'Failed to upload image. Check folder permissions.';
                    $imageName = null;
                }
            }
        }

        if (!$error) {
            $stmt = $conn->prepare("INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, image, status, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $catVal = $cat_id ?: null;
            $stmt->bind_param("issssdissi", $catVal, $name, $slug, $description, $price, $sale_price, $stock, $imageName, $status, $featured);
            if ($stmt->execute()) {
                setFlash('success', "Product \"{$name}\" added successfully!");
                redirect(SITE_URL . '/admin/products.php');
            } else {
                $error = 'Failed to add product: ' . $conn->error;
            }
            $stmt->close();
        }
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
                <a href="products.php">Products</a> <span>/</span>
                <span style="color:var(--dark)">Add Product</span>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px">
                    <div>
                        <div class="form-section">
                            <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                            <div class="form-group">
                                <label>Product Name <span class="req">*</span></label>
                                <input type="text" name="name" class="form-control" required
                                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" placeholder="Enter product name">
                            </div>
                            <div class="form-group">
                                <label>Category</label>
                                <select name="category_id" class="form-control">
                                    <option value="">— Select Category —</option>
                                    <?php while ($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($_POST['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control" rows="5" placeholder="Product description..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="form-section">
                            <h3><i class="fas fa-tag"></i> Pricing & Stock</h3>
                            <div class="form-grid-3">
                                <div class="form-group">
                                    <label>Regular Price (₹) <span class="req">*</span></label>
                                    <input type="number" name="price" class="form-control" required step="0.01" min="0"
                                           value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label>Sale Price (₹)</label>
                                    <input type="number" name="sale_price" class="form-control" step="0.01" min="0"
                                           value="<?= htmlspecialchars($_POST['sale_price'] ?? '') ?>" placeholder="Optional">
                                    <div class="form-hint">Leave empty if no sale</div>
                                </div>
                                <div class="form-group">
                                    <label>Stock Quantity <span class="req">*</span></label>
                                    <input type="number" name="stock" class="form-control" min="0" required
                                           value="<?= htmlspecialchars($_POST['stock'] ?? '0') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="form-section">
                            <h3><i class="fas fa-image"></i> Product Image</h3>
                            <div class="form-group">
                                <label>Upload Image</label>
                                <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImg(this)">
                                <div class="form-hint">Max 2MB. JPG, PNG, GIF, WEBP</div>
                            </div>
                            <div id="imgPreview" style="display:none;margin-top:10px">
                                <img id="previewImg" src="" style="width:100%;border-radius:10px;border:2px solid var(--gray-200)">
                            </div>
                        </div>

                        <div class="form-section">
                            <h3><i class="fas fa-cog"></i> Settings</h3>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="active" <?= ($_POST['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= ($_POST['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="checkbox-label" style="gap:10px">
                                    <input type="checkbox" name="featured" value="1" <?= isset($_POST['featured']) ? 'checked' : '' ?>>
                                    <span>Mark as Featured Product</span>
                                </label>
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px">
                            <button type="submit" class="btn-primary btn-block">
                                <i class="fas fa-plus"></i> Add Product
                            </button>
                            <a href="products.php" class="btn-outline btn-block">
                                <i class="fas fa-arrow-left"></i> Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>

<script>
function previewImg(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('imgPreview').style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
