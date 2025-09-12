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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
    if (!isset($input['delivery_id']) || !isset($input['rider_id'])) {
        throw new Exception('Missing required fields: delivery_id and rider_id');
    }
    
    // Database connection
    require_once '../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Update delivery with rider assignment
        $delivery_sql = "UPDATE delivery SET RiderID = ?, StatusID = 4, Notes = ? WHERE DeliveryID = ?";
        $delivery_stmt = $pdo->prepare($delivery_sql);
        $delivery_stmt->execute([
            $input['rider_id'],
            $input['notes'] ?? 'Rider assigned - ' . date('Y-m-d H:i:s'),
            $input['delivery_id']
        ]);
        
        if ($delivery_stmt->rowCount() === 0) {
            throw new Exception('Delivery order not found');
        }
        
        // Get order ID for updating main order status
        $order_sql = "SELECT OrderID FROM delivery WHERE DeliveryID = ?";
        $order_stmt = $pdo->prepare($order_sql);
        $order_stmt->execute([$input['delivery_id']]);
        $delivery_order = $order_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$delivery_order) {
            throw new Exception('Delivery order not found');
        }
        
        $order_id = $delivery_order['OrderID'];
        
        // Update main order status to "Out for Delivery"
        $main_order_sql = "UPDATE orders SET StatusID = 4, RiderID = ? WHERE OrderID = ?";
        $main_order_stmt = $pdo->prepare($main_order_sql);
        $main_order_stmt->execute([
            $input['rider_id'],
            $order_id
        ]);
        
        // Commit transaction
        $pdo->commit();
        
        $response = [
            'success' => true,
            'message' => 'Rider assigned successfully',
            'data' => [
                'delivery_id' => $input['delivery_id'],
                'rider_id' => $input['rider_id'],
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
        'message' => 'Error assigning rider: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
