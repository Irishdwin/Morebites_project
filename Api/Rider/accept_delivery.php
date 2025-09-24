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
    $riderID = isset($input['riderID']) ? (int)$input['riderID'] : 0;
    $acceptedTime = isset($input['acceptedTime']) ? $input['acceptedTime'] : date('Y-m-d H:i:s');
    
    // Validate and format datetime
    if ($acceptedTime) {
        // Convert ISO format to MySQL format if needed
        if (strpos($acceptedTime, 'T') !== false) {
            $acceptedTime = date('Y-m-d H:i:s', strtotime($acceptedTime));
        }
        // Ensure it's a valid datetime
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $acceptedTime)) {
            $acceptedTime = date('Y-m-d H:i:s');
        }
    }
    
    if ($orderID <= 0) {
        throw new Exception('Valid Order ID is required');
    }
    
    if ($riderID <= 0) {
        throw new Exception('Valid Rider ID is required');
    }
    
    // Check if order exists and is ready for delivery
    $checkSql = "SELECT OrderID, StatusID FROM orders WHERE OrderID = ? LIMIT 1";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$orderID]);
    $order = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    if ($order['StatusID'] != 3) { // StatusID 3 = Ready
        throw new Exception('Order must be ready before accepting delivery');
    }
    
    // Check if rider exists and is available
    $riderSql = "SELECT UserID, FullName FROM users WHERE UserID = ? AND RoleID = 3 LIMIT 1";
    $riderStmt = $pdo->prepare($riderSql);
    $riderStmt->execute([$riderID]);
    $rider = $riderStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$rider) {
        throw new Exception('Rider not found or not available');
    }
    
    // Check if order is already assigned
    $assignedSql = "SELECT OrderID FROM delivery_assignments WHERE OrderID = ? AND (Status = 'assigned' OR Status = 'accepted' OR Status = 'picked_up') LIMIT 1";
    $assignedStmt = $pdo->prepare($assignedSql);
    $assignedStmt->execute([$orderID]);
    $assigned = $assignedStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($assigned) {
        throw new Exception('Order is already assigned to another rider');
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Update order status to out for delivery
        $updateSql = "UPDATE orders SET StatusID = 4 WHERE OrderID = ?";
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute([$orderID]);
        
        // Insert delivery assignment record
        $insertSql = "INSERT INTO delivery_assignments (OrderID, RiderID, AssignedAt, Status) 
                      VALUES (?, ?, ?, 'accepted')";
        $insertStmt = $pdo->prepare($insertSql);
        $insertStmt->execute([$orderID, $riderID, $acceptedTime]);
        
        // Commit transaction
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Delivery accepted successfully',
            'data' => [
                'orderID' => $orderID,
                'riderID' => $riderID,
                'riderName' => $rider['FullName'],
                'acceptedTime' => $acceptedTime,
                'status' => 'accepted'
            ]
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Accept Delivery Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
