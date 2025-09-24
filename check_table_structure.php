<?php
require_once 'Api/login_signup/db.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "=== DELIVERY_ASSIGNMENTS TABLE STRUCTURE ===\n";
    $stmt = $pdo->query("DESCRIBE delivery_assignments");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo "Column: " . $column['Field'] . " | Type: " . $column['Type'] . " | Null: " . $column['Null'] . " | Default: " . $column['Default'] . "\n";
    }
    
    echo "\n=== EXISTING TABLES ===\n";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        echo "Table: " . $table . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
