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
    
    $riderId = $_GET['rider_id'] ?? null;
    
    if (!$riderId) {
        throw new Exception('Rider ID is required');
    }
    
    // Get today's date
    $today = date('Y-m-d');
    
    // Available deliveries (status = 3, ready for delivery)
    $availableSql = "SELECT COUNT(*) as count FROM orders o 
                     INNER JOIN delivery d ON o.OrderID = d.OrderID 
                     WHERE o.StatusID = 3 AND d.RiderID IS NULL";
    $availableStmt = $pdo->prepare($availableSql);
    $availableStmt->execute();
    $availableDeliveries = $availableStmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Current deliveries (status = 4, out for delivery, assigned to this rider)
    $currentSql = "SELECT COUNT(*) as count FROM orders o 
                   INNER JOIN delivery d ON o.OrderID = d.OrderID 
                   WHERE o.StatusID = 4 AND d.RiderID = ?";
    $currentStmt = $pdo->prepare($currentSql);
    $currentStmt->execute([$riderId]);
    $currentDeliveries = $currentStmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Completed today (status = 5, delivered today by this rider)
    $completedSql = "SELECT COUNT(*) as count FROM orders o 
                     INNER JOIN delivery d ON o.OrderID = d.OrderID 
                     WHERE o.StatusID = 5 AND d.RiderID = ? AND DATE(o.OrderDate) = ?";
    $completedStmt = $pdo->prepare($completedSql);
    $completedStmt->execute([$riderId, $today]);
    $completedToday = $completedStmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Earnings today (sum of delivery fees for completed deliveries today)
    $earningsSql = "SELECT COALESCE(SUM(d.DeliveryFee), 0) as earnings FROM orders o 
                    INNER JOIN delivery d ON o.OrderID = d.OrderID 
                    WHERE o.StatusID = 5 AND d.RiderID = ? AND DATE(o.OrderDate) = ?";
    $earningsStmt = $pdo->prepare($earningsSql);
    $earningsStmt->execute([$riderId, $today]);
    $earningsToday = $earningsStmt->fetch(PDO::FETCH_ASSOC)['earnings'];
    
    $response = [
        'success' => true,
        'data' => [
            'availableDeliveries' => (int)$availableDeliveries,
            'currentDeliveries' => (int)$currentDeliveries,
            'completedToday' => (int)$completedToday,
            'earningsToday' => (float)$earningsToday
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error loading rider stats: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
