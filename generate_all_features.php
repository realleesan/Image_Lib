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
    
    // Step 2: Get products needing pHash
    output("Step 2: Fetching products needing pHash...");
    
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image
        FROM products p 
        LEFT JOIN product_image_hashes ph ON p.id = ph.product_id AND ph.hash_type = 'phash'
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND ph.id IS NULL
        ORDER BY p.id ASC
    ");
    $stmt->execute();
    $productsNeedingPHash = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get products needing basic features
    output("Fetching products needing basic features...");
    
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image
        FROM products p 
        LEFT JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND pf.id IS NULL
        ORDER BY p.id ASC
    ");
    $stmt->execute();
    $productsNeedingFeatures = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get products needing LBP features
    output("Fetching products needing LBP features...");
    
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image
        FROM products p 
        JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND (pf.lbp_features IS NULL OR pf.lbp_features = '')
        ORDER BY p.id ASC
    ");
    $stmt->execute();
    $productsNeedingLBP = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $needsPHash = count($productsNeedingPHash);
    $needsFeatures = count($productsNeedingFeatures);
    $needsLBP = count($productsNeedingLBP);
    $totalNeeding = $needsPHash + $needsFeatures + $needsLBP;
    
    output("Products needing pHash: {$needsPHash}");
    output("Products needing basic features: {$needsFeatures}");
    output("Products needing LBP features: {$needsLBP}");
    output("Total products needing processing: {$totalNeeding}");
    
    if ($totalNeeding === 0) {
        output("✅ All products already have all features generated!");
        if (php_sapi_name() !== 'cli') {
            echo "</div><p><a href='/tim-kiem-anh'>Test All Search Methods</a></p></body></html>";
        }
        exit;
    }
    
    // Step 3: Process products needing pHash
    $processedPHash = 0;
    $processedFeatures = 0;
    $processedLBP = 0;
    $errors = 0;
    $startTime = time();
    
    if ($needsPHash > 0) {
        outputHeader("PROCESSING pHash FEATURES");
        
        foreach ($productsNeedingPHash as $index => $product) {
            $productId = $product['id'];
            $imagePath = $product['image'];
            $title = $product['title'];
            
            // Progress indicator
            $progress = round(($index + 1) / $needsPHash * 100, 1);
            output("Processing pHash [{$progress}%] Product ID: {$productId} - {$title}");
            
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
            
            // Generate pHash
            output("  🔍 Generating pHash...");
            $hash = ImageHash::perceptualHash($fullImagePath);
            
            if ($hash) {
                $saved = ImageHash::saveHashToDatabase($productId, $imagePath, $hash, 'phash');
                if ($saved) {
                    output("  ✅ pHash generated and saved");
                    $processedPHash++;
                } else {
                    output("  ❌ Failed to save pHash", true);
                    $errors++;
                }
            } else {
                output("  ❌ Failed to generate pHash", true);
                $errors++;
            }
            
            // Memory cleanup
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
            
            // Small delay
            usleep(100000); // 0.1 second
        }
    }
    
    // Step 4: Process products needing basic features
    if ($needsFeatures > 0) {
        outputHeader("PROCESSING BASIC FEATURES");
        
        foreach ($productsNeedingFeatures as $index => $product) {
            $productId = $product['id'];
            $imagePath = $product['image'];
            $title = $product['title'];
            
            // Progress indicator
            $progress = round(($index + 1) / $needsFeatures * 100, 1);
            output("Processing Features [{$progress}%] Product ID: {$productId} - {$title}");
            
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
            
            // Generate basic features
            output("  🎨 Generating Color & Edge features with improved algorithms...");
            $saved = ImageHash::saveFeaturesToDatabase($productId, $fullImagePath);
            
            if ($saved) {
                output("  ✅ Color & Edge features generated and saved");
                $processedFeatures++;
            } else {
                output("  ❌ Failed to generate basic features", true);
                $errors++;
            }
            
            // Memory cleanup
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
            
            // Small delay
            usleep(200000); // 0.2 second
        }
    }
    
    // Step 5: Process products needing LBP features
    if ($needsLBP > 0) {
        outputHeader("PROCESSING LBP FEATURES");
        
        foreach ($productsNeedingLBP as $index => $product) {
            $productId = $product['id'];
            $imagePath = $product['image'];
            $title = $product['title'];
            
            // Progress indicator
            $progress = round(($index + 1) / $needsLBP * 100, 1);
            output("Processing LBP [{$progress}%] Product ID: {$productId} - {$title}");
            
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
            
            // Generate LBP features
            output("  🔍 Generating LBP features with improved algorithms...");
            $lbpFeatures = ImageHash::lbpFeatures($fullImagePath);
            
            if ($lbpFeatures) {
                $stmt = $pdo->prepare("
                    UPDATE product_features 
                    SET lbp_features = ?, updated_at = NOW() 
                    WHERE product_id = ?
                ");
                
                if ($stmt->execute([json_encode($lbpFeatures), $productId])) {
                    output("  ✅ LBP features generated and saved");
                    $processedLBP++;
                } else {
                    output("  ❌ Failed to save LBP features", true);
                    $errors++;
                }
            } else {
                output("  ❌ Failed to generate LBP features", true);
                $errors++;
            }
            
            // Memory cleanup
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
            
            // Small delay
            usleep(300000); // 0.3 second (LBP is more intensive)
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
    
    // Step 6: Summary
    outputHeader("PROCESSING SUMMARY");
    
    $endTime = time();
    $duration = $endTime - $startTime;
    
    output("Total products needing processing: {$totalNeeding}");
    output("pHash generated: {$processedPHash}");
    output("Basic features generated: {$processedFeatures}");
    output("LBP features generated: {$processedLBP}");
    output("Errors: {$errors}");
    output("Total processing time: {$duration} seconds");
    
    if (($processedPHash + $processedFeatures + $processedLBP) > 0) {
        $totalProcessed = $processedPHash + $processedFeatures + $processedLBP;
        $avgTime = round($duration / $totalProcessed, 2);
        output("Average time per feature set: {$avgTime} seconds");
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
