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
    require_once __DIR__ . '/../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Get query parameters
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'ready'; // ready, assigned, completed
    
    if ($status_filter === 'ready') {
        // Get orders that are ready for delivery (StatusID = 3)
        $sql = "SELECT 
                    o.OrderID,
                    o.OrderDate,
                    o.TotalAmount,
                    o.StatusID,
                    c.FullName as CustomerName,
                    c.Phone as CustomerPhone,
                    c.Address as CustomerAddress,
                    c.Email as CustomerEmail,
                    s.StatusName,
                    p.Method as PaymentMethod,
                    da.RiderID,
                    da.AssignedAt,
                    da.Status as AssignmentStatus,
                    r.FullName as RiderName,
                    r.Email as RiderEmail,
                    GROUP_CONCAT(
                        CONCAT(oi.Quantity, 'x ', pr.ProductName)
                        SEPARATOR ', '
                    ) as OrderItems
                FROM orders o
                LEFT JOIN customer c ON o.CustomerID = c.CustomerID
                LEFT JOIN status s ON o.StatusID = s.StatusID
                LEFT JOIN payment p ON o.OrderID = p.OrderID
                LEFT JOIN delivery_assignments da ON o.OrderID = da.OrderID
                LEFT JOIN users r ON da.RiderID = r.UserID
                LEFT JOIN orderproduct oi ON o.OrderID = oi.OrderID
                LEFT JOIN product pr ON oi.ProductID = pr.ProductID
                WHERE o.StatusID = 3  -- StatusID 3 = Ready
                GROUP BY o.OrderID
                ORDER BY o.OrderDate ASC";
        
        $params = [];
        
    } elseif ($status_filter === 'assigned') {
        // Get orders that are assigned to riders (StatusID = 4)
        $sql = "SELECT 
                    o.OrderID,
                    o.OrderDate,
                    o.TotalAmount,
                    o.StatusID,
                    c.FullName as CustomerName,
                    c.Phone as CustomerPhone,
                    c.Address as CustomerAddress,
                    c.Email as CustomerEmail,
                    s.StatusName,
                    p.Method as PaymentMethod,
                    da.RiderID,
                    da.AssignedAt,
                    da.Status as AssignmentStatus,
                    r.FullName as RiderName,
                    r.Email as RiderEmail,
                    GROUP_CONCAT(
                        CONCAT(oi.Quantity, 'x ', pr.ProductName)
                        SEPARATOR ', '
                    ) as OrderItems
                FROM orders o
                LEFT JOIN customer c ON o.CustomerID = c.CustomerID
                LEFT JOIN status s ON o.StatusID = s.StatusID
                LEFT JOIN payment p ON o.OrderID = p.OrderID
                LEFT JOIN delivery_assignments da ON o.OrderID = da.OrderID
                LEFT JOIN users r ON da.RiderID = r.UserID
                LEFT JOIN orderproduct oi ON o.OrderID = oi.OrderID
                LEFT JOIN product pr ON oi.ProductID = pr.ProductID
                WHERE o.StatusID = 4  -- StatusID 4 = Out for Delivery
                AND da.Status = 'accepted'
                GROUP BY o.OrderID
                ORDER BY da.AssignedAt DESC";
        
        $params = [];
        
    } elseif ($status_filter === 'completed') {
        // Get completed orders (StatusID = 5)
        $sql = "SELECT 
                    o.OrderID,
                    o.OrderDate,
                    o.TotalAmount,
                    o.StatusID,
                    c.FullName as CustomerName,
                    c.Phone as CustomerPhone,
                    c.Address as CustomerAddress,
                    c.Email as CustomerEmail,
                    s.StatusName,
                    p.Method as PaymentMethod,
                    da.RiderID,
                    da.AssignedAt,
                    da.CompletedTime,
                    r.FullName as RiderName,
                    r.Email as RiderEmail,
                    GROUP_CONCAT(
                        CONCAT(oi.Quantity, 'x ', pr.ProductName)
                        SEPARATOR ', '
                    ) as OrderItems
                FROM orders o
                LEFT JOIN customer c ON o.CustomerID = c.CustomerID
                LEFT JOIN status s ON o.StatusID = s.StatusID
                LEFT JOIN payment p ON o.OrderID = p.OrderID
                LEFT JOIN delivery_assignments da ON o.OrderID = da.OrderID
                LEFT JOIN users r ON da.RiderID = r.UserID
                LEFT JOIN orderproduct oi ON o.OrderID = oi.OrderID
                LEFT JOIN product pr ON oi.ProductID = pr.ProductID
                WHERE o.StatusID = 5  -- StatusID 5 = Delivered
                AND da.Status = 'delivered'
                GROUP BY o.OrderID
                ORDER BY da.CompletedTime DESC
                LIMIT 20";
        
        $params = [];
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response
    $formattedOrders = array_map(function($order) {
        return [
            'OrderID' => (int)$order['OrderID'],
            'OrderDate' => $order['OrderDate'],
            'TotalAmount' => (float)$order['TotalAmount'],
            'StatusID' => (int)$order['StatusID'],
            'StatusName' => $order['StatusName'],
            'CustomerName' => $order['CustomerName'],
            'CustomerPhone' => $order['CustomerPhone'],
            'CustomerAddress' => $order['CustomerAddress'],
            'CustomerEmail' => $order['CustomerEmail'],
            'PaymentMethod' => $order['PaymentMethod'],
            'OrderItems' => $order['OrderItems'],
            'RiderID' => $order['RiderID'] ? (int)$order['RiderID'] : null,
            'RiderName' => $order['RiderName'],
            'RiderEmail' => $order['RiderEmail'],
            'AssignedTime' => $order['AssignedAt'],
            'CompletedTime' => $order['CompletedTime'] ?? null,
            'AssignmentStatus' => $order['AssignmentStatus']
        ];
    }, $orders);
    
    echo json_encode([
        'success' => true,
        'message' => 'Ready orders retrieved successfully',
        'data' => $formattedOrders,
        'count' => count($formattedOrders),
        'status_filter' => $status_filter
    ]);
    
} catch (Exception $e) {
    error_log("Get Ready Orders Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
