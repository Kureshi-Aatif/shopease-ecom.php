<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecommerce_db');

define('SITE_NAME', 'ShopEase');
define('SITE_URL', 'http://localhost/ecommerce');
define('UPLOAD_DIR', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', SITE_URL . '/uploads/products/');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("<div style='text-align:center;padding:50px;font-family:Arial'>
        <h2 style='color:red'>Database Connection Failed</h2>
        <p>" . htmlspecialchars($conn->connect_error) . "</p>
        <p>Please check your database configuration in <code>config/db.php</code></p>
    </div>");
}

$conn->set_charset("utf8mb4");

// Helper: sanitize input
function sanitize($conn, $data) {
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}

// Helper: redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Helper: flash message
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Helper: format price
function formatPrice($price) {
    return '₹' . number_format($price, 2);
}

// Helper: generate slug
function makeSlug($text) {
    return strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($text)));
}

// Helper: cart count
function getCartCount($conn, $user_id) {
    $res = $conn->query("SELECT SUM(quantity) as total FROM cart WHERE user_id = $user_id");
    $row = $res->fetch_assoc();
    return $row['total'] ?? 0;
}
