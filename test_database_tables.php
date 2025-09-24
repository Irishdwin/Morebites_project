<?php
// Test script to verify database tables are working correctly
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    // Database connection
    require_once 'Api/login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        throw new Exception('Database connection failed');
    }
    
    $results = [];
    
    // Test 1: Check if delivery_assignments table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'delivery_assignments'");
    $results['delivery_assignments_exists'] = $stmt->rowCount() > 0;
    
    // Test 2: Check if orderitems table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'orderitems'");
    $results['orderitems_exists'] = $stmt->rowCount() > 0;
    
    // Test 3: Check if kitchen_preparation table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'kitchen_preparation'");
    $results['kitchen_preparation_exists'] = $stmt->rowCount() > 0;
    
    // Test 4: Check orders with StatusID = 3 (Ready)
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE StatusID = 3");
    $readyOrders = $stmt->fetch(PDO::FETCH_ASSOC);
    $results['ready_orders_count'] = $readyOrders['count'];
    
    // Test 5: Check orders with StatusID = 4 (Out for Delivery)
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE StatusID = 4");
    $deliveryOrders = $stmt->fetch(PDO::FETCH_ASSOC);
    $results['delivery_orders_count'] = $deliveryOrders['count'];
    
    // Test 6: Get sample ready orders
    $stmt = $pdo->query("
        SELECT 
            o.OrderID,
            o.OrderDate,
            o.TotalAmount,
            o.StatusID,
            c.FullName as CustomerName,
            c.Phone as CustomerPhone,
            c.Address as CustomerAddress
        FROM orders o
        LEFT JOIN customer c ON o.CustomerID = c.CustomerID
        WHERE o.StatusID = 3
        ORDER BY o.OrderDate DESC
        LIMIT 5
    ");
    $results['sample_ready_orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Test 7: Check orderproduct table
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orderproduct");
    $orderProductCount = $stmt->fetch(PDO::FETCH_ASSOC);
    $results['orderproduct_count'] = $orderProductCount['count'];
    
    // Test 8: Check users with RoleID = 3 (Riders)
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE RoleID = 3");
    $riderCount = $stmt->fetch(PDO::FETCH_ASSOC);
    $results['riders_count'] = $riderCount['count'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Database tables test completed',
        'results' => $results
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
