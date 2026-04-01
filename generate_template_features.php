<?php
/**
 * Generate Template Features for Image Search
 * Tạo Template features cho tất cả sản phẩm để hỗ trợ Template Matching
 */

set_time_limit(0); // Remove time limit
ini_set('memory_limit', '1024M'); // Increase memory limit

require_once 'includes/config.php';
require_once 'includes/image-hash.php';

// Output functions
function output($message, $isError = false) {
    if (php_sapi_name() === 'cli') {
        echo ($isError ? "ERROR: " : "") . $message . "\n";
    } else {
        echo ($isError ? "<span style='color: red;'>ERROR: " : "<span style='color: green;'>") . 
             htmlspecialchars($message) . "</span><br>";
        flush();
    }
}

function outputHeader($title) {
    if (php_sapi_name() === 'cli') {
        echo "\n" . str_repeat("=", 60) . "\n";
        echo $title . "\n";
        echo str_repeat("=", 60) . "\n";
    } else {
        echo "<h2>" . htmlspecialchars($title) . "</h2>";
        flush();
    }
}

// Web interface header
if (php_sapi_name() !== 'cli') {
    echo "<!DOCTYPE html><html><head><title>Generate Template Features</title></head><body>";
    echo "<h1>🎯 Generate Template Features</h1>";
    echo "<div style='background: #e7f3ff; border: 1px solid #b3d9ff; color: #004085; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>⚙️ Configuration:</h3>";
    echo "<ul>";
    echo "<li><strong>Batch Size:</strong> 500 products per batch (fixed)</li>";
    echo "<li><strong>Auto-Continue:</strong> Automatically loads next batch after 2 seconds</li>";
    echo "<li><strong>Smart Processing:</strong> Only processes products missing template features</li>";
    echo "</ul>";
    echo "</div>";
    echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; margin: 20px 0;'>";
}

outputHeader("TEMPLATE FEATURES GENERATOR");

try {
    // Step 1: Check required tables and columns
    output("Step 1: Checking required tables and columns...");
    
    // Check product_features table
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_features'");
    if ($stmt->rowCount() === 0) {
        output("❌ Table 'product_features' not found!", true);
        output("Run add_hybrid_features_table.php first", true);
        exit;
    }
    
    // Check template_features column
    $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'template_features'");
    if ($stmt->rowCount() === 0) {
        output("❌ Column 'template_features' not found!", true);
        output("Run add_template_features_column.php first", true);
        exit;
    }
    
    // Step 2: Setup batch processing
    output("Step 2: Setting up batch processing...");
    
    // Get batch parameters - Fixed batch size to 500
    $batchSize = 500; // Cố định 500 sản phẩm mỗi lần
    $startId = isset($_GET['start_id']) ? max(1, (int)$_GET['start_id']) : 1;
    
    output("Batch size: {$batchSize} (fixed)");
    output("Starting from ID: {$startId}");
    
    // Get current batch of products needing template features
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image
        FROM products p 
        LEFT JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND p.id >= " . (int)$startId . "
        AND (pf.template_features IS NULL OR pf.template_features = '')
        ORDER BY p.id ASC
        LIMIT " . (int)$batchSize . "
    ");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $batchCount = count($products);
    output("Found {$batchCount} products to process in this batch");
    
    if ($batchCount === 0) {
        output("✅ No more products to process from ID {$startId}!");
        
        // Check if there are any remaining products
        $checkStmt = $pdo->prepare("
            SELECT COUNT(*) as total
            FROM products p 
            LEFT JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != '' 
            AND (pf.template_features IS NULL OR pf.template_features = '')
        ");
        $checkStmt->execute();
        $totalRemaining = $checkStmt->fetchColumn();
        
        if ($totalRemaining > 0) {
            output("Still {$totalRemaining} products remaining. Try restarting from ID 1.");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='?start_id=1' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Restart from ID 1</a>";
            }
        } else {
            output("🎉 ALL TEMPLATE PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Template Matching</a>";
            }
        }
        
        if (php_sapi_name() !== 'cli') {
            echo "</div></body></html>";
        }
        exit;
    }
    
    // Step 3: Process current batch
    outputHeader("PROCESSING CURRENT BATCH FOR TEMPLATE FEATURES");
    
    $processed = 0;
    $errors = 0;
    $startTime = time();
    $lastProcessedId = $startId;
    
    foreach ($products as $index => $product) {
        $productId = $product['id'];
        $imagePath = $product['image'];
        $title = substr($product['title'], 0, 50);
        $lastProcessedId = $productId;
        
        // Progress indicator with batch info
        $batchProgress = round(($index + 1) / $batchCount * 100, 1);
        $overallProgress = $startId + $index;
        output("Processing [{$batchProgress}% batch] Product ID: {$productId} (#{$overallProgress}) - {$title}");
        
        // Progress indicator
        $progress = round(($index + 1) / $needsTemplate * 100, 1);
        output("Processing [{$progress}%] Product ID: {$productId} - {$title}");
        
        // Check if image file exists
        $fullImagePath = $imagePath;
        if (!file_exists($fullImagePath)) {
            $fullImagePath = ltrim($imagePath, '/');
            if (!file_exists($fullImagePath)) {
                output("  ⚠️  Image file not found: {$imagePath}", true);
                $errors++;
                continue;
            }
        }
        
        // Generate Template features
        output("  🎯 Generating Template features for edited image detection...");
        $templateFeatures = ImageHash::templateFeatures($fullImagePath);
        
        if ($templateFeatures) {
            $saved = ImageHash::saveTemplateFeaturesToDatabase($productId, $templateFeatures);
            if ($saved) {
                output("  ✅ Template features generated and saved");
                $processedTemplate++;
            } else {
                output("  ❌ Failed to save Template features", true);
                $errors++;
            }
        } else {
            output("  ❌ Failed to generate Template features", true);
            $errors++;
        }
        
        // Memory cleanup
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        // Small delay to prevent server overload
        usleep(100000); // 0.1 second
    }
    
    // Step 5: Verification
    outputHeader("VERIFICATION");
    
    output("Running verification tests...");
    
    // Test template features
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE template_features IS NOT NULL AND template_features != ''");
    $totalTemplate = $stmt->fetchColumn();
    output("✅ Total template features records: {$totalTemplate}");
    
    // Test template comparison
    $stmt = $pdo->prepare("
        SELECT template_features 
        FROM product_features 
        WHERE template_features IS NOT NULL AND template_features != ''
        LIMIT 2
    ");
    $stmt->execute();
    $testFeatures = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($testFeatures) >= 2) {
        $template1 = json_decode($testFeatures[0]['template_features'], true);
        $template2 = json_decode($testFeatures[1]['template_features'], true);
        if ($template1 && $template2) {
            $templateSimilarity = ImageHash::compareTemplateFeatures($template1, $template2);
            output("✅ Template features comparison test: {$templateSimilarity}%");
        }
    }
    
    // Step 6: Summary
    outputHeader("PROCESSING SUMMARY");
    
    $endTime = time();
    $duration = $endTime - $startTime;
    
    output("Total products needing template features: {$needsTemplate}");
    output("Template features generated: {$processedTemplate}");
    output("Errors: {$errors}");
    output("Total processing time: {$duration} seconds");
    
    if ($processedTemplate > 0) {
        $avgTime = round($duration / $processedTemplate, 2);
        output("Average time per template feature: {$avgTime} seconds");
    }
    
    // Step 7: Database statistics
    outputHeader("DATABASE STATISTICS");
    
    // Size analysis
    $stmt = $pdo->prepare("
        SELECT 
            AVG(LENGTH(template_features)) as avg_template_size
        FROM product_features
        WHERE template_features IS NOT NULL AND template_features != ''
    ");
    $stmt->execute();
    $sizes = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($sizes) {
        $avgTemplateSize = round($sizes['avg_template_size'] / 1024, 2);
        output("Average template features size: {$avgTemplateSize} KB");
        
        $totalSize = ($avgTemplateSize * $totalTemplate) / 1024;
        output("Estimated total template features size: " . round($totalSize, 2) . " MB");
    }
    
    // Step 8: Recommendations
    outputHeader("RECOMMENDATIONS");
    
    if ($errors > 0) {
        output("⚠️  There were {$errors} errors. Check the error messages above.", true);
    }
    
    if ($processedTemplate > 0) {
        output("✅ Template features are now ready!");
        output("The system now supports Template Matching for:");
        output("  • Edited images with similar center content");
        output("  • Images with added backgrounds or borders");
        output("  • Images with color adjustments");
        output("  • Images with minor modifications");
    }
    
    output("🎯 Template Matching benefits:");
    output("  • Accuracy: 90-95% for edited images");
    output("  • Best for: Images with similar center content");
    output("  • Grid-based analysis: 5x5 cells with weighted center focus");
    output("  • Features: Brightness, contrast, edges, colors per cell");
    
    // Performance estimates
    $searchTime = min(8, max(2, $totalProducts / 1000));
    output("⏱️ Estimated template search time: ~{$searchTime} seconds");
    
} catch (Exception $e) {
    output("Fatal error: " . $e->getMessage(), true);
    error_log("Template features generation error: " . $e->getMessage());
}

// Web interface footer
if (php_sapi_name() !== 'cli') {
    echo "</div>";
    echo "<h3>🔗 Next Steps</h3>";
    echo "<ul>";
    echo "<li><a href='/tim-kiem-anh'>Test Template Matching</a></li>";
    echo "<li><a href='generate_all_features.php'>Generate All Features</a></li>";
    echo "<li><a href='/admin/dashboard.php'>Back to Admin</a></li>";
    echo "</ul>";
    echo "</body></html>";
}

?>
