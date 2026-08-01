<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if (!isLoggedIn()) {
    $response['message'] = 'Please login first';
    echo json_encode($response);
    exit;
}

$action = $_POST['action'] ?? '';
$userId = $_SESSION['user_id'];
$conn = getDBConnection();

switch ($action) {
    case 'add':
        $productId = intval($_POST['product_id'] ?? 0);
        $quantity = max(1, intval($_POST['quantity'] ?? 1));
        
        if (!$productId) {
            $response['message'] = 'Invalid product';
            break;
        }
        
        // Check if product exists and is active
        $checkStmt = $conn->prepare("SELECT id, stock_quantity FROM products WHERE id = ? AND status = 'active'");
        $checkStmt->bind_param('i', $productId);
        $checkStmt->execute();
        $product = $checkStmt->get_result()->fetch_assoc();
        
        if (!$product) {
            $response['message'] = 'Product not found';
            break;
        }
        
        if ($quantity > $product['stock_quantity']) {
            $response['message'] = 'Insufficient stock';
            break;
        }
        
        // Check if item already in cart
        $cartStmt = $conn->prepare("SELECT id, quantity FROM carts WHERE user_id = ? AND product_id = ?");
        $cartStmt->bind_param('ii', $userId, $productId);
        $cartStmt->execute();
        $existing = $cartStmt->get_result()->fetch_assoc();
        
        if ($existing) {
            // Update quantity
            $newQty = min($existing['quantity'] + $quantity, $product['stock_quantity']);
            $updateStmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE id = ?");
            $updateStmt->bind_param('ii', $newQty, $existing['id']);
            $updateStmt->execute();
        } else {
            // Insert new cart item
            $insertStmt = $conn->prepare("INSERT INTO carts (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $insertStmt->bind_param('iii', $userId, $productId, $quantity);
            $insertStmt->execute();
        }
        
        // Get updated cart count
        $countStmt = $conn->prepare("SELECT SUM(quantity) as count FROM carts WHERE user_id = ?");
        $countStmt->bind_param('i', $userId);
        $countStmt->execute();
        $cartCount = $countStmt->get_result()->fetch_assoc()['count'] ?? 0;
        
        $response['success'] = true;
        $response['message'] = 'Added to cart';
        $response['cartCount'] = $cartCount;
        break;
        
    case 'update':
        $cartId = intval($_POST['cart_id'] ?? 0);
        $quantity = max(1, intval($_POST['quantity'] ?? 1));
        
        $updateStmt = $conn->prepare("UPDATE carts SET quantity = ? WHERE id = ? AND user_id = ?");
        $updateStmt->bind_param('iii', $quantity, $cartId, $userId);
        
        if ($updateStmt->execute()) {
            $countStmt = $conn->prepare("SELECT SUM(quantity) as count FROM carts WHERE user_id = ?");
            $countStmt->bind_param('i', $userId);
            $countStmt->execute();
            $cartCount = $countStmt->get_result()->fetch_assoc()['count'] ?? 0;
            
            $response['success'] = true;
            $response['cartCount'] = $cartCount;
        }
        break;
        
    case 'remove':
        $cartId = intval($_POST['cart_id'] ?? 0);
        
        $removeStmt = $conn->prepare("DELETE FROM carts WHERE id = ? AND user_id = ?");
        $removeStmt->bind_param('ii', $cartId, $userId);
        
        if ($removeStmt->execute()) {
            $countStmt = $conn->prepare("SELECT SUM(quantity) as count FROM carts WHERE user_id = ?");
            $countStmt->bind_param('i', $userId);
            $countStmt->execute();
            $cartCount = $countStmt->get_result()->fetch_assoc()['count'] ?? 0;
            
            $response['success'] = true;
            $response['cartCount'] = $cartCount;
        }
        break;
        
    default:
        $response['message'] = 'Invalid action';
}

$conn->close();
echo json_encode($response);
?>
