<?php
set_time_limit(0);
require_once 'includes/config.php';

function output($message, $isError = false) {
    if (php_sapi_name() === 'cli') {
        echo $message . "\n";
    } else {
        $color = $isError ? 'red' : 'green';
        echo "<div style='color: $color; margin: 5px 0;'>$message</div>";
    }
}

function outputHeader($title) {
    if (php_sapi_name() === 'cli') {
        echo "\n" . str_repeat('=', 50) . "\n";
        echo " $title\n";
        echo str_repeat('=', 50) . "\n\n";
    } else {
        echo "<h3 style='color: #2c3e50; margin: 20px 0 10px 0; border-bottom: 2px solid #3498db; padding-bottom: 5px;'>$title</h3>";
    }
}

if (php_sapi_name() !== 'cli') {
    echo "<!DOCTYPE html><html><head><title>Add OCR Features Column</title></head><body>";
    echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px;'>";
}

outputHeader("ADD OCR FEATURES COLUMN");

try {
    output("Checking if 'ocr_features' column exists in 'product_features' table...");
    $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'ocr_features'");
    
    if ($stmt->rowCount() === 0) {
        output("Column 'ocr_features' not found. Adding column...");
        $pdo->exec("ALTER TABLE product_features ADD COLUMN ocr_features JSON NULL AFTER template_features");
        output("✅ Column 'ocr_features' added successfully!");
        output("Note: You need to run generate_ocr_features.php to populate this new column.");
    } else {
        output("✅ Column 'ocr_features' already exists.");
    }
    
} catch (Exception $e) {
    output("❌ Error: " . $e->getMessage(), true);
    error_log("Error adding ocr_features column: " . $e->getMessage());
}

if (php_sapi_name() !== 'cli') {
    echo "</div><p><a href='/tim-kiem-anh'>Test OCR Features</a></p></body></html>";
}
?>
