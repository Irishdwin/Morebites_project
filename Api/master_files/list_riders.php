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
            r.RiderID,
            r.UserID,
            r.ContactNumber,
            u.FullName,
            u.Email,
            u.RoleID
        FROM rider r
        LEFT JOIN users u ON r.UserID = u.UserID
        ORDER BY r.RiderID DESC");
    $rows = $stmt->fetchAll();

    $riders = array_map(function($r){
        return [
            'id' => 'R' . str_pad((string)$r['RiderID'], 3, '0', STR_PAD_LEFT),
            'riderID' => (int)$r['RiderID'],
            'userID' => isset($r['UserID']) ? (int)$r['UserID'] : null,
            'name' => $r['FullName'] ?: 'Rider',
            'contact' => $r['ContactNumber'],
            'email' => $r['Email'],
            'active' => true,
            'currentOrder' => '-',
            'totalDeliveries' => 0
        ];
    }, $rows ?: []);

    echo json_encode(['success' => true, 'data' => $riders]);
} catch (Exception $e) {
    error_log('List Riders Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
exit();
?>


