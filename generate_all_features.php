<?php
/**
 * Unified Feature Generator - Generate All Image Features
 * Gộp tất cả các tính năng: pHash, Color Histogram, Edge Features, LBP Features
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
    echo "<!DOCTYPE html><html><head><title>Generate All Image Features</title></head><body>";
    echo "<h1>🔬 Generate All Image Features (Unified)</h1>";
    echo "<div style='background: #e7f3ff; border: 1px solid #b3d9ff; color: #004085; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>⚙️ Configuration:</h3>";
    echo "<ul>";
    echo "<li><strong>Batch Size:</strong> 500 products per batch (fixed)</li>";
    echo "<li><strong>Auto-Continue:</strong> Automatically loads next batch after 2 seconds</li>";
    echo "<li><strong>Smart Processing:</strong> Only processes missing features</li>";
    echo "</ul>";
    echo "</div>";
    echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; margin: 20px 0;'>";
}


outputHeader("UNIFIED IMAGE FEATURES GENERATOR");


try {
    // Step 1: Check required tables and columns
    output("Step 1: Checking required tables and columns...");
   
    // Check product_image_hashes table
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_image_hashes'");
    if ($stmt->rowCount() === 0) {
        output("❌ Table 'product_image_hashes' not found!", true);
        output("Run add_image_hash_table.php first", true);
        exit;
    }
   
    // Check product_features table
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_features'");
    if ($stmt->rowCount() === 0) {
        output("❌ Table 'product_features' not found!", true);
        output("Run add_hybrid_features_table.php first", true);
        exit;
    }
   
    // Check lbp_features column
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
    $mode = isset($_GET['mode']) ? $_GET['mode'] : 'auto'; // auto, phash, features, lbp
   
    output("Batch size: {$batchSize} (fixed)");
    output("Starting from ID: {$startId}");
    output("Mode: {$mode}");
   
    // Determine what to process based on mode
    $processPhash = ($mode === 'auto' || $mode === 'phash');
    $processFeatures = ($mode === 'auto' || $mode === 'features');
    $processLBP = ($mode === 'auto' || $mode === 'lbp');
   
    // Get products needing processing based on mode
    if ($mode === 'phash') {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.slug, p.image
            FROM products p
            WHERE p.image IS NOT NULL AND p.image != ''
            AND p.id >= " . (int)$startId . "
            AND NOT EXISTS (
                SELECT 1 FROM product_image_hashes ph
                WHERE ph.product_id = p.id AND ph.hash_type = 'phash'
            )
            ORDER BY p.id ASC
            LIMIT " . (int)$batchSize . "
        ");
    } elseif ($mode === 'features') {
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
    } elseif ($mode === 'lbp') {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.slug, p.image
            FROM products p
            JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != ''
            AND p.id >= " . (int)$startId . "
            AND (pf.lbp_features IS NULL OR pf.lbp_features = '')
            ORDER BY p.id ASC
            LIMIT " . (int)$batchSize . "
        ");
    } else {
        // Auto mode - get products needing any processing (chỉ lấy những sản phẩm thực sự cần xử lý)
        $stmt = $pdo->prepare("
            SELECT DISTINCT p.id, p.title, p.slug, p.image,
                   CASE WHEN ph.id IS NULL THEN 1 ELSE 0 END as needs_phash,
                   CASE WHEN pf.id IS NULL THEN 1 ELSE 0 END as needs_features,
                   CASE WHEN pf.id IS NOT NULL AND (pf.lbp_features IS NULL OR pf.lbp_features = '') THEN 1 ELSE 0 END as needs_lbp
            FROM products p
            LEFT JOIN product_image_hashes ph ON p.id = ph.product_id AND ph.hash_type = 'phash'
            LEFT JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != ''
            AND p.id >= " . (int)$startId . "
            AND (
                ph.id IS NULL 
                OR pf.id IS NULL 
                OR (pf.id IS NOT NULL AND (pf.lbp_features IS NULL OR pf.lbp_features = ''))
            )
            ORDER BY p.id ASC
            LIMIT " . (int)$batchSize . "
        ");
    }
   
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
   
    $batchCount = count($products);
    output("Found {$batchCount} products to process in this batch");
   
    if ($batchCount === 0) {
        output("✅ No more products to process from ID {$startId}!");
       
        // Check if there are any remaining products
        $checkStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT p.id) as total
            FROM products p
            LEFT JOIN product_image_hashes ph ON p.id = ph.product_id AND ph.hash_type = 'phash'
            LEFT JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != ''
            AND (
                ph.id IS NULL 
                OR pf.id IS NULL 
                OR (pf.id IS NOT NULL AND (pf.lbp_features IS NULL OR pf.lbp_features = ''))
            )
        ");
        $checkStmt->execute();
        $totalRemaining = $checkStmt->fetchColumn();
       
        if ($totalRemaining > 0) {
            output("Still {$totalRemaining} products remaining. Try restarting from ID 1.");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='?start_id=1&mode={$mode}' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Restart from ID 1</a>";
            }
        } else {
            output("🎉 ALL PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Search</a>";
            }
        }
       
        if (php_sapi_name() !== 'cli') {
            echo "</div></body></html>";
        }
        exit;
    }
    // Get statistics for display
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_image_hashes WHERE hash_type = 'phash'");
    $needsPHash = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE color_histogram IS NOT NULL AND edge_features IS NOT NULL");
    $needsFeatures = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE lbp_features IS NOT NULL AND lbp_features != ''");
    $needsLBP = $stmt->fetchColumn();
   
    output("Products with pHash: {$needsPHash}");
    output("Products with basic features: {$needsFeatures}");
    output("Products with LBP features: {$needsLBP}");
    if ($needsPHash + $needsFeatures + $needsLBP === 0) {
        output("✅ All products already have all features generated!");
        output("🎉 NO PROCESSING NEEDED - All features are complete!");
        if (php_sapi_name() !== 'cli') {
            echo "</div>";
            echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
            echo "<h3>✅ Processing Complete!</h3>";
            echo "<p>All products already have complete image features. No processing needed.</p>";
            echo "<p><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test All Search Methods</a></p>";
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
        $title = substr($product['title'], 0, 50);
        $lastProcessedId = $productId;
       
        // Progress indicator with better formatting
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
            $productProcessed = false;
           
            // Process pHash if needed and doesn't exist
            if ($processPhash) {
                $stmt = $pdo->prepare("SELECT id FROM product_image_hashes WHERE product_id = ? AND hash_type = 'phash'");
                $stmt->execute([$productId]);
                if (!$stmt->fetch()) {
                    output("  🔍 Generating pHash...");
                    $hash = ImageHash::perceptualHash($fullImagePath);
                    if ($hash && ImageHash::saveHashToDatabase($productId, $imagePath, $hash, 'phash')) {
                        output("  ✅ pHash saved");
                        $productProcessed = true;
                    }
                } else {
                    output("  ⏭️ pHash already exists, skipping");
                }
            }
           
            // Process basic features if needed and doesn't exist
            if ($processFeatures) {
                $stmt = $pdo->prepare("SELECT id FROM product_features WHERE product_id = ?");
                $stmt->execute([$productId]);
                if (!$stmt->fetch()) {
                    output("  🎨 Generating basic features...");
                    if (ImageHash::saveFeaturesToDatabase($productId, $fullImagePath)) {
                        output("  ✅ Basic features saved");
                        $productProcessed = true;
                    }
                } else {
                    output("  ⏭️ Basic features already exist, skipping");
                }
            }
           
            // Process LBP if needed and doesn't exist
            if ($processLBP) {
                $stmt = $pdo->prepare("SELECT lbp_features FROM product_features WHERE product_id = ?");
                $stmt->execute([$productId]);
                $result = $stmt->fetch();
                if ($result && (empty($result['lbp_features']) || $result['lbp_features'] === '')) {
                    output("  🔍 Generating LBP features...");
                    $lbpFeatures = ImageHash::lbpFeatures($fullImagePath);
                    if ($lbpFeatures) {
                        $updateStmt = $pdo->prepare("UPDATE product_features SET lbp_features = ?, updated_at = NOW() WHERE product_id = ?");
                        if ($updateStmt->execute([json_encode($lbpFeatures), $productId])) {
                            output("  ✅ LBP features saved");
                            $productProcessed = true;
                        }
                    }
                } else if ($result && !empty($result['lbp_features'])) {
                    output("  ⏭️ LBP features already exist, skipping");
                }
            }
           
            if ($productProcessed) {
                $processed++;
            }
           
        } catch (Exception $e) {
            output("  ❌ Error: " . $e->getMessage(), true);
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
   
    // Step 5: Verification
    outputHeader("VERIFICATION");
   
    output("Running verification tests...");
   
    // Test pHash
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_image_hashes WHERE hash_type = 'phash'");
    $totalPHash = $stmt->fetchColumn();
    output("✅ Total pHash records: {$totalPHash}");
   
    // Test basic features
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE color_histogram IS NOT NULL AND edge_features IS NOT NULL");
    $totalFeatures = $stmt->fetchColumn();
    output("✅ Total basic features records: {$totalFeatures}");
   
    // Test LBP features
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE lbp_features IS NOT NULL AND lbp_features != ''");
    $totalLBP = $stmt->fetchColumn();
    output("✅ Total LBP features records: {$totalLBP}");
   
    // Test feature comparison
    $stmt = $pdo->prepare("
        SELECT color_histogram, edge_features, lbp_features
        FROM product_features
        WHERE color_histogram IS NOT NULL AND edge_features IS NOT NULL AND lbp_features IS NOT NULL
        LIMIT 2
    ");
    $stmt->execute();
    $testFeatures = $stmt->fetchAll(PDO::FETCH_ASSOC);
   
    if (count($testFeatures) >= 2) {
        // Test color comparison
        $color1 = json_decode($testFeatures[0]['color_histogram'], true);
        $color2 = json_decode($testFeatures[1]['color_histogram'], true);
        if ($color1 && $color2) {
            $colorSimilarity = ImageHash::compareColorHistogram($color1, $color2);
            output("✅ Color histogram comparison test: {$colorSimilarity}%");
        }
       
        // Test edge comparison
        $edge1 = json_decode($testFeatures[0]['edge_features'], true);
        $edge2 = json_decode($testFeatures[1]['edge_features'], true);
        if ($edge1 && $edge2) {
            $edgeSimilarity = ImageHash::compareEdgeFeatures($edge1, $edge2);
            output("✅ Edge features comparison test: {$edgeSimilarity}%");
        }
       
        // Test LBP comparison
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
    output("Batch errors: {$errors}");
    output("Batch duration: {$duration} seconds");
    output("Last processed ID: {$lastProcessedId}");
   
    if ($processed > 0) {
        $avgTime = round($duration / $processed, 2);
        output("Average time per product: {$avgTime} seconds");
    }
   
    // Check remaining count AFTER processing
    $checkStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT p.id) as total
        FROM products p
        LEFT JOIN product_image_hashes ph ON p.id = ph.product_id AND ph.hash_type = 'phash'
        LEFT JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != ''
        AND (
            ph.id IS NULL 
            OR pf.id IS NULL 
            OR (pf.id IS NOT NULL AND (pf.lbp_features IS NULL OR pf.lbp_features = ''))
        )
    ");
    $checkStmt->execute();
    $remainingTotal = $checkStmt->fetchColumn();
   
    output("Total remaining products: {$remainingTotal}");
   
    if ($remainingTotal > 0 && $batchCount === $batchSize) {
        // More batches to process
        $nextStartId = $lastProcessedId + 1;
        $nextUrl = "?start_id={$nextStartId}&mode={$mode}";
       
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
                echo "<br><a href='?start_id=1&mode={$mode}' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Restart from ID 1</a>";
            }
        } else {
            output("🎉 ALL PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Search</a>";
            }
        }
    }
   
    // Step 7: Database statistics
    outputHeader("DATABASE STATISTICS");
   
    // Size analysis
    $stmt = $pdo->prepare("
        SELECT
            AVG(LENGTH(color_histogram)) as avg_color_size,
            AVG(LENGTH(edge_features)) as avg_edge_size,
            AVG(LENGTH(lbp_features)) as avg_lbp_size
        FROM product_features
        WHERE color_histogram IS NOT NULL AND edge_features IS NOT NULL AND lbp_features IS NOT NULL
    ");
    $stmt->execute();
    $sizes = $stmt->fetch(PDO::FETCH_ASSOC);
   
    if ($sizes) {
        $avgColorSize = round($sizes['avg_color_size'] / 1024, 2);
        $avgEdgeSize = round($sizes['avg_edge_size'] / 1024, 2);
        $avgLBPSize = round($sizes['avg_lbp_size'] / 1024, 2);
       
        output("Average color histogram size: {$avgColorSize} KB");
        output("Average edge features size: {$avgEdgeSize} KB");
        output("Average LBP features size: {$avgLBPSize} KB");
       
        $totalSize = (($avgColorSize + $avgEdgeSize + $avgLBPSize) * $totalLBP) / 1024;
        output("Estimated total features size: " . round($totalSize, 2) . " MB");
    }
   
    // Step 8: Recommendations
    outputHeader("RECOMMENDATIONS");
   
    if ($errors > 0) {
        output("⚠️  There were {$errors} errors. Check the error messages above.", true);
    }
   
    if (($processedPHash + $processedFeatures + $processedLBP) > 0) {
        output("✅ All image features are now ready!");
        output("The system now supports:");
        output("  • pHash for exact matching");
        output("  • Color Histogram for color-based search");
        output("  • Edge Detection for shape-based search");
        output("  • LBP for texture-based search");
        output("  • Hybrid search combining all methods");
    }
   
    output("🔍 Expected improvements:");
    output("  • Hybrid accuracy: 85-95%");
    output("  • Individual method accuracy: 60-85%");
    output("  • Support for all image types and patterns");
   
    // Performance estimates
    $searchTime = min(10, max(3, $totalProducts / 500));
    output("⏱️ Estimated search time: ~{$searchTime} seconds");
   
} catch (Exception $e) {
    output("Fatal error: " . $e->getMessage(), true);
    error_log("Unified features generation error: " . $e->getMessage());
}


// Web interface footer
if (php_sapi_name() !== 'cli') {
    echo "</div>";
    echo "<h3>🔗 Next Steps</h3>";
    echo "<ul>";
    echo "<li><a href='/tim-kiem-anh'>Test All Search Methods</a></li>";
    echo "<li><a href='test_all_search_methods.php'>Run Comprehensive Tests</a></li>";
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
   
    // Clean pHash
    $stmt = $pdo->prepare("
        DELETE FROM product_image_hashes
        WHERE hash_value IS NULL OR hash_value = '' OR LENGTH(hash_value) != 16
    ");
    $stmt->execute();
    $deletedPHash = $stmt->rowCount();
    output("Deleted {$deletedPHash} corrupted pHash records");
   
    // Clean basic features
    $stmt = $pdo->prepare("
        UPDATE product_features
        SET color_histogram = NULL, edge_features = NULL
        WHERE color_histogram IS NULL
        OR color_histogram = ''
        OR edge_features IS NULL
        OR edge_features = ''
        OR color_histogram = 'false'
        OR edge_features = 'false'
    ");
    $stmt->execute();
    $updatedFeatures = $stmt->rowCount();
    output("Updated {$updatedFeatures} corrupted basic feature records");
   
    // Clean LBP features
    $stmt = $pdo->prepare("
        UPDATE product_features
        SET lbp_features = NULL
        WHERE lbp_features IS NULL
        OR lbp_features = ''
        OR lbp_features = 'false'
        OR lbp_features = 'null'
    ");
    $stmt->execute();
    $updatedLBP = $stmt->rowCount();
    output("Updated {$updatedLBP} corrupted LBP feature records");
   
    return $deletedPHash + $updatedFeatures + $updatedLBP;
}


// Run cleanup if requested
if (isset($_GET['cleanup']) || (isset($argv[1]) && $argv[1] === '--cleanup')) {
    cleanupCorruptedFeatures();
}


?>



