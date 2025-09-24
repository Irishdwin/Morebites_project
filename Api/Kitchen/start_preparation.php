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
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed');
    }
    
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid input data');
    }
    
    $orderID = isset($input['orderID']) ? (int)$input['orderID'] : 0;
    $status = isset($input['status']) ? trim($input['status']) : 'Preparing';
    $startTime = isset($input['startTime']) ? $input['startTime'] : date('Y-m-d H:i:s');
    
    if ($orderID <= 0) {
        throw new Exception('Valid Order ID is required');
    }
    
    // Check if order exists and is in correct status
    $checkSql = "SELECT OrderID, StatusID FROM orders WHERE OrderID = ? LIMIT 1";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$orderID]);
    $order = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    // Update order status to preparing (StatusID = 2)
    $updateSql = "UPDATE orders SET StatusID = 2 WHERE OrderID = ?";
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([$orderID]);
    
    // Insert kitchen preparation record
    $insertSql = "INSERT INTO kitchen_preparation (OrderID, StartedAt, Status) VALUES (?, ?, ?) 
                  ON DUPLICATE KEY UPDATE StartedAt = VALUES(StartedAt), Status = VALUES(Status)";
    $insertStmt = $pdo->prepare($insertSql);
    $insertStmt->execute([$orderID, $startTime, 'preparing']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Order preparation started successfully',
        'data' => [
            'orderID' => $orderID,
            'status' => $status,
            'startTime' => $startTime
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Start Preparation Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
