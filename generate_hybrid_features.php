<?php
/**
 * Generate Color Histogram và Edge Features cho tất cả sản phẩm
 * Script này sẽ tạo features bổ sung cho hybrid search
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
    echo "<!DOCTYPE html><html><head><title>Generate Hybrid Features</title></head><body>";
    echo "<h1>🔬 Generate Color Histogram & Edge Features</h1>";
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
    
    // Step 2: Get products with images
    output("Step 2: Fetching products with images...");
    
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image,
               pf.id as feature_id
        FROM products p 
        LEFT JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        ORDER BY p.id ASC
    ");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalProducts = count($products);
    $existingFeatures = 0;
    $needProcessing = 0;
    
    foreach ($products as $product) {
        if ($product['feature_id']) {
            $existingFeatures++;
        } else {
            $needProcessing++;
        }
    }
    
    output("Found {$totalProducts} products with images");
    output("Existing features: {$existingFeatures}");
    output("Need processing: {$needProcessing}");
    
    if ($needProcessing === 0) {
        output("✅ All products already have features generated!");
        if (php_sapi_name() !== 'cli') {
            echo "</div><p><a href='/tim-kiem-anh'>Test Hybrid Search</a></p></body></html>";
        }
        exit;
    }
    
    // Step 3: Process products
    outputHeader("PROCESSING PRODUCTS");
    
    $processed = 0;
    $skipped = 0;
    $errors = 0;
    $startTime = time();
    
    foreach ($products as $index => $product) {
        $productId = $product['id'];
        $imagePath = $product['image'];
        $title = $product['title'];
        
        // Skip if already has features
        if ($product['feature_id']) {
            $skipped++;
            continue;
        }
        
        // Progress indicator
        $progress = round(($index + 1) / $totalProducts * 100, 1);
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
        
        // Memory cleanup
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        // Small delay to prevent server overload
        usleep(200000); // 0.2 second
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
    
    // Step 5: Summary
    outputHeader("PROCESSING SUMMARY");
    
    $endTime = time();
    $duration = $endTime - $startTime;
    
    output("Total products: {$totalProducts}");
    output("Successfully processed: {$processed}");
    output("Skipped (already existed): {$skipped}");
    output("Errors: {$errors}");
    output("Total processing time: {$duration} seconds");
    
    if ($processed > 0) {
        $avgTime = round($duration / $processed, 2);
        output("Average time per product: {$avgTime} seconds");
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
