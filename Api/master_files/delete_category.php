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
    
    if (!$input || !isset($input['CategoryID'])) {
        throw new Exception('Category ID is required');
    }
    
    // Database connection
    $host = 'localhost';
    $dbname = 'morebites_db';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if category exists
    $checkSql = "SELECT CategoryID FROM category WHERE CategoryID = :categoryId";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->bindParam(':categoryId', $input['CategoryID']);
    $checkStmt->execute();
    
    if ($checkStmt->rowCount() === 0) {
        throw new Exception('Category not found');
    }
    
    // Check if category is being used by any products
    $productCheckSql = "SELECT COUNT(*) as productCount FROM product WHERE CategoryID = :categoryId";
    $productCheckStmt = $pdo->prepare($productCheckSql);
    $productCheckStmt->bindParam(':categoryId', $input['CategoryID']);
    $productCheckStmt->execute();
    $productCount = $productCheckStmt->fetch(PDO::FETCH_ASSOC)['productCount'];
    
    if ($productCount > 0) {
        throw new Exception('Cannot delete category. It is being used by ' . $productCount . ' product(s). Please remove or reassign products first.');
    }
    
    // Delete category
    $sql = "DELETE FROM category WHERE CategoryID = :categoryId";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':categoryId', $input['CategoryID']);
    $stmt->execute();
    
    $response = [
        'success' => true,
        'message' => 'Category deleted successfully'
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
