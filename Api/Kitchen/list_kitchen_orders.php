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
    
    // Build query for kitchen orders
    $sql = "SELECT 
                k.KitchenID,
                k.OrderID,
                k.StatusID,
                k.ChefName,
                s.StatusName,
                o.OrderDate,
                o.TotalAmount,
                c.FullName as CustomerName,
                c.Phone as CustomerPhone,
                c.Address as CustomerAddress
            FROM kitchen k
            LEFT JOIN status s ON k.StatusID = s.StatusID
            LEFT JOIN orders o ON k.OrderID = o.OrderID
            LEFT JOIN customer c ON o.CustomerID = c.CustomerID
            WHERE 1=1";
    
    $params = [];
    
    if ($status_id) {
        $sql .= " AND k.StatusID = ?";
        $params[] = $status_id;
    }
    
    $sql .= " ORDER BY o.OrderDate ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $kitchen_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get order items for each kitchen order
    foreach ($kitchen_orders as &$order) {
        $items_sql = "SELECT 
                        op.Quantity,
                        op.Subtotal,
                        p.ProductName,
                        p.Price,
                        s.SizeName,
                        c.CategoryName
                      FROM orderproduct op
                      JOIN product p ON op.ProductID = p.ProductID
                      LEFT JOIN sizes s ON p.SizeID = s.SizeID
                      LEFT JOIN category c ON p.CategoryID = c.CategoryID
                      WHERE op.OrderID = ?";
        
        $items_stmt = $pdo->prepare($items_sql);
        $items_stmt->execute([$order['OrderID']]);
        $order['items'] = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $response = [
        'success' => true,
        'data' => $kitchen_orders,
        'message' => 'Kitchen orders retrieved successfully'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error retrieving kitchen orders: ' . $e->getMessage(),
        'data' => []
    ];
    echo json_encode($response);
}
?>
