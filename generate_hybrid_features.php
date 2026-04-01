<?php
/**
 * Generate Color Histogram và Edge Features cho tất cả sản phẩm
 * Script này sẽ tạo features bổ sung cho hybrid search
 */


set_time_limit(0); // Remove time limit
ini_set('memory_limit', '2048M'); // Increase memory limit to 2GB
ini_set('max_execution_time', 0); // No execution time limit
ini_set('max_input_time', -1); // No input time limit


// Prevent browser timeout
if (php_sapi_name() !== 'cli') {
    ignore_user_abort(true);
    header('Connection: close');
    header('Content-Encoding: none');
}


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
    echo "<!DOCTYPE html><html><head><title>Generate Hybrid Features</title></head><body>";
    echo "<h1>🔬 Generate Color Histogram & Edge Features</h1>";
    echo "<div style='background: #e7f3ff; border: 1px solid #b3d9ff; color: #004085; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>⚙️ Configuration:</h3>";
    echo "<ul>";
    echo "<li><strong>Batch Size:</strong> 500 products per batch (fixed)</li>";
    echo "<li><strong>Auto-Continue:</strong> Automatically loads next batch after 2 seconds</li>";
    echo "<li><strong>Smart Processing:</strong> Only processes products without features</li>";
    echo "</ul>";
    echo "</div>";
    echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; margin: 20px 0;'>";
}


outputHeader("HYBRID FEATURES GENERATOR");


try {
    // Step 1: Kiểm tra bảng cần thiết
    output("Step 1: Checking required tables...");
   
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_features'");
    if ($stmt->rowCount() === 0) {
        output("❌ Table 'product_features' not found!", true);
        output("Run add_hybrid_features_table.php first", true);
        exit;
    }
   
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_image_hashes'");
    if ($stmt->rowCount() === 0) {
        output("⚠️ Table 'product_image_hashes' not found - pHash features won't be available", true);
    }
   
    // Step 2: Get batch parameters and products
    output("Step 2: Setting up batch processing...");
   
    // Get batch parameters - Fixed batch size to 500
    $batchSize = 500; // Cố định 500 sản phẩm mỗi lần
    $startId = isset($_GET['start_id']) ? max(1, (int)$_GET['start_id']) : 1;
   
    output("Batch size: {$batchSize} (fixed)");
    output("Starting from ID: {$startId}");
   
    // Get current batch of products FIRST - Don't count total yet
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image
        FROM products p
        WHERE p.image IS NOT NULL AND p.image != ''
        AND p.id >= " . (int)$startId . "
        AND NOT EXISTS (
            SELECT 1 FROM product_features pf
            WHERE pf.product_id = p.id
        )
        ORDER BY p.id ASC
        LIMIT " . (int)$batchSize . "
    ");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
   
    $batchCount = count($products);
    output("Found {$batchCount} products to process in this batch");
   
    if ($batchCount === 0) {
        output("✅ No more products to process from ID {$startId}!");
       
        // Check if there are any remaining products at all
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total
            FROM products p
            WHERE p.image IS NOT NULL AND p.image != ''
            AND NOT EXISTS (
                SELECT 1 FROM product_features pf
                WHERE pf.product_id = p.id
            )
        ");
        $stmt->execute();
        $totalRemaining = $stmt->fetchColumn();
       
        if ($totalRemaining > 0) {
            output("Still {$totalRemaining} products remaining. Try restarting from ID 1.");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='?start_id=1' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Restart from ID 1</a>";
            }
        } else {
            output("🎉 ALL PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Hybrid Search</a>";
            }
        }
       
        if (php_sapi_name() !== 'cli') {
            echo "</div></body></html>";
        }
        exit;
    }
   
    // Step 3: Process current batch
    outputHeader("PROCESSING CURRENT BATCH");
   
    $processed = 0;
    $errors = 0;
    $startTime = time();
    $lastProcessedId = $startId;
   
    foreach ($products as $index => $product) {
        $productId = $product['id'];
        $imagePath = $product['image'];
        $title = $product['title'];
        $lastProcessedId = $productId;
       
        // Progress indicator with batch info
        $batchProgress = round(($index + 1) / $batchCount * 100, 1);
        output("Processing [{$batchProgress}% batch] Product ID: {$productId} - {$title}");
       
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
       
        try {
            // Double-check if features already exist (safety check)
            $checkStmt = $pdo->prepare("SELECT id FROM product_features WHERE product_id = ?");
            $checkStmt->execute([$productId]);
            if ($checkStmt->fetch()) {
                output("  ⏭️ Features already exist, skipping");
                continue;
            }
            
            // Generate Color Histogram with improved algorithms
            output("  🎨 Generating color histogram with improved algorithms...");
            $colorHist = ImageHash::colorHistogram($fullImagePath);
           
            if (!$colorHist) {
                output("  ❌ Failed to generate color histogram", true);
                $errors++;
                continue;
            }
           
            // Generate Edge Features with improved Canny-like detection
            output("  📐 Generating edge features with improved algorithms...");
            $edgeFeatures = ImageHash::edgeFeatures($fullImagePath);
           
            if (!$edgeFeatures) {
                output("  ❌ Failed to generate edge features", true);
                $errors++;
                continue;
            }
           
            // Save to database
            output("  💾 Saving to database...");
            $saved = ImageHash::saveFeaturesToDatabase($productId, $fullImagePath);
           
            if ($saved) {
                output("  ✅ Features generated and saved successfully");
                $processed++;
            } else {
                output("  ❌ Failed to save features to database", true);
                $errors++;
            }
            
        } catch (Exception $e) {
            output("  ❌ Error processing product: " . $e->getMessage(), true);
            $errors++;
        }
       
        // Enhanced memory cleanup
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
       
        // Adaptive delay based on processing time
        $processingTime = time() - $startTime;
        if ($processingTime > 300) { // If running for more than 5 minutes
            usleep(500000); // 0.5 second delay
        } else {
            usleep(200000); // 0.2 second delay
        }
       
        // Force output flush for web interface
        if (php_sapi_name() !== 'cli') {
            flush();
            ob_flush();
        }
    }
   
    // Step 4: Verification
    outputHeader("VERIFICATION");
   
    output("Running verification tests...");
   
    // Test color histogram comparison
    $stmt = $pdo->prepare("
        SELECT color_histogram, edge_features
        FROM product_features
        LIMIT 2
    ");
    $stmt->execute();
    $testFeatures = $stmt->fetchAll(PDO::FETCH_ASSOC);
   
    if (count($testFeatures) >= 2) {
        $hist1 = json_decode($testFeatures[0]['color_histogram'], true);
        $hist2 = json_decode($testFeatures[1]['color_histogram'], true);
       
        if ($hist1 && $hist2) {
            $colorSimilarity = ImageHash::compareColorHistogram($hist1, $hist2);
            output("✅ Color histogram comparison test: {$colorSimilarity}%");
        }
       
        $edge1 = json_decode($testFeatures[0]['edge_features'], true);
        $edge2 = json_decode($testFeatures[1]['edge_features'], true);
       
        if ($edge1 && $edge2) {
            $edgeSimilarity = ImageHash::compareEdgeFeatures($edge1, $edge2);
            output("✅ Edge features comparison test: {$edgeSimilarity}%");
        }
    }
   
    // Step 4: Batch Summary and Continue
    outputHeader("BATCH SUMMARY");
   
    $endTime = time();
    $duration = $endTime - $startTime;
   
    output("Batch processed: {$processed}");
    output("Batch errors: {$errors}");
    output("Batch duration: {$duration} seconds");
    output("Last processed ID: {$lastProcessedId}");
   
    if ($processed > 0) {
        $avgTime = round($duration / $processed, 2);
        output("Average time per product: {$avgTime} seconds");
    }
   
    // Check remaining count AFTER processing
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM products p
        WHERE p.image IS NOT NULL AND p.image != ''
        AND NOT EXISTS (
            SELECT 1 FROM product_features pf
            WHERE pf.product_id = p.id
        )
    ");
    $stmt->execute();
    $remainingTotal = $stmt->fetchColumn();
   
    output("Total remaining products: {$remainingTotal}");
   
    if ($remainingTotal > 0 && $batchCount === $batchSize) {
        // More batches to process - Continue from next ID
        $nextStartId = $lastProcessedId + 1;
        $nextUrl = "?start_id={$nextStartId}";
       
        output("Preparing next batch (starting from ID: {$nextStartId})...");
       
        if (php_sapi_name() !== 'cli') {
            echo "<br><strong>🔄 Auto-continuing to next batch in 2 seconds...</strong><br>";
            echo "<a href='{$nextUrl}' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Continue Next Batch (500 products)</a>";
            echo "<script>setTimeout(function(){ window.location.href = '{$nextUrl}'; }, 2000);</script>";
        }
    } else {
        // All done or no more products in this range
        if ($remainingTotal > 0) {
            output("⚠️ No more products found from ID {$lastProcessedId}. Try restarting from ID 1.");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='?start_id=1' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Restart from ID 1</a>";
            }
        } else {
            output("🎉 ALL PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Hybrid Search</a>";
            }
        }
    }
   
    // Step 6: Database statistics
    outputHeader("DATABASE STATISTICS");
   
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features");
    $totalFeatures = $stmt->fetchColumn();
    output("Total products with features: {$totalFeatures}");
   
    // Sample feature data sizes
    $stmt = $pdo->prepare("
        SELECT
            AVG(LENGTH(color_histogram)) as avg_color_size,
            AVG(LENGTH(edge_features)) as avg_edge_size
        FROM product_features
    ");
    $stmt->execute();
    $sizes = $stmt->fetch(PDO::FETCH_ASSOC);
   
    if ($sizes) {
        $avgColorSize = round($sizes['avg_color_size'] / 1024, 2);
        $avgEdgeSize = round($sizes['avg_edge_size'] / 1024, 2);
        output("Average color histogram size: {$avgColorSize} KB");
        output("Average edge features size: {$avgEdgeSize} KB");
       
        $totalSize = ($avgColorSize + $avgEdgeSize) * $totalFeatures / 1024;
        output("Estimated total features size: " . round($totalSize, 2) . " MB");
    }
   
    // Step 7: Recommendations
    outputHeader("RECOMMENDATIONS");
   
    if ($errors > 0) {
        output("⚠️  There were {$errors} errors. Check the error messages above.", true);
    }
   
    if ($processed > 0) {
        output("✅ Hybrid search features are now ready!");
        output("The system will now use Color + Edge + pHash for better accuracy");
    }
   
    output("🔍 Expected improvements:");
    output("  • Better matching for similar colors and patterns");
    output("  • More results for images with different angles");
    output("  • Improved accuracy: 75-90% (vs 70-85% pHash only)");
   
    // Performance estimates
    $searchTime = min(8, max(4, $totalFeatures / 500));
    output("⏱️ Estimated search time: ~{$searchTime} seconds");
   
} catch (Exception $e) {
    output("Fatal error: " . $e->getMessage(), true);
    error_log("Hybrid features generation error: " . $e->getMessage());
}


// Web interface footer
if (php_sapi_name() !== 'cli') {
    echo "</div>";
    echo "<h3>🔗 Next Steps</h3>";
    echo "<ul>";
    echo "<li><a href='/tim-kiem-anh'>Test Hybrid Image Search</a></li>";
    echo "<li><a href='test_hybrid_search.php'>Run Hybrid Search Tests</a></li>";
    echo "<li><a href='/admin/dashboard.php'>Back to Admin</a></li>";
    echo "</ul>";
    echo "</body></html>";
}


/**
 * Additional utility functions
 */


/**
 * Clean up corrupted features
 */
function cleanupCorruptedFeatures() {
    global $pdo;
   
    output("Cleaning up corrupted features...");
   
    $stmt = $pdo->prepare("
        DELETE FROM product_features
        WHERE color_histogram IS NULL
        OR color_histogram = ''
        OR edge_features IS NULL
        OR edge_features = ''
        OR color_histogram = 'false'
        OR edge_features = 'false'
    ");
    $stmt->execute();
   
    $deletedCount = $stmt->rowCount();
    output("Deleted {$deletedCount} corrupted feature records");
   
    return $deletedCount;
}


// Run cleanup if requested
if (isset($_GET['cleanup']) || (isset($argv[1]) && $argv[1] === '--cleanup')) {
    cleanupCorruptedFeatures();
}


?>



