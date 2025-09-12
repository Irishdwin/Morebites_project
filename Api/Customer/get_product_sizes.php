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
    
    $productId = $_GET['product_id'] ?? null;
    
    if (!$productId) {
        throw new Exception('Product ID is required');
    }
    
    // Get all available sizes
    $sizesSql = "SELECT SizeID, SizeName FROM sizes ORDER BY SizeID ASC";
    $sizesStmt = $pdo->prepare($sizesSql);
    $sizesStmt->execute();
    $sizes = $sizesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get the base product information
    $productSql = "SELECT 
                    p.ProductID,
                    p.ProductName,
                    p.Description,
                    p.CategoryID,
                    c.CategoryName,
                    p.Price as BasePrice,
                    p.SizeID as CurrentSizeID,
                    s.SizeName as CurrentSizeName
                  FROM product p
                  LEFT JOIN category c ON p.CategoryID = c.CategoryID
                  LEFT JOIN sizes s ON p.SizeID = s.SizeID
                  WHERE p.ProductID = ?";
    
    $productStmt = $pdo->prepare($productSql);
    $productStmt->execute([$productId]);
    $product = $productStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        throw new Exception('Product not found');
    }
    
    // Create size options with prices
    // For now, we'll use a simple pricing model based on size multipliers
    $sizeMultipliers = [
        1 => 0.8,  // Small
        2 => 1.0,  // Regular (base price)
        3 => 1.3,  // Large
        4 => 1.6   // Extra Large
    ];
    
    $sizeOptions = [];
    $processedSizes = []; // Track processed size names to avoid duplicates
    
    // Define the standard size names we want to show
    $standardSizes = ['Small', 'Regular', 'Large', 'Extra Large'];
    
    foreach ($sizes as $size) {
        $multiplier = $sizeMultipliers[$size['SizeID']] ?? 1.0;
        $price = $product['BasePrice'] * $multiplier;
        
        // Replace "Medium" with "Regular" in size names
        $sizeName = $size['SizeName'];
        if (strtolower($sizeName) === 'medium') {
            $sizeName = 'Regular';
        }
        
        // Only add if it's a standard size and we haven't processed this size name yet
        if (in_array($sizeName, $standardSizes) && !in_array($sizeName, $processedSizes)) {
            $sizeOptions[] = [
                'SizeID' => $size['SizeID'],
                'SizeName' => $sizeName,
                'Price' => round($price, 2),
                'IsCurrent' => $size['SizeID'] == $product['CurrentSizeID']
            ];
            $processedSizes[] = $sizeName;
        }
    }
    
    // Sort size options by the standard order
    usort($sizeOptions, function($a, $b) use ($standardSizes) {
        $posA = array_search($a['SizeName'], $standardSizes);
        $posB = array_search($b['SizeName'], $standardSizes);
        return $posA - $posB;
    });
    
    $response = [
        'success' => true,
        'data' => [
            'product' => $product,
            'sizeOptions' => $sizeOptions
        ],
        'message' => 'Product sizes retrieved successfully'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error retrieving product sizes: ' . $e->getMessage(),
        'data' => []
    ];
    echo json_encode($response);
}
?>
