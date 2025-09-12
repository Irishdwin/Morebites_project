<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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
    
    // Get query parameters
    $status_id = isset($_GET['status_id']) ? (int)$_GET['status_id'] : null;
    $rider_id = isset($_GET['rider_id']) ? (int)$_GET['rider_id'] : null;
    $available_only = isset($_GET['available_only']) ? $_GET['available_only'] === 'true' : false;
    
    // Build query for delivery orders
    $sql = "SELECT 
                d.DeliveryID,
                d.OrderID,
                d.RiderID,
                d.StatusID,
                d.Notes,
                s.StatusName,
                o.OrderDate,
                o.TotalAmount,
                c.FullName as CustomerName,
                c.Phone as CustomerPhone,
                c.Address as CustomerAddress,
                c.Email as CustomerEmail,
                r.FullName as RiderName,
                r.Phone as RiderPhone,
                p.Method as PaymentMethod
            FROM delivery d
            LEFT JOIN status s ON d.StatusID = s.StatusID
            LEFT JOIN orders o ON d.OrderID = o.OrderID
            LEFT JOIN customer c ON o.CustomerID = c.CustomerID
            LEFT JOIN users r ON d.RiderID = r.UserID
            LEFT JOIN payment p ON o.OrderID = p.OrderID
            WHERE 1=1";
    
    $params = [];
    
    if ($status_id) {
        $sql .= " AND d.StatusID = ?";
        $params[] = $status_id;
    }
    
    if ($rider_id) {
        $sql .= " AND d.RiderID = ?";
        $params[] = $rider_id;
    }
    
    if ($available_only) {
        $sql .= " AND (d.RiderID IS NULL OR d.RiderID = 0)";
    }
    
    $sql .= " ORDER BY o.OrderDate ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $delivery_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get order items for each delivery order
    foreach ($delivery_orders as &$order) {
        $items_sql = "SELECT 
                        op.Quantity,
                        op.Subtotal,
                        p.ProductName,
                        p.Price,
                        s.SizeName
                      FROM orderproduct op
                      JOIN product p ON op.ProductID = p.ProductID
                      LEFT JOIN sizes s ON p.SizeID = s.SizeID
                      WHERE op.OrderID = ?";
        
        $items_stmt = $pdo->prepare($items_sql);
        $items_stmt->execute([$order['OrderID']]);
        $order['items'] = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $response = [
        'success' => true,
        'data' => $delivery_orders,
        'message' => 'Delivery orders retrieved successfully'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error retrieving delivery orders: ' . $e->getMessage(),
        'data' => []
    ];
    echo json_encode($response);
}
?>
