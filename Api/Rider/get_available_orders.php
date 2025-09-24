<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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
    $rider_id = isset($_GET['rider_id']) ? (int)$_GET['rider_id'] : null;
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'available'; // available, assigned, completed
    
    // Build query based on status filter
    if ($status_filter === 'available') {
        // Get orders that are ready for delivery but not yet assigned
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
                    GROUP_CONCAT(
                        CONCAT(oi.Quantity, 'x ', pr.ProductName)
                        SEPARATOR ', '
                    ) as OrderItems
                FROM orders o
                LEFT JOIN customer c ON o.CustomerID = c.CustomerID
                LEFT JOIN status s ON o.StatusID = s.StatusID
                LEFT JOIN payment p ON o.OrderID = p.OrderID
                LEFT JOIN orderproduct oi ON o.OrderID = oi.OrderID
                LEFT JOIN product pr ON oi.ProductID = pr.ProductID
                WHERE o.StatusID = 3  -- StatusID 3 = Ready
                AND o.OrderID NOT IN (
                    SELECT DISTINCT OrderID 
                    FROM delivery_assignments 
                    WHERE Status = 'assigned' OR Status = 'accepted' OR Status = 'picked_up'
                )
                GROUP BY o.OrderID
                ORDER BY o.OrderDate ASC";
        
        $params = [];
        
    } elseif ($status_filter === 'assigned') {
        // Get orders assigned to specific rider
        if (!$rider_id) {
            throw new Exception('Rider ID is required for assigned orders');
        }
        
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
                    da.AssignedAt,
                    da.Status as AssignmentStatus,
                    GROUP_CONCAT(
                        CONCAT(oi.Quantity, 'x ', pr.ProductName)
                        SEPARATOR ', '
                    ) as OrderItems
                FROM orders o
                LEFT JOIN customer c ON o.CustomerID = c.CustomerID
                LEFT JOIN status s ON o.StatusID = s.StatusID
                LEFT JOIN payment p ON o.OrderID = p.OrderID
                LEFT JOIN delivery_assignments da ON o.OrderID = da.OrderID
                LEFT JOIN orderproduct oi ON o.OrderID = oi.OrderID
                LEFT JOIN product pr ON oi.ProductID = pr.ProductID
                WHERE da.RiderID = ? 
                AND (da.Status = 'assigned' OR da.Status = 'accepted' OR da.Status = 'picked_up')
                GROUP BY o.OrderID
                ORDER BY da.AssignedAt DESC";
        
        $params = [$rider_id];
        
    } elseif ($status_filter === 'completed') {
        // Get completed orders for specific rider
        if (!$rider_id) {
            throw new Exception('Rider ID is required for completed orders');
        }
        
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
                    da.AssignedAt,
                    da.CompletedTime,
                    GROUP_CONCAT(
                        CONCAT(oi.Quantity, 'x ', pr.ProductName)
                        SEPARATOR ', '
                    ) as OrderItems
                FROM orders o
                LEFT JOIN customer c ON o.CustomerID = c.CustomerID
                LEFT JOIN status s ON o.StatusID = s.StatusID
                LEFT JOIN payment p ON o.OrderID = p.OrderID
                LEFT JOIN delivery_assignments da ON o.OrderID = da.OrderID
                LEFT JOIN orderproduct oi ON o.OrderID = oi.OrderID
                LEFT JOIN product pr ON oi.ProductID = pr.ProductID
                WHERE da.RiderID = ? 
                AND da.Status = 'delivered'
                GROUP BY o.OrderID
                ORDER BY da.CompletedTime DESC
                LIMIT 20";
        
        $params = [$rider_id];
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
            'AssignedTime' => $order['AssignedAt'] ?? null,
            'CompletedTime' => $order['CompletedTime'] ?? null,
            'AssignmentStatus' => $order['AssignmentStatus'] ?? null
        ];
    }, $orders);
    
    echo json_encode([
        'success' => true,
        'message' => 'Orders retrieved successfully',
        'data' => $formattedOrders,
        'count' => count($formattedOrders),
        'status_filter' => $status_filter
    ]);
    
} catch (Exception $e) {
    error_log("Get Available Orders Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
