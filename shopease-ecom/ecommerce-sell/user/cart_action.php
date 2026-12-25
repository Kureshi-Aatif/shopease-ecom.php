<?php
require_once '../includes/auth_user.php';

$action     = $_POST['action'] ?? '';
$product_id = (int)($_POST['product_id'] ?? 0);
$quantity   = max(1, (int)($_POST['quantity'] ?? 1));
$redirect   = $_POST['redirect'] ?? 'cart.php';
$cart_id    = (int)($_POST['cart_id'] ?? 0);

// Sanitize redirect to only allow local paths
if (!preg_match('/^[a-zA-Z0-9_.\/\-?=&%]+$/', $redirect)) {
    $redirect = 'cart.php';
}

switch ($action) {
    case 'add':
        // Validate product
        $stmt = $conn->prepare("SELECT id, stock FROM products WHERE id = ? AND status = 'active'");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            setFlash('danger', 'Product not found.');
            break;
        }

        // Check if already in cart
        $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {
            $newQty = min($existing['quantity'] + $quantity, $product['stock']);
            $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $stmt->bind_param("ii", $newQty, $existing['id']);
            $stmt->execute();
            $stmt->close();
        } else {
            $qty = min($quantity, $product['stock']);
            $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $user_id, $product_id, $qty);
            $stmt->execute();
            $stmt->close();
        }
        setFlash('success', 'Product added to cart!');
        break;

    case 'update':
        if ($cart_id && $quantity > 0) {
            $stmt = $conn->prepare("SELECT c.id, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = ? AND c.user_id = ?");
            $stmt->bind_param("ii", $cart_id, $user_id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                $newQty = min($quantity, $row['stock']);
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param("iii", $newQty, $cart_id, $user_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        break;

    case 'remove':
        $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cart_id, $user_id);
        $stmt->execute();
        $stmt->close();
        setFlash('success', 'Item removed from cart.');
        break;

    case 'clear':
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        setFlash('success', 'Cart cleared.');
        break;
}

redirect(SITE_URL . '/user/' . $redirect);
