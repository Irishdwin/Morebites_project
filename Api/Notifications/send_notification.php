<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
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
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    $userId = $input['UserID'] ?? null;
    $userType = $input['UserType'] ?? null; // 'customer', 'rider', 'admin'
    $title = $input['Title'] ?? null;
    $message = $input['Message'] ?? null;
    $type = $input['Type'] ?? 'info'; // 'info', 'success', 'warning', 'error'
    $orderId = $input['OrderID'] ?? null;
    
    if (!$userId || !$userType || !$title || !$message) {
        throw new Exception('User ID, user type, title, and message are required');
    }
    
    // Insert notification
    $sql = "INSERT INTO notifications (UserID, UserType, Title, Message, Type, OrderID, CreatedAt) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$userId, $userType, $title, $message, $type, $orderId]);
    
    if ($result) {
        $notificationId = $pdo->lastInsertId();
        
        $response = [
            'success' => true,
            'message' => 'Notification sent successfully',
            'data' => [
                'NotificationID' => $notificationId,
                'UserID' => $userId,
                'UserType' => $userType,
                'Title' => $title,
                'Message' => $message,
                'Type' => $type,
                'OrderID' => $orderId
            ]
        ];
    } else {
        throw new Exception('Failed to send notification');
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error sending notification: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
