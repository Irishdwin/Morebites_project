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
    require_once '../login_signup/db.php';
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
        
        // Update kitchen status if order is being prepared
        if ($input['status_id'] == 2) { // Preparing status
            $kitchen_sql = "UPDATE kitchen SET StatusID = ?, ChefName = ? WHERE OrderID = ?";
            $kitchen_stmt = $pdo->prepare($kitchen_sql);
            $kitchen_stmt->execute([
                $input['status_id'],
                $input['chef_name'] ?? 'Assigned Chef',
                $input['order_id']
            ]);
        }
        
        // Update delivery status if order is ready for delivery
        if ($input['status_id'] == 3) { // Ready for delivery
            $delivery_sql = "INSERT INTO delivery (OrderID, StatusID, Notes) VALUES (?, ?, ?) 
                            ON DUPLICATE KEY UPDATE StatusID = ?, Notes = ?";
            $delivery_stmt = $pdo->prepare($delivery_sql);
            $delivery_stmt->execute([
                $input['order_id'],
                $input['status_id'],
                $input['notes'] ?? 'Order ready for delivery',
                $input['status_id'],
                $input['notes'] ?? 'Order ready for delivery'
            ]);
        }
        
        // Update delivery status if order is out for delivery
        if ($input['status_id'] == 4) { // Out for delivery
            $delivery_sql = "UPDATE delivery SET StatusID = ?, Notes = ? WHERE OrderID = ?";
            $delivery_stmt = $pdo->prepare($delivery_sql);
            $delivery_stmt->execute([
                $input['status_id'],
                $input['notes'] ?? 'Order out for delivery',
                $input['order_id']
            ]);
        }
        
        // Update delivery status if order is delivered
        if ($input['status_id'] == 5) { // Delivered
            $delivery_sql = "UPDATE delivery SET StatusID = ?, Notes = ? WHERE OrderID = ?";
            $delivery_stmt = $pdo->prepare($delivery_sql);
            $delivery_stmt->execute([
                $input['status_id'],
                $input['notes'] ?? 'Order delivered successfully',
                $input['order_id']
            ]);
        }
        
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
