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

try {
    // Database connection (use shared DB class for consistency)
    require_once __DIR__ . '/../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Build query dynamically to include image data when `images` table exists
    $imagesTableExists = false;
    try {
        $checkStmt = $pdo->query("SHOW TABLES LIKE 'images'");
        $imagesTableExists = $checkStmt && $checkStmt->rowCount() > 0;
    } catch (Exception $e) {
        $imagesTableExists = false;
    }

    if ($imagesTableExists) {
        $sql = "SELECT 
                p.ProductID,
                p.ProductName,
                p.Price,
                p.Description,
                p.CategoryID,
                p.SizeID,
                c.CategoryName,
                s.SizeName,
                i.ImagePath,
                i.ImageName,
                i.ImageType,
                COALESCE(p.Status, 'Active') AS Status
            FROM product p
            LEFT JOIN category c ON p.CategoryID = c.CategoryID
            LEFT JOIN sizes s ON p.SizeID = s.SizeID
            LEFT JOIN images i ON i.ProductID = p.ProductID AND i.IsPrimary = 1
            ORDER BY p.ProductID DESC";
    } else {
        // Fallback when images table is unavailable
        $sql = "SELECT 
                p.ProductID,
                p.ProductName,
                p.Price,
                p.Description,
                p.CategoryID,
                p.SizeID,
                c.CategoryName,
                s.SizeName,
                '' AS ImagePath,
                '' AS ImageName,
                '' AS ImageType,
                COALESCE(p.Status, 'Active') AS Status
            FROM product p
            LEFT JOIN category c ON p.CategoryID = c.CategoryID
            LEFT JOIN sizes s ON p.SizeID = s.SizeID
            ORDER BY p.ProductID DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response
    $response = [
        'success' => true,
        'data' => $products,
        'message' => 'Products retrieved successfully'
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    $response = [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'data' => []
    ];
    echo json_encode($response);
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error: ' . $e->getMessage(),
        'data' => []
    ];
    echo json_encode($response);
}
?>
