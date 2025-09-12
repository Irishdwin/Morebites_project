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
    
    if (!$input || !isset($input['ProductID'])) {
        throw new Exception('Product ID is required');
    }
    
    // Database connection
    $host = 'localhost';
    $dbname = 'morebites_db';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if product exists and get image info
    $checkSql = "SELECT p.ProductID, i.ImagePath, i.ImageID 
                 FROM product p 
                 LEFT JOIN images i ON p.ImageID = i.ImageID 
                 WHERE p.ProductID = :productId";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->bindParam(':productId', $input['ProductID']);
    $checkStmt->execute();
    $product = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        throw new Exception('Product not found');
    }
    
    // Check if product has existing orders
    $orderCheckSql = "SELECT COUNT(*) as order_count FROM orderproduct WHERE ProductID = :productId";
    $orderCheckStmt = $pdo->prepare($orderCheckSql);
    $orderCheckStmt->bindParam(':productId', $input['ProductID']);
    $orderCheckStmt->execute();
    $orderCount = $orderCheckStmt->fetch(PDO::FETCH_ASSOC)['order_count'];
    
    if ($orderCount > 0) {
        throw new Exception("Cannot delete product. This product has been ordered {$orderCount} time(s) and cannot be removed for data integrity reasons. Consider marking it as 'Discontinued' instead.");
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Delete product (this will cascade delete the image due to foreign key)
        $sql = "DELETE FROM product WHERE ProductID = :productId";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':productId', $input['ProductID']);
        $stmt->execute();
        
        // Delete associated image file if it exists
        if (!empty($product['ImagePath'])) {
            $imagePath = '../../' . $product['ImagePath'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        
        // Commit transaction
        $pdo->commit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollback();
        throw $e;
    }
    
    $response = [
        'success' => true,
        'message' => 'Product deleted successfully'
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
