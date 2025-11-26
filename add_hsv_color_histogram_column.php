<?php
/**
 * Add HSV Color Histogram Column to product_features table
 * This script adds a new column to store HSV color histograms for better performance
 */

require_once 'includes/config.php';

echo "<!DOCTYPE html><html><head><title>Add HSV Color Histogram Column</title></head><body>";
echo "<h1>🔧 Add HSV Color Histogram Column</h1>";
echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; margin: 20px 0;'>";

try {
    // Check if product_features table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_features'");
    if ($stmt->rowCount() === 0) {
        echo "<span style='color: red;'>❌ Table 'product_features' not found!</span><br>";
        echo "Please run add_hybrid_features_table.php first<br>";
        exit;
    }
    
    // Check if column already exists
    $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'hsv_color_histogram'");
    if ($stmt->rowCount() > 0) {
        echo "<span style='color: orange;'>⚠️ Column 'hsv_color_histogram' already exists!</span><br>";
        echo "No changes needed.<br>";
    } else {
        // Add the column
        $sql = "ALTER TABLE product_features ADD COLUMN hsv_color_histogram TEXT NULL AFTER color_histogram";
        $pdo->exec($sql);
        
        echo "<span style='color: green;'>✅ Successfully added 'hsv_color_histogram' column!</span><br>";
        echo "The column has been added to store HSV color histograms for better performance.<br>";
    }
    
    // Show current table structure
    echo "<br><strong>Current product_features table structure:</strong><br>";
    $stmt = $pdo->query("DESCRIBE product_features");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><strong>Next Steps:</strong><br>";
    echo "1. Run <a href='generate_all_features.php'>generate_all_features.php</a> to populate HSV data<br>";
    echo "2. Or run <a href='generate_hybrid_features.php'>generate_hybrid_features.php</a> for basic features<br>";
    echo "3. Test the improved search at <a href='/tim-kiem-anh'>/tim-kiem-anh</a><br>";
    
} catch (Exception $e) {
    echo "<span style='color: red;'>❌ Error: " . $e->getMessage() . "</span><br>";
}

echo "</div>";
echo "<p><a href='/admin/dashboard.php'>Back to Admin Dashboard</a></p>";
echo "</body></html>";
?>
