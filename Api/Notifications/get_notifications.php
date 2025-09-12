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
    
    $userId = $_GET['user_id'] ?? null;
    $userType = $_GET['user_type'] ?? null;
    $limit = $_GET['limit'] ?? 50;
    $unreadOnly = $_GET['unread_only'] ?? false;
    
    if (!$userId || !$userType) {
        throw new Exception('User ID and user type are required');
    }
    
    // Build query
    $sql = "SELECT * FROM notifications 
            WHERE UserID = ? AND UserType = ?";
    
    if ($unreadOnly) {
        $sql .= " AND IsRead = 0";
    }
    
    $sql .= " ORDER BY CreatedAt DESC LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $userType, $limit]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unread count
    $unreadSql = "SELECT COUNT(*) as count FROM notifications 
                  WHERE UserID = ? AND UserType = ? AND IsRead = 0";
    $unreadStmt = $pdo->prepare($unreadSql);
    $unreadStmt->execute([$userId, $userType]);
    $unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $response = [
        'success' => true,
        'data' => [
            'notifications' => $notifications,
            'unreadCount' => (int)$unreadCount
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error getting notifications: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
