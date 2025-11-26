<?php
set_time_limit(0);
require_once 'includes/config.php';

function output($message, $isError = false) {
    $prefix = $isError ? "❌" : "✅";
    $timestamp = date('Y-m-d H:i:s');
    echo "[$timestamp] $prefix $message\n";
    
    if (php_sapi_name() !== 'cli') {
        echo "<br>";
        if ($isError) {
            echo "<span style='color: red;'>$message</span><br>";
        } else {
            echo "<span style='color: green;'>$message</span><br>";
        }
    }
}

function outputHeader($title) {
    $separator = str_repeat("=", 60);
    output($separator);
    output($title);
    output($separator);
}

// Check if running from CLI
if (php_sapi_name() !== 'cli') {
    echo "<h2>Add Template Features Column</h2>";
    echo "<pre>";
}

outputHeader("ADD TEMPLATE FEATURES COLUMN");

try {
    output("Checking if 'template_features' column exists in 'product_features' table...");
    $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'template_features'");
    
    if ($stmt->rowCount() === 0) {
        output("Column 'template_features' not found. Adding column...");
        $pdo->exec("ALTER TABLE product_features ADD COLUMN template_features JSON NULL AFTER lbp_features");
        output("✅ Column 'template_features' added successfully!");
        output("Note: You need to re-run generate_all_features.php to populate this new column.");
    } else {
        output("✅ Column 'template_features' already exists.");
    }
    
    output("Template Features column setup completed!");
    
} catch (Exception $e) {
    output("❌ Error: " . $e->getMessage(), true);
    error_log("Error adding template_features column: " . $e->getMessage());
}

if (php_sapi_name() !== 'cli') {
    echo "</pre>";
}
?>
