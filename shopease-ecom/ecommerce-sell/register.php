<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) redirect('user/dashboard.php');

$error   = '';
$success = '';
$data    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['full_name'] = trim($_POST['full_name'] ?? '');
    $data['email']     = trim($_POST['email'] ?? '');
    $data['phone']     = trim($_POST['phone'] ?? '');
    $data['password']  = $_POST['password'] ?? '';
    $data['confirm']   = $_POST['confirm_password'] ?? '';
    $captcha           = strtoupper(trim($_POST['captcha'] ?? ''));

    // Validate
    if (empty($data['full_name']) || empty($data['email']) || empty($data['password'])) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($data['password']) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($data['password'] !== $data['confirm']) {
        $error = 'Passwords do not match.';
    } elseif (empty($_SESSION['captcha']) || $captcha !== $_SESSION['captcha']) {
        $error = 'Invalid CAPTCHA. Please try again.';
        unset($_SESSION['captcha']);
    } else {
        unset($_SESSION['captcha']);

        // Check duplicate email
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $data['email']);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'This email is already registered. Please login.';
            $stmt->close();
        } else {
            $stmt->close();
            $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt   = $conn->prepare("INSERT INTO users (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $data['full_name'], $data['email'], $data['phone'], $hashed);

            if ($stmt->execute()) {
                $success = 'Account created successfully! You can now login.';
                $data    = []; // clear form
            } else {
                $error = 'Registration failed. Please try again.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">

<div class="auth-wrapper">
    <!-- Left panel -->
    <div class="auth-left">
        <div class="auth-brand">
            <i class="fas fa-shopping-bag"></i>
            <h1><?= SITE_NAME ?></h1>
            <p>Join thousands of happy shoppers</p>
        </div>
        <ul class="auth-features">
            <li><i class="fas fa-check-circle"></i> Free Registration</li>
            <li><i class="fas fa-check-circle"></i> Exclusive Deals</li>
            <li><i class="fas fa-check-circle"></i> Track Your Orders</li>
            <li><i class="fas fa-check-circle"></i> Easy Returns</li>
        </ul>
    </div>

    <!-- Right panel -->
    <div class="auth-right">
        <div class="auth-card">
            <h2>Create Account</h2>
            <p class="auth-sub">Fill in the details below to register</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    <a href="login.php" style="font-weight:600;margin-left:6px">Login Now →</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" autocomplete="off">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name <span class="req">*</span></label>
                        <input type="text" name="full_name" class="form-control"
                               placeholder="Your full name"
                               value="<?= htmlspecialchars($data['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="tel" name="phone" class="form-control"
                               placeholder="10-digit mobile number"
                               value="<?= htmlspecialchars($data['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address <span class="req">*</span></label>
                    <input type="email" name="email" class="form-control"
                           placeholder="Enter your email"
                           value="<?= htmlspecialchars($data['email'] ?? '') ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password <span class="req">*</span></label>
                        <div class="input-eye">
                            <input type="password" name="password" id="pw1" class="form-control"
                                   placeholder="Min 6 characters" required>
                            <i class="fas fa-eye toggle-eye" onclick="togglePw('pw1',this)"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Confirm Password <span class="req">*</span></label>
                        <div class="input-eye">
                            <input type="password" name="confirm_password" id="pw2" class="form-control"
                                   placeholder="Re-enter password" required>
                            <i class="fas fa-eye toggle-eye" onclick="togglePw('pw2',this)"></i>
                        </div>
                    </div>
                </div>

                <!-- Password strength bar -->
                <div class="pw-strength-wrap">
                    <div class="pw-strength-bar" id="pwStrengthBar"></div>
                </div>
                <small id="pwStrengthText" class="pw-strength-text"></small>

                <div class="form-group mt-2">
                    <label><i class="fas fa-shield-alt"></i> CAPTCHA Verification <span class="req">*</span></label>
                    <div class="captcha-row">
                        <img src="captcha.php" alt="CAPTCHA" id="captchaImg" class="captcha-img">
                        <button type="button" class="btn-refresh" onclick="refreshCaptcha()" title="Refresh">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                    <input type="text" name="captcha" class="form-control mt-2"
                           placeholder="Enter the characters shown above" maxlength="5" required autocomplete="off">
                </div>

                <div class="form-group terms-check">
                    <label class="checkbox-label">
                        <input type="checkbox" required>
                        I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                    </label>
                </div>

                <button type="submit" class="btn-primary btn-block">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>

            <div class="auth-divider">Already have an account?</div>
            <a href="login.php" class="btn-outline btn-block"><i class="fas fa-sign-in-alt"></i> Sign In</a>
        </div>
    </div>
</div>

<script>
function refreshCaptcha() {
    document.getElementById('captchaImg').src = 'captcha.php?t=' + Date.now();
}

function togglePw(id, icon) {
    const f = document.getElementById(id);
    if (f.type === 'password') {
        f.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        f.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

document.getElementById('pw1').addEventListener('input', function () {
    const val = this.value;
    const bar = document.getElementById('pwStrengthBar');
    const txt = document.getElementById('pwStrengthText');
    let strength = 0;
    if (val.length >= 6) strength++;
    if (val.length >= 10) strength++;
    if (/[A-Z]/.test(val)) strength++;
    if (/[0-9]/.test(val)) strength++;
    if (/[^A-Za-z0-9]/.test(val)) strength++;
    const levels = ['', 'Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
    const colors = ['', '#e74c3c', '#e67e22', '#f1c40f', '#2ecc71', '#27ae60'];
    bar.style.width = (strength * 20) + '%';
    bar.style.background = colors[strength] || '#ddd';
    txt.textContent = levels[strength] || '';
    txt.style.color = colors[strength] || '#999';
});
</script>
<script src="assets/js/main.js"></script>
</body>
</html>
