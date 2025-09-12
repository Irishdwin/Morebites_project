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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    if (empty($input['CategoryName'])) {
        throw new Exception('Category name is required');
    }
    
    // Database connection
    $host = 'localhost';
    $dbname = 'morebites_db';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if category already exists
    $checkSql = "SELECT CategoryID FROM category WHERE CategoryName = :categoryName";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->bindParam(':categoryName', $input['CategoryName']);
    $checkStmt->execute();
    
    if ($checkStmt->rowCount() > 0) {
        throw new Exception('Category already exists');
    }
    
    // Insert new category
    $sql = "INSERT INTO category (CategoryName) VALUES (:categoryName)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':categoryName', $input['CategoryName']);
    
    $stmt->execute();
    
    $categoryId = $pdo->lastInsertId();
    
    $response = [
        'success' => true,
        'message' => 'Category created successfully',
        'data' => ['CategoryID' => $categoryId]
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    $response = [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ];
    echo json_encode($response);
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
