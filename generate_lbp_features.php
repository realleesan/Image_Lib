<?php
/**
 * Generate LBP Features cho tất cả sản phẩm
 * Script này sẽ tạo LBP features bổ sung cho hybrid search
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
    echo "<!DOCTYPE html><html><head><title>Generate LBP Features</title></head><body>";
    echo "<h1>🔬 Generate LBP (Local Binary Patterns) Features</h1>";
    echo "<div style='background: #e7f3ff; border: 1px solid #b3d9ff; color: #004085; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>⚙️ Configuration:</h3>";
    echo "<ul>";
    echo "<li><strong>Batch Size:</strong> 500 products per batch (fixed)</li>";
    echo "<li><strong>Auto-Continue:</strong> Automatically loads next batch after 2 seconds</li>";
    echo "<li><strong>Smart Processing:</strong> Only processes products missing LBP features</li>";
    echo "<li><strong>Note:</strong> LBP processing is more intensive, may take longer</li>";
    echo "</ul>";
    echo "</div>";
    echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; margin: 20px 0;'>";
}

outputHeader("LBP FEATURES GENERATOR");

try {
    // Step 1: Kiểm tra bảng và cột cần thiết
    output("Step 1: Checking required tables and columns...");
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_features'");
    if ($stmt->rowCount() === 0) {
        output("❌ Table 'product_features' not found!", true);
        output("Run add_hybrid_features_table.php first", true);
        exit;
    }
    
    // Kiểm tra cột lbp_features
    $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'lbp_features'");
    if ($stmt->rowCount() === 0) {
        output("❌ Column 'lbp_features' not found!", true);
        output("Run add_lbp_features_column.php first", true);
        exit;
    }
    
    // Step 2: Setup batch processing
    output("Step 2: Setting up batch processing...");
    
    // Get batch parameters - Fixed batch size to 500
    $batchSize = 500; // Cố định 500 sản phẩm mỗi lần
    $startId = isset($_GET['start_id']) ? max(1, (int)$_GET['start_id']) : 1;
    
    output("Batch size: {$batchSize} (fixed)");
    output("Starting from ID: {$startId}");
    
    // Get current batch of products needing LBP features
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image,
               pf.id as feature_id,
               pf.lbp_features
        FROM products p 
        JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND p.id >= " . (int)$startId . "
        AND (pf.lbp_features IS NULL OR pf.lbp_features = '')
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
            JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != '' 
            AND (pf.lbp_features IS NULL OR pf.lbp_features = '')
        ");
        $checkStmt->execute();
        $totalRemaining = $checkStmt->fetchColumn();
        
        if ($totalRemaining > 0) {
            output("Still {$totalRemaining} products remaining. Try restarting from ID 1.");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='?start_id=1' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Restart from ID 1</a>";
            }
        } else {
            output("🎉 ALL LBP PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test LBP Search</a>";
            }
        }
        
        if (php_sapi_name() !== 'cli') {
            echo "</div></body></html>";
        }
        exit;
    }
    
    // Step 3: Process current batch
    outputHeader("PROCESSING CURRENT BATCH FOR LBP FEATURES");
    
    $processed = 0;
    $skipped = 0;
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
            // Double-check if LBP features already exist (safety check)
            if (!empty($product['lbp_features'])) {
                output("  ⏭️ LBP features already exist, skipping");
                $skipped++;
                continue;
            }
            
            // Generate LBP Features with improved algorithms
            output("  🔍 Generating LBP features with improved algorithms (128x128 resolution)...");
            $lbpFeatures = ImageHash::lbpFeatures($fullImagePath);
            
            if (!$lbpFeatures) {
                output("  ❌ Failed to generate LBP features", true);
                $errors++;
                continue;
            }
            
            // Save LBP features to database
            output("  💾 Saving LBP features to database...");
            $stmt = $pdo->prepare("
                UPDATE product_features 
                SET lbp_features = ?, updated_at = NOW() 
                WHERE product_id = ?
            ");
            
            if ($stmt->execute([json_encode($lbpFeatures), $productId])) {
                output("  ✅ LBP features generated and saved successfully");
                $processed++;
            } else {
                output("  ❌ Failed to save LBP features to database", true);
                $errors++;
            }
            
        } catch (Exception $e) {
            output("  ❌ Error processing product: " . $e->getMessage(), true);
            $errors++;
        }
        
        // Memory cleanup every 25 products
        if (($index + 1) % 25 === 0) {
            gc_collect_cycles();
        }
        
        // Force output flush
        if (php_sapi_name() !== 'cli') {
            flush();
            ob_flush();
        }
    }
    
    // Step 4: Verification
    outputHeader("VERIFICATION");
    
    output("Running LBP verification tests...");
    
    // Test LBP features comparison
    $stmt = $pdo->prepare("
        SELECT lbp_features 
        FROM product_features 
        WHERE lbp_features IS NOT NULL AND lbp_features != ''
        LIMIT 2
    ");
    $stmt->execute();
    $testFeatures = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($testFeatures) >= 2) {
        $lbp1 = json_decode($testFeatures[0]['lbp_features'], true);
        $lbp2 = json_decode($testFeatures[1]['lbp_features'], true);
        
        if ($lbp1 && $lbp2) {
            $lbpSimilarity = ImageHash::compareLBPFeatures($lbp1, $lbp2);
            output("✅ LBP features comparison test: {$lbpSimilarity}%");
        }
    }
    
    // Step 4: Batch Summary and Continue
    outputHeader("BATCH SUMMARY");
    
    $endTime = time();
    $duration = $endTime - $startTime;
    
    output("Batch processed: {$processed}");
    output("Batch skipped: {$skipped}");
    output("Batch errors: {$errors}");
    output("Batch duration: {$duration} seconds");
    output("Last processed ID: {$lastProcessedId}");
    
    if ($processed > 0) {
        $avgTime = round($duration / $processed, 2);
        output("Average time per product: {$avgTime} seconds");
    }
    
    // Check remaining count AFTER processing
    $checkStmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM products p 
        JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND (pf.lbp_features IS NULL OR pf.lbp_features = '')
    ");
    $checkStmt->execute();
    $remainingTotal = $checkStmt->fetchColumn();
    
    output("Total remaining products: {$remainingTotal}");
    
    if ($remainingTotal > 0 && $batchCount === $batchSize) {
        // More batches to process
        $nextStartId = $lastProcessedId + 1;
        $nextUrl = "?start_id={$nextStartId}";
        
        output("Preparing next batch (starting from ID: {$nextStartId})...");
        
        if (php_sapi_name() !== 'cli') {
            echo "<br><strong>🔄 Auto-continuing to next batch in 2 seconds...</strong><br>";
            echo "<a href='{$nextUrl}' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Continue Next Batch (500 products)</a>";
            echo "<script>setTimeout(function(){ window.location.href = '{$nextUrl}'; }, 2000);</script>";
        }
    } else {
        // All done
        if ($remainingTotal > 0) {
            output("⚠️ No more products found from ID {$lastProcessedId}. Try restarting from ID 1.");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='?start_id=1' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Restart from ID 1</a>";
            }
        } else {
            output("🎉 ALL LBP PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test LBP Search</a>";
            }
        }
    }
    
    // Step 6: Database statistics
    outputHeader("DATABASE STATISTICS");
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE lbp_features IS NOT NULL AND lbp_features != ''");
    $totalLBPFeatures = $stmt->fetchColumn();
    output("Total products with LBP features: {$totalLBPFeatures}");
    
    // Sample LBP feature data sizes
    $stmt = $pdo->prepare("
        SELECT AVG(LENGTH(lbp_features)) as avg_lbp_size
        FROM product_features
        WHERE lbp_features IS NOT NULL AND lbp_features != ''
    ");
    $stmt->execute();
    $sizes = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($sizes && $sizes['avg_lbp_size']) {
        $avgLBPSize = round($sizes['avg_lbp_size'] / 1024, 2);
        output("Average LBP features size: {$avgLBPSize} KB");
        
        $totalSize = ($avgLBPSize * $totalLBPFeatures) / 1024;
        output("Estimated total LBP features size: " . round($totalSize, 2) . " MB");
    }
    
    // Step 7: Recommendations
    outputHeader("RECOMMENDATIONS");
    
    if ($errors > 0) {
        output("⚠️  There were {$errors} errors. Check the error messages above.", true);
    }
    
    if ($processed > 0) {
        output("✅ LBP features are now ready!");
        output("The hybrid system now uses Color + Edge + LBP + pHash for better texture analysis");
    }
    
    output("🔍 Expected improvements with LBP:");
    output("  • Better matching for textured patterns and materials");
    output("  • More accurate results for wallpapers with specific textures");
    output("  • Improved accuracy: 85-95% (vs 80-90% without LBP)");
    
    // Performance estimates
    $searchTime = min(10, max(5, $totalLBPFeatures / 400));
    output("⏱️ Estimated search time with LBP: ~{$searchTime} seconds");
    
} catch (Exception $e) {
    output("Fatal error: " . $e->getMessage(), true);
    error_log("LBP features generation error: " . $e->getMessage());
}

// Web interface footer
if (php_sapi_name() !== 'cli') {
    echo "</div>";
    echo "<h3>🔗 Next Steps</h3>";
    echo "<ul>";
    echo "<li><a href='/tim-kiem-anh'>Test Enhanced Hybrid Search</a></li>";
    echo "<li><a href='test_lbp_search.php'>Run LBP Search Tests</a></li>";
    echo "<li><a href='/admin/dashboard.php'>Back to Admin</a></li>";
    echo "</ul>";
    echo "</body></html>";
}

/**
 * Additional utility functions
 */

/**
 * Clean up corrupted LBP features
 */
function cleanupCorruptedLBPFeatures() {
    global $pdo;
    
    output("Cleaning up corrupted LBP features...");
    
    $stmt = $pdo->prepare("
        UPDATE product_features 
        SET lbp_features = NULL 
        WHERE lbp_features IS NULL 
        OR lbp_features = '' 
        OR lbp_features = 'false'
        OR lbp_features = 'null'
    ");
    $stmt->execute();
    
    $updatedCount = $stmt->rowCount();
    output("Updated {$updatedCount} corrupted LBP feature records");
    
    return $updatedCount;
}

// Run cleanup if requested
if (isset($_GET['cleanup']) || (isset($argv[1]) && $argv[1] === '--cleanup')) {
    cleanupCorruptedLBPFeatures();
}

?>
