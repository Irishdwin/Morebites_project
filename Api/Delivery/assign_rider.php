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
    $statusID = isset($input['statusID']) ? (int)$input['statusID'] : 4; // Default to delivery status
    $status = isset($input['status']) ? trim($input['status']) : 'Out for Delivery';
    $assignedTime = isset($input['assignedTime']) ? $input['assignedTime'] : date('Y-m-d H:i:s');
    
    // Validate and format datetime
    if ($assignedTime) {
        // Convert ISO format to MySQL format if needed
        if (strpos($assignedTime, 'T') !== false) {
            $assignedTime = date('Y-m-d H:i:s', strtotime($assignedTime));
        }
        // Ensure it's a valid datetime
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $assignedTime)) {
            $assignedTime = date('Y-m-d H:i:s');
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
        throw new Exception('Order must be ready before assigning to rider');
    }
    
    // Check if rider exists and is available
    $riderSql = "SELECT UserID, FullName FROM users WHERE UserID = ? AND RoleID = 3 LIMIT 1";
    $riderStmt = $pdo->prepare($riderSql);
    $riderStmt->execute([$riderID]);
    $rider = $riderStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$rider) {
        throw new Exception('Rider not found or not available');
    }
    
    // Update order status to out for delivery
    $updateSql = "UPDATE orders SET StatusID = ? WHERE OrderID = ?";
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([$statusID, $orderID]);
    
    // Insert delivery assignment record
    $insertSql = "INSERT INTO delivery_assignments (OrderID, RiderID, AssignedAt, Status) 
                  VALUES (?, ?, ?, ?) 
                  ON DUPLICATE KEY UPDATE RiderID = VALUES(RiderID), AssignedAt = VALUES(AssignedAt), 
                  Status = VALUES(Status)";
    $insertStmt = $pdo->prepare($insertSql);
    $insertStmt->execute([$orderID, $riderID, $assignedTime, 'assigned']);
    
    echo json_encode([
        'success' => true,
        'message' => 'Rider assigned successfully',
        'data' => [
            'orderID' => $orderID,
            'riderID' => $riderID,
            'riderName' => $rider['FullName'],
            'status' => $status,
            'assignedTime' => $assignedTime
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Assign Rider Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>