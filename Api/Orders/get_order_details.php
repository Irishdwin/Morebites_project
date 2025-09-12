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
    
    $orderId = $_GET['order_id'] ?? null;
    
    if (!$orderId) {
        throw new Exception('Order ID is required');
    }
    
    // Get order details with all related information
    $sql = "SELECT 
                o.OrderID,
                o.OrderDate,
                o.TotalAmount,
                o.DeliveryAddress,
                o.ContactNumber,
                o.SpecialInstructions,
                s.StatusName,
                s.StatusID,
                c.FullName,
                c.Phone,
                c.Email,
                c.Address as CustomerAddress,
                p.Method as PaymentMethod,
                p.PaymentDate,
                p.Amount as PaymentAmount,
                k.ChefName,
                k.StartTime,
                k.EndTime,
                d.RiderID,
                r.ContactNumber as RiderPhone
            FROM orders o
            LEFT JOIN status s ON o.StatusID = s.StatusID
            LEFT JOIN customer c ON o.CustomerID = c.CustomerID
            LEFT JOIN payment p ON o.OrderID = p.OrderID
            LEFT JOIN kitchen k ON o.OrderID = k.OrderID
            LEFT JOIN delivery d ON o.OrderID = d.OrderID
            LEFT JOIN rider r ON d.RiderID = r.RiderID
            WHERE o.OrderID = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    // Get order items
    $itemsSql = "SELECT 
                    op.Quantity,
                    op.Subtotal,
                    pr.ProductName,
                    pr.Price,
                    sz.SizeName,
                    cat.CategoryName
                 FROM orderproduct op
                 INNER JOIN product pr ON op.ProductID = pr.ProductID
                 LEFT JOIN sizes sz ON pr.SizeID = sz.SizeID
                 LEFT JOIN category cat ON pr.CategoryID = cat.CategoryID
                 WHERE op.OrderID = ?";
    
    $itemsStmt = $pdo->prepare($itemsSql);
    $itemsStmt->execute([$orderId]);
    $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $order['OrderItems'] = $orderItems;
    
    $response = [
        'success' => true,
        'data' => $order
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error getting order details: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
