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
    
    $startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
    $endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today
    $groupBy = $_GET['group_by'] ?? 'day'; // day, week, month
    
    // Validate dates
    if (!strtotime($startDate) || !strtotime($endDate)) {
        throw new Exception('Invalid date format');
    }
    
    // Determine date format for grouping
    $dateFormat = match($groupBy) {
        'day' => '%Y-%m-%d',
        'week' => '%Y-%u',
        'month' => '%Y-%m',
        default => '%Y-%m-%d'
    };
    
    // Sales data by date
    $salesSql = "SELECT 
                    DATE_FORMAT(o.OrderDate, ?) as period,
                    COUNT(*) as order_count,
                    SUM(o.TotalAmount) as total_revenue,
                    AVG(o.TotalAmount) as avg_order_value
                 FROM orders o
                 WHERE o.OrderDate BETWEEN ? AND ?
                 AND o.StatusID IN (1, 2, 3, 4, 5) -- Exclude cancelled orders
                 GROUP BY DATE_FORMAT(o.OrderDate, ?)
                 ORDER BY period";
    
    $salesStmt = $pdo->prepare($salesSql);
    $salesStmt->execute([$dateFormat, $startDate, $endDate, $dateFormat]);
    $salesData = $salesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Top products
    $productsSql = "SELECT 
                       pr.ProductName,
                       SUM(op.Quantity) as total_quantity,
                       SUM(op.Quantity * op.Price) as total_revenue
                    FROM orderproduct op
                    INNER JOIN product pr ON op.ProductID = pr.ProductID
                    INNER JOIN orders o ON op.OrderID = o.OrderID
                    WHERE o.OrderDate BETWEEN ? AND ?
                    AND o.StatusID IN (1, 2, 3, 4, 5)
                    GROUP BY pr.ProductID, pr.ProductName
                    ORDER BY total_quantity DESC
                    LIMIT 10";
    
    $productsStmt = $pdo->prepare($productsSql);
    $productsStmt->execute([$startDate, $endDate]);
    $topProducts = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Order status distribution
    $statusSql = "SELECT 
                     s.StatusName,
                     COUNT(*) as count,
                     SUM(o.TotalAmount) as revenue
                  FROM orders o
                  INNER JOIN status s ON o.StatusID = s.StatusID
                  WHERE o.OrderDate BETWEEN ? AND ?
                  GROUP BY s.StatusID, s.StatusName
                  ORDER BY count DESC";
    
    $statusStmt = $pdo->prepare($statusSql);
    $statusStmt->execute([$startDate, $endDate]);
    $statusDistribution = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Payment method distribution
    $paymentSql = "SELECT 
                      p.PaymentMethod,
                      COUNT(*) as count,
                      SUM(o.TotalAmount) as revenue
                   FROM orders o
                   INNER JOIN payment p ON o.OrderID = p.OrderID
                   WHERE o.OrderDate BETWEEN ? AND ?
                   AND o.StatusID IN (1, 2, 3, 4, 5)
                   GROUP BY p.PaymentMethod
                   ORDER BY count DESC";
    
    $paymentStmt = $pdo->prepare($paymentSql);
    $paymentStmt->execute([$startDate, $endDate]);
    $paymentDistribution = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    $totalOrders = array_sum(array_column($salesData, 'order_count'));
    $totalRevenue = array_sum(array_column($salesData, 'total_revenue'));
    $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;
    
    $response = [
        'success' => true,
        'data' => [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'group_by' => $groupBy
            ],
            'summary' => [
                'total_orders' => (int)$totalOrders,
                'total_revenue' => (float)$totalRevenue,
                'avg_order_value' => (float)$avgOrderValue
            ],
            'sales_data' => $salesData,
            'top_products' => $topProducts,
            'status_distribution' => $statusDistribution,
            'payment_distribution' => $paymentDistribution
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error generating sales report: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
