<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'Edit Product';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { setFlash('danger','Invalid product.'); redirect(SITE_URL.'/admin/products.php'); }

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) { setFlash('danger','Product not found.'); redirect(SITE_URL.'/admin/products.php'); }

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

    if (empty($name) || $price <= 0) {
        $error = 'Name and price are required.';
    } else {
        $imageName = $product['image'];

        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Invalid image format.';
            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                $error = 'Image must be under 2MB.';
            } else {
                $newName = 'prod_' . time() . '_' . mt_rand(100,999) . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . $newName)) {
                    // Delete old image
                    if ($imageName && file_exists(UPLOAD_DIR . $imageName)) unlink(UPLOAD_DIR . $imageName);
                    $imageName = $newName;
                } else {
                    $error = 'Failed to upload image.';
                }
            }
        }

        if (!$error) {
            $slug   = makeSlug($name);
            $catVal = $cat_id ?: null;
            $stmt   = $conn->prepare("UPDATE products SET category_id=?, name=?, slug=?, description=?, price=?, sale_price=?, stock=?, image=?, status=?, featured=? WHERE id=?");
            $stmt->bind_param("isssdsissii", $catVal, $name, $slug, $description, $price, $sale_price, $stock, $imageName, $status, $featured, $id);
            if ($stmt->execute()) {
                setFlash('success', "Product \"{$name}\" updated successfully!");
                redirect(SITE_URL . '/admin/products.php');
            } else {
                $error = 'Failed to update: ' . $conn->error;
            }
            $stmt->close();
        }
    }
    // Re-populate product for re-display on error
    $product = array_merge($product, $_POST);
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
                <span style="color:var(--dark)">Edit: <?= htmlspecialchars($product['name']) ?></span>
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
                                       value="<?= htmlspecialchars($product['name']) ?>">
                            </div>
                            <div class="form-group">
                                <label>Category</label>
                                <select name="category_id" class="form-control">
                                    <option value="">— Select Category —</option>
                                    <?php while ($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control" rows="5"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="form-section">
                            <h3><i class="fas fa-tag"></i> Pricing & Stock</h3>
                            <div class="form-grid-3">
                                <div class="form-group">
                                    <label>Regular Price (₹) <span class="req">*</span></label>
                                    <input type="number" name="price" class="form-control" required step="0.01" min="0"
                                           value="<?= $product['price'] ?>">
                                </div>
                                <div class="form-group">
                                    <label>Sale Price (₹)</label>
                                    <input type="number" name="sale_price" class="form-control" step="0.01" min="0"
                                           value="<?= $product['sale_price'] ?? '' ?>" placeholder="Optional">
                                </div>
                                <div class="form-group">
                                    <label>Stock Quantity <span class="req">*</span></label>
                                    <input type="number" name="stock" class="form-control" min="0" required
                                           value="<?= $product['stock'] ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="form-section">
                            <h3><i class="fas fa-image"></i> Product Image</h3>
                            <?php if ($product['image']): ?>
                            <div style="margin-bottom:12px">
                                <p style="font-size:.82rem;color:var(--gray-400);margin-bottom:6px">Current Image:</p>
                                <img id="previewImg"
                                     src="<?= SITE_URL.'/uploads/products/'.$product['image'] ?>"
                                     style="width:100%;border-radius:10px;border:2px solid var(--gray-200)">
                            </div>
                            <?php else: ?>
                                <div id="imgPreview" style="display:none;margin-bottom:12px">
                                    <img id="previewImg" src="" style="width:100%;border-radius:10px;border:2px solid var(--gray-200)">
                                </div>
                            <?php endif; ?>
                            <div class="form-group">
                                <label>Replace Image</label>
                                <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImg(this)">
                                <div class="form-hint">Leave empty to keep current image</div>
                            </div>
                        </div>

                        <div class="form-section">
                            <h3><i class="fas fa-cog"></i> Settings</h3>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="checkbox-label" style="gap:10px">
                                    <input type="checkbox" name="featured" value="1" <?= $product['featured'] ? 'checked' : '' ?>>
                                    <span>Mark as Featured</span>
                                </label>
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px">
                            <button type="submit" class="btn-primary btn-block">
                                <i class="fas fa-save"></i> Save Changes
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
            let img = document.getElementById('previewImg');
            if (!img) { img = document.createElement('img'); img.id='previewImg'; img.style='width:100%;border-radius:10px;border:2px solid var(--gray-200)'; input.parentElement.prepend(img); }
            img.src = e.target.result;
            const wrap = document.getElementById('imgPreview');
            if (wrap) wrap.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
