<?php
// Disable error display to prevent HTML output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    require_once __DIR__ . '/../login_signup/db.php';
    $db = (new Database())->getConnection();

    $stmt = $db->query("SELECT 
            c.CustomerID,
            c.FullName,
            c.Phone,
            c.Email,
            c.Address,
            c.CreatedAt,
            c.UserID,
            u.RoleID,
            COUNT(o.OrderID) as OrderCount,
            COALESCE(SUM(o.TotalAmount), 0) as TotalSpent
        FROM customer c
        LEFT JOIN users u ON c.UserID = u.UserID
        LEFT JOIN orders o ON c.CustomerID = o.CustomerID
        GROUP BY c.CustomerID, c.FullName, c.Phone, c.Email, c.Address, c.CreatedAt, c.UserID, u.RoleID
        ORDER BY c.CustomerID DESC");
    $rows = $stmt->fetchAll();

    $customers = array_map(function($r){
        return [
            'id' => 'C' . str_pad((string)$r['CustomerID'], 3, '0', STR_PAD_LEFT),
            'customerID' => (int)$r['CustomerID'],
            'userID' => $r['UserID'] ? (int)$r['UserID'] : null,
            'roleID' => $r['RoleID'] ? (int)$r['RoleID'] : null,
            'name' => $r['FullName'],
            'phone' => $r['Phone'],
            'email' => $r['Email'],
            'address' => $r['Address'],
            'createdAt' => $r['CreatedAt'],
            'totalOrders' => (int)$r['OrderCount'],
            'totalSpent' => (float)$r['TotalSpent'],
            'customerType' => $r['UserID'] ? 'Registered User' : 'Guest Customer'
        ];
    }, $rows ?: []);

    echo json_encode(['success' => true, 'data' => $customers]);
} catch (Exception $e) {
    error_log('List Customers Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
exit();
?>


