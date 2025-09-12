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
    $customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : null;
    $rider_id = isset($_GET['rider_id']) ? (int)$_GET['rider_id'] : null;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
    
    // Build query
    $sql = "SELECT 
                o.OrderID,
                o.OrderDate,
                o.TotalAmount,
                o.StatusID,
                s.StatusName,
                c.FullName as CustomerName,
                c.Phone as CustomerPhone,
                c.Address as CustomerAddress,
                c.Email as CustomerEmail,
                r.ContactNumber as RiderPhone,
                p.Method as PaymentMethod,
                p.PaymentDate
            FROM orders o
            LEFT JOIN status s ON o.StatusID = s.StatusID
            LEFT JOIN customer c ON o.CustomerID = c.CustomerID
            LEFT JOIN rider r ON o.RiderID = r.RiderID
            LEFT JOIN payment p ON o.OrderID = p.OrderID
            WHERE 1=1";
    
    $params = [];
    
    if ($status_id) {
        $sql .= " AND o.StatusID = ?";
        $params[] = $status_id;
    }
    
    if ($customer_id) {
        $sql .= " AND o.CustomerID = ?";
        $params[] = $customer_id;
    }
    
    if ($rider_id) {
        $sql .= " AND o.RiderID = ?";
        $params[] = $rider_id;
    }
    
    $sql .= " ORDER BY o.OrderDate DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . (int)$limit;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get order items for each order
    foreach ($orders as &$order) {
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
        'data' => $orders,
        'message' => 'Orders retrieved successfully'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error retrieving orders: ' . $e->getMessage(),
        'data' => []
    ];
    echo json_encode($response);
}
?>
