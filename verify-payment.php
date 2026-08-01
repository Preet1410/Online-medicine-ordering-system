<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

$response = ['success' => false];

if (!isLoggedIn()) {
    echo json_encode($response);
    exit;
}

$orderId = intval($_POST['order_id'] ?? 0);
$paymentId = sanitize($_POST['payment_id'] ?? '');
$userId = $_SESSION['user_id'];

if (!$orderId || empty($paymentId)) {
    echo json_encode($response);
    exit;
}

$conn = getDBConnection();

// Verify order belongs to user
$checkStmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
$checkStmt->bind_param('ii', $orderId, $userId);
$checkStmt->execute();

if ($checkStmt->get_result()->num_rows === 0) {
    $conn->close();
    echo json_encode($response);
    exit;
}

// Update order as paid
$updateStmt = $conn->prepare("UPDATE orders SET payment_status = 'paid', payment_transaction_id = ?, status = 'processing' WHERE id = ?");
$updateStmt->bind_param('si', $paymentId, $orderId);

if ($updateStmt->execute()) {
    $response['success'] = true;
    logActivity($userId, null, 'payment_complete', "Payment completed for order $orderId");
}

$conn->close();
echo json_encode($response);
?>
