<?php
// Include at top of every admin page
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: " . SITE_URL . "/login.php?mode=admin");
    exit();
}
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM admins WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$currentAdmin = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$currentAdmin) {
    session_destroy();
    header("Location: " . SITE_URL . "/login.php?mode=admin");
    exit();
}
