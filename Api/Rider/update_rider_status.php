<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, POST, OPTIONS');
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
    
    $riderId = $input['RiderID'] ?? null;
    $isOnline = $input['IsOnline'] ?? null;
    
    if (!$riderId || $isOnline === null) {
        throw new Exception('Rider ID and online status are required');
    }
    
    // Update rider status
    $sql = "UPDATE rider SET IsOnline = ? WHERE RiderID = ?";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$isOnline, $riderId]);
    
    if ($result) {
        $response = [
            'success' => true,
            'message' => 'Rider status updated successfully'
        ];
    } else {
        throw new Exception('Failed to update rider status');
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error updating rider status: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
