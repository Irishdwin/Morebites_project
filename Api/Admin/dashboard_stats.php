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
    
    // Get today's date range
    $today_start = date('Y-m-d 00:00:00');
    $today_end = date('Y-m-d 23:59:59');
    
    // Get this month's date range
    $month_start = date('Y-m-01 00:00:00');
    $month_end = date('Y-m-t 23:59:59');
    
    // Today's orders count
    $today_orders_sql = "SELECT COUNT(*) as count FROM orders WHERE OrderDate BETWEEN ? AND ?";
    $today_orders_stmt = $pdo->prepare($today_orders_sql);
    $today_orders_stmt->execute([$today_start, $today_end]);
    $today_orders = $today_orders_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Today's revenue
    $today_revenue_sql = "SELECT COALESCE(SUM(TotalAmount), 0) as revenue FROM orders WHERE OrderDate BETWEEN ? AND ? AND StatusID != 6";
    $today_revenue_stmt = $pdo->prepare($today_revenue_sql);
    $today_revenue_stmt->execute([$today_start, $today_end]);
    $today_revenue = $today_revenue_stmt->fetch(PDO::FETCH_ASSOC)['revenue'];
    
    // Pending orders count
    $pending_orders_sql = "SELECT COUNT(*) as count FROM orders WHERE StatusID = 1";
    $pending_orders_stmt = $pdo->prepare($pending_orders_sql);
    $pending_orders_stmt->execute();
    $pending_orders = $pending_orders_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Orders in preparation
    $preparing_orders_sql = "SELECT COUNT(*) as count FROM orders WHERE StatusID = 2";
    $preparing_orders_stmt = $pdo->prepare($preparing_orders_sql);
    $preparing_orders_stmt->execute();
    $preparing_orders = $preparing_orders_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Ready for delivery orders
    $ready_orders_sql = "SELECT COUNT(*) as count FROM orders WHERE StatusID = 3";
    $ready_orders_stmt = $pdo->prepare($ready_orders_sql);
    $ready_orders_stmt->execute();
    $ready_orders = $ready_orders_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Out for delivery orders
    $out_delivery_sql = "SELECT COUNT(*) as count FROM orders WHERE StatusID = 4";
    $out_delivery_stmt = $pdo->prepare($out_delivery_sql);
    $out_delivery_stmt->execute();
    $out_delivery = $out_delivery_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total customers (only registered users, not guest customers)
    $total_customers_sql = "SELECT COUNT(*) as count FROM customer c INNER JOIN users u ON c.UserID = u.UserID";
    $total_customers_stmt = $pdo->prepare($total_customers_sql);
    $total_customers_stmt->execute();
    $total_customers = $total_customers_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Active riders
    $active_riders_sql = "SELECT COUNT(*) as count FROM rider";
    $active_riders_stmt = $pdo->prepare($active_riders_sql);
    $active_riders_stmt->execute();
    $active_riders = $active_riders_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // This month's revenue
    $month_revenue_sql = "SELECT COALESCE(SUM(TotalAmount), 0) as revenue FROM orders WHERE OrderDate BETWEEN ? AND ? AND StatusID != 6";
    $month_revenue_stmt = $pdo->prepare($month_revenue_sql);
    $month_revenue_stmt->execute([$month_start, $month_end]);
    $month_revenue = $month_revenue_stmt->fetch(PDO::FETCH_ASSOC)['revenue'];
    
    // Recent orders (last 10)
    $recent_orders_sql = "SELECT 
                            o.OrderID,
                            o.OrderDate,
                            o.TotalAmount,
                            s.StatusName,
                            c.FullName as CustomerName,
                            c.Phone as CustomerPhone
                          FROM orders o
                          LEFT JOIN status s ON o.StatusID = s.StatusID
                          LEFT JOIN customer c ON o.CustomerID = c.CustomerID
                          ORDER BY o.OrderDate DESC
                          LIMIT 10";
    $recent_orders_stmt = $pdo->prepare($recent_orders_sql);
    $recent_orders_stmt->execute();
    $recent_orders = $recent_orders_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Order status distribution
    $status_distribution_sql = "SELECT 
                                  s.StatusName,
                                  COUNT(o.OrderID) as count
                                FROM status s
                                LEFT JOIN orders o ON s.StatusID = o.StatusID
                                GROUP BY s.StatusID, s.StatusName
                                ORDER BY s.StatusID";
    $status_distribution_stmt = $pdo->prepare($status_distribution_sql);
    $status_distribution_stmt->execute();
    $status_distribution = $status_distribution_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response = [
        'success' => true,
        'data' => [
            'today_stats' => [
                'orders' => (int)$today_orders,
                'revenue' => (float)$today_revenue
            ],
            'month_stats' => [
                'revenue' => (float)$month_revenue
            ],
            'order_counts' => [
                'pending' => (int)$pending_orders,
                'preparing' => (int)$preparing_orders,
                'ready' => (int)$ready_orders,
                'out_delivery' => (int)$out_delivery
            ],
            'system_stats' => [
                'total_customers' => (int)$total_customers,
                'active_riders' => (int)$active_riders
            ],
            'recent_orders' => $recent_orders,
            'status_distribution' => $status_distribution
        ],
        'message' => 'Dashboard stats retrieved successfully'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error retrieving dashboard stats: ' . $e->getMessage(),
        'data' => []
    ];
    echo json_encode($response);
}
?>
