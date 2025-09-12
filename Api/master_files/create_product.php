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
    if (empty($input['ProductName']) || !isset($input['Price'])) {
        throw new Exception('Product name and price are required');
    }
    
    // Database connection (use shared DB class)
    require_once __DIR__ . '/../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        $imageId = null;
        
        // If image is provided, insert into images table first
        if (!empty($input['ImagePath'])) {
            $imageSql = "INSERT INTO images (ImageName, ImagePath, ImageType, ImageSize, IsPrimary) 
                        VALUES (:imageName, :imagePath, :imageType, :imageSize, 1)";
            
            $imageStmt = $pdo->prepare($imageSql);
            $imageName = $input['ImageName'] ?? basename($input['ImagePath']);
            $imagePath = $input['ImagePath'];
            $imageType = $input['ImageType'] ?? 'image/jpeg';
            $imageSize = $input['ImageSize'] ?? 0;
            $imageStmt->bindParam(':imageName', $imageName);
            $imageStmt->bindParam(':imagePath', $imagePath);
            $imageStmt->bindParam(':imageType', $imageType);
            $imageStmt->bindParam(':imageSize', $imageSize);
            $imageStmt->execute();
            
            $imageId = $pdo->lastInsertId();
        }
        
        // Insert new product
        // Some DBs may not have ImageID or Status columns in product table.
        // Insert only available base fields; store image separately.
        $sql = "INSERT INTO product (ProductName, Price, Description, CategoryID, SizeID) 
                VALUES (:productName, :price, :description, :categoryId, :sizeId)";
        
        $stmt = $pdo->prepare($sql);
        $productName = $input['ProductName'];
        $price = $input['Price'];
        $description = $input['Description'] ?? null;
        $categoryId = $input['CategoryID'] ?? null;
        $sizeId = $input['SizeID'] ?? null;
        $stmt->bindParam(':productName', $productName);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':categoryId', $categoryId);
        $stmt->bindParam(':sizeId', $sizeId);
        
        $stmt->execute();
        
        $productId = $pdo->lastInsertId();
        
        // Update the image with the product ID
        if ($imageId) {
            $updateImageSql = "UPDATE images SET ProductID = :productId WHERE ImageID = :imageId";
            $updateImageStmt = $pdo->prepare($updateImageSql);
            $updateImageStmt->bindParam(':productId', $productId);
            $updateImageStmt->bindParam(':imageId', $imageId);
            $updateImageStmt->execute();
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
        'message' => 'Product created successfully',
        'data' => ['ProductID' => $productId]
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
