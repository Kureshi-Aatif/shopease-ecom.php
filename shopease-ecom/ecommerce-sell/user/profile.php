<?php
require_once '../includes/auth_user.php';
$pageTitle = 'My Profile — ' . SITE_NAME;

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $address   = trim($_POST['address'] ?? '');
        $city      = trim($_POST['city'] ?? '');
        $state     = trim($_POST['state'] ?? '');
        $pincode   = trim($_POST['pincode'] ?? '');

        if (empty($full_name)) {
            $error = 'Full name is required.';
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name=?, phone=?, address=?, city=?, state=?, pincode=? WHERE id=?");
            $stmt->bind_param("ssssssi", $full_name, $phone, $address, $city, $state, $pincode, $user_id);
            if ($stmt->execute()) {
                $_SESSION['user_name'] = $full_name;
                setFlash('success', 'Profile updated successfully!');
                redirect(SITE_URL . '/user/profile.php');
            } else {
                $error = 'Failed to update profile.';
            }
            $stmt->close();
        }
    } elseif ($action === 'change_password') {
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $currentUser['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt   = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->bind_param("si", $hashed, $user_id);
            if ($stmt->execute()) {
                setFlash('success', 'Password changed successfully!');
                redirect(SITE_URL . '/user/profile.php');
            } else {
                $error = 'Failed to change password.';
            }
            $stmt->close();
        }
    }
}

// Refresh
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$currentUser = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<div class="container" style="padding:24px 0 40px">
    <div class="breadcrumb">
        <a href="dashboard.php">Home</a> <span>/</span>
        <span style="color:var(--dark)">My Profile</span>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-top:20px">
        <!-- Profile Update -->
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar"><i class="fas fa-user"></i></div>
                <div class="profile-info">
                    <h2><?= htmlspecialchars($currentUser['full_name']) ?></h2>
                    <p><?= htmlspecialchars($currentUser['email']) ?></p>
                    <span class="badge badge-<?= $currentUser['status'] ?>"><?= ucfirst($currentUser['status']) ?></span>
                </div>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($currentUser['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email (read-only)</label>
                    <input type="email" class="form-control" value="<?= htmlspecialchars($currentUser['email']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($currentUser['address'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($currentUser['city'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($currentUser['state'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Pincode</label>
                    <input type="text" name="pincode" class="form-control" maxlength="10" value="<?= htmlspecialchars($currentUser['pincode'] ?? '') ?>">
                </div>
                <button type="submit" class="btn-primary btn-block"><i class="fas fa-save"></i> Update Profile</button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="profile-card">
            <h2 style="font-size:1.3rem;font-weight:800;margin-bottom:20px"><i class="fas fa-lock"></i> Change Password</h2>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label>Current Password</label>
                    <div class="input-eye">
                        <input type="password" name="current_password" id="cp1" class="form-control" required>
                        <i class="fas fa-eye toggle-eye" onclick="tgl('cp1',this)"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <div class="input-eye">
                        <input type="password" name="new_password" id="cp2" class="form-control" required minlength="6">
                        <i class="fas fa-eye toggle-eye" onclick="tgl('cp2',this)"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <div class="input-eye">
                        <input type="password" name="confirm_password" id="cp3" class="form-control" required>
                        <i class="fas fa-eye toggle-eye" onclick="tgl('cp3',this)"></i>
                    </div>
                </div>
                <button type="submit" class="btn-primary btn-block"><i class="fas fa-key"></i> Change Password</button>
            </form>

            <!-- Account info -->
            <div style="margin-top:28px;padding:18px;background:var(--gray-100);border-radius:var(--radius)">
                <h4 style="font-size:.95rem;font-weight:700;margin-bottom:12px;color:var(--dark)">Account Info</h4>
                <div style="display:flex;flex-direction:column;gap:8px;font-size:.88rem;color:var(--gray-600)">
                    <span><i class="fas fa-calendar"></i> Member since: <?= date('d M Y', strtotime($currentUser['created_at'])) ?></span>
                    <span><i class="fas fa-envelope"></i> <?= htmlspecialchars($currentUser['email']) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function tgl(id, icon) {
    const f = document.getElementById(id);
    f.type = f.type === 'password' ? 'text' : 'password';
    icon.classList.toggle('fa-eye');
    icon.classList.toggle('fa-eye-slash');
}
</script>

<?php include '../includes/footer.php'; ?>
