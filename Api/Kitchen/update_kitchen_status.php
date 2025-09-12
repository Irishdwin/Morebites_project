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
    if (!isset($input['kitchen_id']) || !isset($input['status_id'])) {
        throw new Exception('Missing required fields: kitchen_id and status_id');
    }
    
    // Database connection
    require_once '../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Update kitchen status
        $kitchen_sql = "UPDATE kitchen SET StatusID = ?, ChefName = ? WHERE KitchenID = ?";
        $kitchen_stmt = $pdo->prepare($kitchen_sql);
        $kitchen_stmt->execute([
            $input['status_id'],
            $input['chef_name'] ?? 'Unknown Chef',
            $input['kitchen_id']
        ]);
        
        if ($kitchen_stmt->rowCount() === 0) {
            throw new Exception('Kitchen order not found');
        }
        
        // Get order ID for updating main order status
        $order_sql = "SELECT OrderID FROM kitchen WHERE KitchenID = ?";
        $order_stmt = $pdo->prepare($order_sql);
        $order_stmt->execute([$input['kitchen_id']]);
        $kitchen_order = $order_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$kitchen_order) {
            throw new Exception('Kitchen order not found');
        }
        
        $order_id = $kitchen_order['OrderID'];
        
        // Update main order status based on kitchen status
        $order_status_mapping = [
            1 => 1, // Pending -> Pending
            2 => 2, // Preparing -> Preparing
            3 => 3  // Ready -> Ready for Delivery
        ];
        
        if (isset($order_status_mapping[$input['status_id']])) {
            $main_order_sql = "UPDATE orders SET StatusID = ? WHERE OrderID = ?";
            $main_order_stmt = $pdo->prepare($main_order_sql);
            $main_order_stmt->execute([
                $order_status_mapping[$input['status_id']],
                $order_id
            ]);
        }
        
        // If order is ready, create delivery record
        if ($input['status_id'] == 3) { // Ready
            $delivery_sql = "INSERT INTO delivery (OrderID, StatusID, Notes) VALUES (?, 3, ?) 
                            ON DUPLICATE KEY UPDATE StatusID = 3, Notes = ?";
            $delivery_stmt = $pdo->prepare($delivery_sql);
            $delivery_stmt->execute([
                $order_id,
                'Order ready for delivery - ' . ($input['notes'] ?? ''),
                'Order ready for delivery - ' . ($input['notes'] ?? '')
            ]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        $response = [
            'success' => true,
            'message' => 'Kitchen status updated successfully',
            'data' => [
                'kitchen_id' => $input['kitchen_id'],
                'status_id' => $input['status_id'],
                'order_id' => $order_id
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
        'message' => 'Error updating kitchen status: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
