<?php
/**
 * Pre-processing Script: Generate Image Hashes for All Products
 * Run this script once to create hashes for all existing product images
 * 
 * Usage: php generate_product_hashes.php
 * Or run via web browser (recommended for shared hosting)
 */

set_time_limit(0); // Remove time limit for large datasets
ini_set('memory_limit', '512M'); // Increase memory limit

require_once 'includes/config.php';
require_once 'includes/image-hash.php';

// Output functions for both CLI and web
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
    echo "<!DOCTYPE html><html><head><title>Generate Product Hashes</title></head><body>";
    echo "<h1>Generate Image Hashes for Products</h1>";
    echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; margin: 20px 0;'>";
}

outputHeader("PRODUCT IMAGE HASH GENERATOR");

try {
    // Step 1: Get all products with images
    output("Step 1: Fetching all products with images...");
    
    $stmt = $pdo->prepare("
        SELECT id, title, slug, image 
        FROM products 
        WHERE image IS NOT NULL AND image != '' 
        ORDER BY id ASC
    ");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalProducts = count($products);
    output("Found {$totalProducts} products with images");
    
    if ($totalProducts === 0) {
        output("No products found with images. Exiting.", true);
        exit;
    }
    
    // Step 2: Process each product
    outputHeader("PROCESSING PRODUCTS");
    
    $processed = 0;
    $skipped = 0;
    $errors = 0;
    $startTime = time();
    
    foreach ($products as $index => $product) {
        $productId = $product['id'];
        $imagePath = $product['image'];
        $title = $product['title'];
        
        // Progress indicator
        $progress = round(($index + 1) / $totalProducts * 100, 1);
        output("Processing [{$progress}%] Product ID: {$productId} - {$title}");
        
        // Check if image file exists
        $fullImagePath = $imagePath;
        if (!file_exists($fullImagePath)) {
            // Try with leading slash removed
            $fullImagePath = ltrim($imagePath, '/');
            if (!file_exists($fullImagePath)) {
                output("  ⚠️  Image file not found: {$imagePath}", true);
                $errors++;
                continue;
            }
        }
        
        // Check if hash already exists
        $stmt = $pdo->prepare("
            SELECT id FROM product_image_hashes 
            WHERE product_id = ? AND image_path = ? AND hash_type = 'phash'
        ");
        $stmt->execute([$productId, $imagePath]);
        
        if ($stmt->fetch()) {
            output("  ⏭️  Hash already exists, skipping");
            $skipped++;
            continue;
        }
        
        // Generate hash
        $hash = ImageHash::perceptualHash($fullImagePath);
        
        if (!$hash) {
            output("  ❌ Failed to generate hash for: {$imagePath}", true);
            $errors++;
            continue;
        }
        
        // Save hash to database
        $saved = ImageHash::saveHashToDatabase($productId, $imagePath, $hash, 'phash');
        
        if ($saved) {
            output("  ✅ Hash generated and saved: {$hash}");
            $processed++;
        } else {
            output("  ❌ Failed to save hash to database", true);
            $errors++;
        }
        
        // Memory cleanup
        if (function_exists('gc_collect_cycles')) {
            gc_collect_cycles();
        }
        
        // Small delay to prevent overwhelming the server
        usleep(100000); // 0.1 second
    }
    
    // Step 3: Generate additional hashes (Average Hash and Difference Hash) for better accuracy
    outputHeader("GENERATING ADDITIONAL HASH TYPES");
    
    output("Generating Average Hash (aHash) and Difference Hash (dHash) for better search accuracy...");
    
    $additionalProcessed = 0;
    
    foreach ($products as $index => $product) {
        $productId = $product['id'];
        $imagePath = $product['image'];
        
        $fullImagePath = file_exists($imagePath) ? $imagePath : ltrim($imagePath, '/');
        
        if (!file_exists($fullImagePath)) {
            continue;
        }
        
        // Generate and save Average Hash
        $aHash = ImageHash::averageHash($fullImagePath);
        if ($aHash) {
            ImageHash::saveHashToDatabase($productId, $imagePath, $aHash, 'ahash');
        }
        
        // Generate and save Difference Hash  
        $dHash = ImageHash::differenceHash($fullImagePath);
        if ($dHash) {
            ImageHash::saveHashToDatabase($productId, $imagePath, $dHash, 'dhash');
        }
        
        if ($aHash || $dHash) {
            $additionalProcessed++;
        }
        
        // Progress for additional hashes
        if (($index + 1) % 10 === 0) {
            $progress = round(($index + 1) / $totalProducts * 100, 1);
            output("Additional hashes progress: {$progress}%");
        }
    }
    
    // Step 4: Summary
    outputHeader("PROCESSING SUMMARY");
    
    $endTime = time();
    $duration = $endTime - $startTime;
    
    output("Total products found: {$totalProducts}");
    output("Successfully processed: {$processed}");
    output("Skipped (already existed): {$skipped}");
    output("Errors: {$errors}");
    output("Additional hashes generated: {$additionalProcessed}");
    output("Total processing time: {$duration} seconds");
    
    if ($processed > 0) {
        output("Average time per product: " . round($duration / $totalProducts, 2) . " seconds");
    }
    
    // Step 5: Database statistics
    outputHeader("DATABASE STATISTICS");
    
    $stmt = $pdo->prepare("SELECT hash_type, COUNT(*) as count FROM product_image_hashes GROUP BY hash_type");
    $stmt->execute();
    $hashStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($hashStats as $stat) {
        output("Hash type '{$stat['hash_type']}': {$stat['count']} records");
    }
    
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT product_id) as unique_products FROM product_image_hashes");
    $stmt->execute();
    $uniqueProducts = $stmt->fetchColumn();
    
    output("Total unique products with hashes: {$uniqueProducts}");
    
    // Step 6: Recommendations
    outputHeader("RECOMMENDATIONS");
    
    if ($errors > 0) {
        output("⚠️  There were {$errors} errors. Check the error messages above.", true);
        output("Common issues: Missing image files, corrupted images, insufficient permissions");
    }
    
    if ($processed > 0) {
        output("✅ Image search is now ready to use!");
        output("You can test it at: /tim-kiem-anh");
    }
    
    output("To update hashes when you add new products, run this script again.");
    output("You can also set up a cron job to run this script periodically.");
    
} catch (Exception $e) {
    output("Fatal error: " . $e->getMessage(), true);
    error_log("Hash generation error: " . $e->getMessage());
}

// Web interface footer
if (php_sapi_name() !== 'cli') {
    echo "</div>";
    echo "<p><strong>Processing completed!</strong> You can now use the image search feature.</p>";
    echo "<p><a href='/tim-kiem-anh'>Test Image Search</a> | <a href='/admin/dashboard.php'>Back to Admin</a></p>";
    echo "</body></html>";
}

/**
 * Additional utility functions
 */

/**
 * Clean up orphaned hashes (for products that no longer exist)
 */
function cleanupOrphanedHashes() {
    global $pdo;
    
    output("Cleaning up orphaned hashes...");
    
    $stmt = $pdo->prepare("
        DELETE h FROM product_image_hashes h 
        LEFT JOIN products p ON h.product_id = p.id 
        WHERE p.id IS NULL
    ");
    $stmt->execute();
    
    $deletedCount = $stmt->rowCount();
    output("Deleted {$deletedCount} orphaned hash records");
    
    return $deletedCount;
}

/**
 * Verify hash integrity
 */
function verifyHashIntegrity() {
    global $pdo;
    
    output("Verifying hash integrity...");
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM product_image_hashes 
        WHERE hash_value IS NULL OR hash_value = '' OR LENGTH(hash_value) != 16
    ");
    $stmt->execute();
    
    $invalidHashes = $stmt->fetchColumn();
    
    if ($invalidHashes > 0) {
        output("Found {$invalidHashes} invalid hash records", true);
        
        // Clean up invalid hashes
        $stmt = $pdo->prepare("
            DELETE FROM product_image_hashes 
            WHERE hash_value IS NULL OR hash_value = '' OR LENGTH(hash_value) != 16
        ");
        $stmt->execute();
        
        output("Cleaned up {$invalidHashes} invalid hash records");
    } else {
        output("All hash records are valid");
    }
    
    return $invalidHashes;
}

// Run cleanup and verification if requested
if (isset($_GET['cleanup']) || (isset($argv[1]) && $argv[1] === '--cleanup')) {
    cleanupOrphanedHashes();
    verifyHashIntegrity();
}

?>
