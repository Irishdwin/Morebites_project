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

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    if (!isset($input['order_id']) || !isset($input['status_id'])) {
        throw new Exception('Missing required fields: order_id and status_id');
    }
    
    // Database connection
    require_once __DIR__ . '/../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Update order status
        $order_sql = "UPDATE orders SET StatusID = ?";
        $params = [$input['status_id']];
        
        // Add rider assignment if provided
        if (isset($input['rider_id'])) {
            $order_sql .= ", RiderID = ?";
            $params[] = $input['rider_id'];
        }
        
        $order_sql .= " WHERE OrderID = ?";
        $params[] = $input['order_id'];
        
        $order_stmt = $pdo->prepare($order_sql);
        $order_stmt->execute($params);
        
        if ($order_stmt->rowCount() === 0) {
            throw new Exception('Order not found');
        }
        
        // For now, just update the order status to avoid locking issues
        // Additional table updates can be added later if needed
        
        // Commit transaction
        $pdo->commit();
        
        $response = [
            'success' => true,
            'message' => 'Order status updated successfully',
            'data' => [
                'order_id' => $input['order_id'],
                'status_id' => $input['status_id']
            ]
        ];
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error updating order status: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
