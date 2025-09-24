<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, OPTIONS');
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
    
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
        throw new Exception('Method not allowed');
    }
    
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid input data');
    }
    
    $orderID = isset($input['order_id']) ? (int)$input['order_id'] : 0;
    $status = isset($input['status']) ? trim($input['status']) : '';
    $completedTime = isset($input['completed_time']) ? $input['completed_time'] : null;
    
    // Validate and format datetime
    if ($completedTime) {
        // Convert ISO format to MySQL format if needed
        if (strpos($completedTime, 'T') !== false) {
            $completedTime = date('Y-m-d H:i:s', strtotime($completedTime));
        }
        // Ensure it's a valid datetime
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $completedTime)) {
            $completedTime = date('Y-m-d H:i:s');
        }
    }
    
    if ($orderID <= 0) {
        throw new Exception('Valid Order ID is required');
    }
    
    if (empty($status)) {
        throw new Exception('Status is required');
    }
    
    // Validate status values
    $validStatuses = ['assigned', 'accepted', 'picked_up', 'delivered'];
    if (!in_array($status, $validStatuses)) {
        throw new Exception('Invalid status. Must be one of: ' . implode(', ', $validStatuses));
    }
    
    // Check if assignment exists
    $checkSql = "SELECT AssignmentID FROM delivery_assignments WHERE OrderID = ? LIMIT 1";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$orderID]);
    $assignment = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$assignment) {
        throw new Exception('Delivery assignment not found for this order');
    }
    
    // Update assignment status
    $updateSql = "UPDATE delivery_assignments SET Status = ?";
    $params = [$status];
    
    // Add completed time if status is delivered
    if ($status === 'delivered' && $completedTime) {
        $updateSql .= ", CompletedTime = ?";
        $params[] = $completedTime;
    }
    
    $updateSql .= " WHERE OrderID = ?";
    $params[] = $orderID;
    
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute($params);
    
    echo json_encode([
        'success' => true,
        'message' => 'Assignment status updated successfully',
        'data' => [
            'orderID' => $orderID,
            'status' => $status,
            'completedTime' => $completedTime
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Update Assignment Status Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
