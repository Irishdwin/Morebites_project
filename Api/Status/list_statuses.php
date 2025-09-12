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
    
    // Query to get all statuses
    $sql = "SELECT StatusID, StatusName FROM status ORDER BY StatusID ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no statuses exist, create default ones
    if (empty($statuses)) {
        $default_statuses = [
            ['StatusName' => 'Pending'],
            ['StatusName' => 'Preparing'],
            ['StatusName' => 'Ready for Delivery'],
            ['StatusName' => 'Out for Delivery'],
            ['StatusName' => 'Delivered'],
            ['StatusName' => 'Cancelled']
        ];
        
        $insert_sql = "INSERT INTO status (StatusName) VALUES (?)";
        $insert_stmt = $pdo->prepare($insert_sql);
        
        foreach ($default_statuses as $status) {
            $insert_stmt->execute([$status['StatusName']]);
        }
        
        // Get the inserted statuses
        $stmt->execute();
        $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $response = [
        'success' => true,
        'data' => $statuses,
        'message' => 'Statuses retrieved successfully'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error retrieving statuses: ' . $e->getMessage(),
        'data' => []
    ];
    echo json_encode($response);
}
?>
