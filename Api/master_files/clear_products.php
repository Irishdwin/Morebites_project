<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit(); }

try {
    require_once __DIR__ . '/../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();

    $pdo->beginTransaction();

    // Collect image IDs linked to products (if images table exists)
    $imagesExist = false;
    try {
        $pdo->query("SELECT 1 FROM images LIMIT 1");
        $imagesExist = true;
    } catch (Throwable $t) { $imagesExist = false; }

    if ($imagesExist) {
        // Delete images that are tied to products we're about to remove
        $pdo->exec("DELETE i FROM images i WHERE i.ProductID IS NOT NULL");
    }

    // Remove all products
    $pdo->exec("DELETE FROM product");

    // Reset auto-increment (best-effort; may fail on some DB engines)
    try { $pdo->exec("ALTER TABLE product AUTO_INCREMENT = 1"); } catch (Throwable $t) {}

    $pdo->commit();

    echo json_encode(['success'=>true,'message'=>'All products removed successfully']);
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) { $pdo->rollBack(); }
    echo json_encode(['success'=>false,'message'=>'Error clearing products: ' . $e->getMessage()]);
}
?>


