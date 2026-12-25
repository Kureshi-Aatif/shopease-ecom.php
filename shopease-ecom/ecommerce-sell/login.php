<?php
session_start();
require_once 'config/db.php';

// Already logged in?
if (isset($_SESSION['user_id'])) redirect('user/dashboard.php');
if (isset($_SESSION['admin_id'])) redirect('admin/dashboard.php');

$error   = '';
$success = '';
$mode    = $_GET['mode'] ?? 'user'; // 'user' or 'admin'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode     = $_POST['mode'] ?? 'user';
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $captcha  = strtoupper(trim($_POST['captcha'] ?? ''));

    // CAPTCHA check
    if (empty($_SESSION['captcha']) || $captcha !== $_SESSION['captcha']) {
        $error = 'Invalid CAPTCHA. Please try again.';
        unset($_SESSION['captcha']);
    } elseif (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
    } else {
        unset($_SESSION['captcha']);

        if ($mode === 'admin') {
            // Admin login
            $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin  = $result->fetch_assoc();
            $stmt->close();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_role'] = $admin['role'];
                redirect('admin/dashboard.php');
            } else {
                $error = 'Invalid admin credentials.';
            }
        } else {
            // User login
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user   = $result->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'banned') {
                    $error = 'Your account has been banned. Contact support.';
                } elseif ($user['status'] === 'inactive') {
                    $error = 'Your account is inactive. Contact support.';
                } else {
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email']= $user['email'];
                    redirect('user/dashboard.php');
                }
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= SITE_NAME ?></title>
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
            <p>Your one-stop shop for everything you need</p>
        </div>
        <ul class="auth-features">
            <li><i class="fas fa-check-circle"></i> 10,000+ Products</li>
            <li><i class="fas fa-check-circle"></i> Secure Checkout</li>
            <li><i class="fas fa-check-circle"></i> Fast Delivery</li>
            <li><i class="fas fa-check-circle"></i> 24/7 Support</li>
        </ul>
    </div>

    <!-- Right panel: form -->
    <div class="auth-right">
        <div class="auth-card">
            <h2>Welcome Back</h2>
            <p class="auth-sub">Sign in to your account</p>

            <!-- Toggle -->
            <div class="login-toggle">
                <button type="button" class="toggle-btn <?= $mode === 'user' ? 'active' : '' ?>" onclick="switchMode('user')">
                    <i class="fas fa-user"></i> User Login
                </button>
                <button type="button" class="toggle-btn <?= $mode === 'admin' ? 'active' : '' ?>" onclick="switchMode('admin')">
                    <i class="fas fa-user-shield"></i> Admin Login
                </button>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm" autocomplete="off">
                <input type="hidden" name="mode" id="modeInput" value="<?= htmlspecialchars($mode) ?>">

                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="Enter your email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password</label>
                    <div class="input-eye">
                        <input type="password" name="password" id="passwordField" class="form-control" placeholder="Enter your password" required>
                        <i class="fas fa-eye toggle-eye" onclick="togglePassword()"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-shield-alt"></i> CAPTCHA Verification</label>
                    <div class="captcha-row">
                        <img src="captcha.php" alt="CAPTCHA" id="captchaImg" class="captcha-img">
                        <button type="button" class="btn-refresh" onclick="refreshCaptcha()" title="Refresh CAPTCHA">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                    <input type="text" name="captcha" class="form-control mt-2" placeholder="Enter CAPTCHA above" maxlength="5" required autocomplete="off">
                </div>

                <button type="submit" class="btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div id="userLinks" style="<?= $mode === 'admin' ? 'display:none' : '' ?>">
                <div class="auth-divider">Don't have an account?</div>
                <a href="register.php" class="btn-outline btn-block"><i class="fas fa-user-plus"></i> Create Account</a>
            </div>
        </div>
    </div>
</div>

<script>
function switchMode(m) {
    document.getElementById('modeInput').value = m;
    document.querySelectorAll('.toggle-btn').forEach(b => b.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.getElementById('userLinks').style.display = (m === 'user') ? 'block' : 'none';
}

function refreshCaptcha() {
    document.getElementById('captchaImg').src = 'captcha.php?t=' + Date.now();
}

function togglePassword() {
    const f = document.getElementById('passwordField');
    const icon = document.querySelector('.toggle-eye');
    if (f.type === 'password') {
        f.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        f.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
<script src="assets/js/main.js"></script>
</body>
</html>
