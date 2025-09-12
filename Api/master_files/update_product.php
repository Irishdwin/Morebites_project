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
    if (empty($input['ProductID']) || empty($input['ProductName']) || !isset($input['Price'])) {
        throw new Exception('Product ID, name and price are required');
    }
    
    // Check if ImagePath is provided (for image updates)
    $hasNewImage = !empty($input['ImagePath']);
    
    // Database connection
    $host = 'localhost';
    $dbname = 'morebites_db';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if product exists
    $checkSql = "SELECT ProductID FROM product WHERE ProductID = :productId";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->bindParam(':productId', $input['ProductID']);
    $checkStmt->execute();
    
    if ($checkStmt->rowCount() === 0) {
        throw new Exception('Product not found');
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        $imageId = null;
        
        // If new image is provided, insert into images table
        if ($hasNewImage) {
            // Delete old image if exists
            $oldImageSql = "SELECT ImageID FROM product WHERE ProductID = :productId";
            $oldImageStmt = $pdo->prepare($oldImageSql);
            $oldImageStmt->bindParam(':productId', $input['ProductID']);
            $oldImageStmt->execute();
            $oldImage = $oldImageStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($oldImage && $oldImage['ImageID']) {
                // Delete old image record
                $deleteImageSql = "DELETE FROM images WHERE ImageID = :imageId";
                $deleteImageStmt = $pdo->prepare($deleteImageSql);
                $deleteImageStmt->bindParam(':imageId', $oldImage['ImageID']);
                $deleteImageStmt->execute();
            }
            
            // Insert new image
            $imageSql = "INSERT INTO images (ImageName, ImagePath, ImageType, ImageSize, ProductID, IsPrimary) 
                        VALUES (:imageName, :imagePath, :imageType, :imageSize, :productId, 1)";
            
            // Store values in variables for bindParam
            $imageName = $input['ImageName'] ?? basename($input['ImagePath']);
            $imagePath = $input['ImagePath'];
            $imageType = $input['ImageType'] ?? 'image/jpeg';
            $imageSize = $input['ImageSize'] ?? 0;
            $productId = $input['ProductID'];
            
            $imageStmt = $pdo->prepare($imageSql);
            $imageStmt->bindParam(':imageName', $imageName);
            $imageStmt->bindParam(':imagePath', $imagePath);
            $imageStmt->bindParam(':imageType', $imageType);
            $imageStmt->bindParam(':imageSize', $imageSize);
            $imageStmt->bindParam(':productId', $productId);
            $imageStmt->execute();
            
            $imageId = $pdo->lastInsertId();
        }
        
        // Update product
        $sql = "UPDATE product SET 
                ProductName = :productName,
                Price = :price,
                Description = :description,
                CategoryID = :categoryId,
                SizeID = :sizeId,
                Status = :status";
        
        if ($imageId) {
            $sql .= ", ImageID = :imageId";
        }
        
        $sql .= " WHERE ProductID = :productId";
        
        // Store values in variables for bindParam
        $productId = $input['ProductID'];
        $productName = $input['ProductName'];
        $price = $input['Price'];
        $description = $input['Description'] ?? null;
        $categoryId = $input['CategoryID'] ?? null;
        $sizeId = $input['SizeID'] ?? null;
        $status = $input['Status'] ?? 'Active';
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':productId', $productId);
        $stmt->bindParam(':productName', $productName);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':categoryId', $categoryId);
        $stmt->bindParam(':sizeId', $sizeId);
        $stmt->bindParam(':status', $status);
        
        if ($imageId) {
            $stmt->bindParam(':imageId', $imageId);
        }
        
        $stmt->execute();
        
        // Commit transaction
        $pdo->commit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollback();
        throw $e;
    }
    
    $response = [
        'success' => true,
        'message' => 'Product updated successfully'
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
