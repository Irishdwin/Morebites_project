<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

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
            u.UserID,
            u.RoleID
        FROM customer c
        LEFT JOIN users u ON c.UserID = u.UserID
        ORDER BY c.CustomerID DESC");
    $rows = $stmt->fetchAll();

    $customers = array_map(function($r){
        return [
            'id' => 'C' . str_pad((string)$r['CustomerID'], 3, '0', STR_PAD_LEFT),
            'customerID' => (int)$r['CustomerID'],
            'userID' => isset($r['UserID']) ? (int)$r['UserID'] : null,
            'name' => $r['FullName'],
            'phone' => $r['Phone'],
            'email' => $r['Email'],
            'address' => $r['Address'],
            'createdAt' => $r['CreatedAt'],
            'totalOrders' => 0
        ];
    }, $rows ?: []);

    echo json_encode(['success' => true, 'data' => $customers]);
} catch (Exception $e) {
    error_log('List Customers Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
exit();
?>


