<?php
// Include at top of every user page
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "/login.php");
    exit();
}
$user_id = $_SESSION['user_id'];
// Refresh user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND status = 'active' LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$currentUser = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$currentUser) {
    session_destroy();
    header("Location: " . SITE_URL . "/login.php");
    exit();
}
$cartCount = getCartCount($conn, $user_id);
