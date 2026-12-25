<?php
require_once '../includes/auth_admin.php';
$pageTitle = 'Categories';
$error = '';

// Delete
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $did);
    $stmt->execute();
    $stmt->close();
    setFlash('success', 'Category deleted.');
    redirect(SITE_URL . '/admin/categories.php');
}

// Toggle
if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $conn->query("UPDATE categories SET status = IF(status='active','inactive','active') WHERE id=$tid");
    redirect(SITE_URL . '/admin/categories.php');
}

// Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid  = (int)($_POST['cat_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $slug = makeSlug($name);
    if (empty($name)) {
        $error = 'Category name is required.';
    } else {
        if ($cid) {
            $stmt = $conn->prepare("UPDATE categories SET name=?, slug=?, description=? WHERE id=?");
            $stmt->bind_param("sssi", $name, $slug, $desc, $cid);
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name, slug, description) VALUES (?,?,?)");
            $stmt->bind_param("sss", $name, $slug, $desc);
        }
        if ($stmt->execute()) {
            setFlash('success', 'Category saved.');
            redirect(SITE_URL . '/admin/categories.php');
        } else {
            $error = 'Failed: ' . $conn->error;
        }
        $stmt->close();
    }
}

$editCat = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $s   = $conn->prepare("SELECT * FROM categories WHERE id=?");
    $s->bind_param("i", $eid);
    $s->execute();
    $editCat = $s->get_result()->fetch_assoc();
    $s->close();
}

$cats = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) as product_count FROM categories c ORDER BY c.name");
?>
<?php include 'includes/header.php'; ?>
<div class="admin-layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="admin-main">
        <?php include 'includes/topbar.php'; ?>
        <div class="admin-content">

            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:24px">
                <!-- Form -->
                <div class="form-section">
                    <h3><?= $editCat ? '<i class="fas fa-edit"></i> Edit Category' : '<i class="fas fa-plus"></i> Add Category' ?></h3>
                    <form method="POST">
                        <input type="hidden" name="cat_id" value="<?= $editCat['id'] ?? 0 ?>">
                        <div class="form-group">
                            <label>Category Name <span class="req">*</span></label>
                            <input type="text" name="name" class="form-control" required
                                   value="<?= htmlspecialchars($editCat['name'] ?? $_POST['name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($editCat['description'] ?? '') ?></textarea>
                        </div>
                        <div style="display:flex;gap:8px">
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-save"></i> <?= $editCat ? 'Update' : 'Add Category' ?>
                            </button>
                            <?php if ($editCat): ?>
                                <a href="categories.php" class="btn-outline"><i class="fas fa-times"></i> Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- List -->
                <div class="card">
                    <div class="card-header"><span class="card-title"><i class="fas fa-tags"></i> All Categories</span></div>
                    <div style="overflow-x:auto">
                        <table class="data-table">
                            <thead><tr><th>#</th><th>Name</th><th>Slug</th><th>Products</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                            <?php $i=1; while ($c = $cats->fetch_assoc()): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
                                <td><code><?= htmlspecialchars($c['slug']) ?></code></td>
                                <td><?= $c['product_count'] ?></td>
                                <td>
                                    <a href="?toggle=<?= $c['id'] ?>" class="badge badge-<?= $c['status'] ?>" style="text-decoration:none">
                                        <?= ucfirst($c['status']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="?edit=<?= $c['id'] ?>" class="btn-warning btn-sm"><i class="fas fa-edit"></i></a>
                                        <a href="?delete=<?= $c['id'] ?>" class="btn-danger btn-sm"
                                           onclick="return confirm('Delete this category?')"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>
