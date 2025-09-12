<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Database connection
    require_once '../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    $orderId = $input['OrderID'] ?? null;
    $paymentMethod = $input['PaymentMethod'] ?? null;
    $amount = $input['Amount'] ?? null;
    $paymentReference = $input['PaymentReference'] ?? null;
    
    if (!$orderId || !$paymentMethod || !$amount) {
        throw new Exception('Order ID, payment method, and amount are required');
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Update payment record
        $paymentSql = "UPDATE payment 
                       SET PaymentMethod = ?, 
                           PaymentStatus = 'Completed', 
                           PaymentDate = NOW(),
                           PaymentReference = ?
                       WHERE OrderID = ?";
        $paymentStmt = $pdo->prepare($paymentSql);
        $paymentStmt->execute([$paymentMethod, $paymentReference, $orderId]);
        
        // Update order status to confirmed
        $orderSql = "UPDATE orders SET StatusID = 1 WHERE OrderID = ?";
        $orderStmt = $pdo->prepare($orderSql);
        $orderStmt->execute([$orderId]);
        
        // Commit transaction
        $pdo->commit();
        
        $response = [
            'success' => true,
            'message' => 'Payment processed successfully',
            'data' => [
                'OrderID' => $orderId,
                'PaymentMethod' => $paymentMethod,
                'Amount' => $amount,
                'Status' => 'Completed'
            ]
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error processing payment: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
