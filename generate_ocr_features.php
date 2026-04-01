<?php
set_time_limit(0);
require_once 'includes/config.php';
require_once 'includes/image-hash.php';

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
    // Disable output buffering for real-time progress
    ob_implicit_flush(true);
    ob_end_flush();
    
    echo "<!DOCTYPE html><html><head><title>Generate OCR Features</title></head><body>";
    echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px;'>";
    echo "<h1>🔍 Generate OCR Features</h1>";
    echo "<div style='background: #e7f3ff; border: 1px solid #b3d9ff; color: #004085; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>⚙️ Configuration:</h3>";
    echo "<ul>";
    echo "<li><strong>Batch Size:</strong> 500 products per batch (fixed)</li>";
    echo "<li><strong>Auto-Continue:</strong> Automatically loads next batch after 2 seconds</li>";
    echo "<li><strong>Smart Processing:</strong> Only processes products missing OCR features</li>";
    echo "<li><strong>Note:</strong> OCR processing requires Tesseract OCR installed</li>";
    echo "</ul>";
    echo "</div>";
    echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; margin: 20px 0;'>";
}

outputHeader("GENERATE OCR FEATURES");

try {
    // Step 1: Check required tables and columns
    outputHeader("STEP 1: CHECKING REQUIREMENTS");
    
    // Check if ocr_features column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'ocr_features'");
    if ($stmt->rowCount() === 0) {
        output("❌ Error: 'ocr_features' column does not exist. Please run add_ocr_features_column.php first.", true);
        exit;
    }
    output("✅ OCR features column exists");
    
    // Step 2: Setup batch processing
    outputHeader("STEP 2: SETTING UP BATCH PROCESSING");
    
    // Get batch parameters - Fixed batch size to 500
    $batchSize = 500; // Cố định 500 sản phẩm mỗi lần
    $startId = isset($_GET['start_id']) ? max(1, (int)$_GET['start_id']) : 1;
    
    output("Batch size: {$batchSize} (fixed)");
    output("Starting from ID: {$startId}");
    
    // Get current batch of products needing OCR features
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image
        FROM products p 
        LEFT JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND p.id >= " . (int)$startId . "
        AND (pf.ocr_features IS NULL OR pf.ocr_features = '')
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
            AND (pf.ocr_features IS NULL OR pf.ocr_features = '')
        ");
        $checkStmt->execute();
        $totalRemaining = $checkStmt->fetchColumn();
        
        if ($totalRemaining > 0) {
            output("Still {$totalRemaining} products remaining. Try restarting from ID 1.");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='?start_id=1' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Restart from ID 1</a>";
            }
        } else {
            output("🎉 ALL OCR PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test OCR Search</a>";
            }
        }
        
        if (php_sapi_name() !== 'cli') {
            echo "</div></body></html>";
        }
        exit;
    }
    
    // Step 3: Process current batch
    outputHeader("STEP 3: PROCESSING CURRENT BATCH FOR OCR FEATURES");
    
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
        
        // Check image path
        $fullImagePath = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($imagePath, '/');
        if (!file_exists($fullImagePath)) {
            $fullImagePath = $imagePath;
            if (!file_exists($fullImagePath)) {
                output("  ⚠️  Image file not found: {$imagePath}", true);
                $errors++;
                continue;
            }
        }
        
        try {
            // Double-check if OCR features already exist (safety check)
            $checkStmt = $pdo->prepare("SELECT ocr_features FROM product_features WHERE product_id = ?");
            $checkStmt->execute([$productId]);
            $result = $checkStmt->fetch();
            if ($result && !empty($result['ocr_features'])) {
                output("  ⏭️ OCR features already exist, skipping");
                continue;
            }
            
            // Generate OCR features
            output("  🔍 Generating OCR features...");
            $ocrFeatures = ImageHash::ocrFeatures($fullImagePath);
            
            if ($ocrFeatures) {
                // Save to database
                output("  💾 Saving OCR features to database...");
                $stmt = $pdo->prepare("
                    UPDATE product_features 
                    SET ocr_features = ?, updated_at = NOW() 
                    WHERE product_id = ?
                ");
                
                if ($stmt->execute([json_encode($ocrFeatures), $productId])) {
                    output("  ✅ OCR features generated and saved successfully");
                    $processed++;
                } else {
                    output("  ❌ Failed to save OCR features to database", true);
                    $errors++;
                }
            } else {
                output("  ⚠️ No text found in image or OCR failed", true);
                // Still save empty result to avoid reprocessing
                $stmt = $pdo->prepare("
                    UPDATE product_features 
                    SET ocr_features = '[]', updated_at = NOW() 
                    WHERE product_id = ?
                ");
                $stmt->execute([$productId]);
                $processed++;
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
                output("⚠️  Warning: Failed to generate OCR features for product {$product['id']}", true);
                $errors++;
            }
            
        } catch (Exception $e) {
            output("❌ Error processing product {$product['id']}: " . $e->getMessage(), true);
            $errors++;
        }
        
        // Memory cleanup and progress output
        if (($index + 1) % 5 === 0) {
            gc_collect_cycles();
            usleep(50000); // 0.05 second pause to reduce server load
            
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
        SELECT COUNT(*) as total
        FROM products p 
        LEFT JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND (pf.ocr_features IS NULL OR pf.ocr_features = '')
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
            output("🎉 ALL OCR PROCESSING COMPLETED!");
            if (php_sapi_name() !== 'cli') {
                echo "<br><a href='/tim-kiem-anh' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test OCR Search</a>";
            }
        }
    }
    
    // Step 5: Database Statistics
    outputHeader("DATABASE STATISTICS");
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE ocr_features IS NOT NULL AND ocr_features != '' AND ocr_features != '[]'");
    $totalOCRFeatures = $stmt->fetchColumn();
    output("Total products with OCR features: {$totalOCRFeatures}");
    
    // Sample OCR feature data sizes
    $stmt = $pdo->prepare("
        SELECT AVG(LENGTH(ocr_features)) as avg_ocr_size
        FROM product_features
        WHERE ocr_features IS NOT NULL AND ocr_features != '' AND ocr_features != '[]'
    ");
    $stmt->execute();
    $sizes = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($sizes && $sizes['avg_ocr_size']) {
        $avgOCRSize = round($sizes['avg_ocr_size'] / 1024, 2);
        output("Average OCR features size: {$avgOCRSize} KB");
        
        $totalSize = ($avgOCRSize * $totalOCRFeatures) / 1024;
        output("Estimated total OCR features size: " . round($totalSize, 2) . " MB");
    }
    
} catch (Exception $e) {
    output("❌ Fatal Error: " . $e->getMessage(), true);
    error_log("Error in generate_ocr_features.php: " . $e->getMessage());
}

if (php_sapi_name() !== 'cli') {
    echo "</div>";
    echo "<h3>🔗 Next Steps</h3>";
    echo "<ul>";
    echo "<li><a href='/tim-kiem-anh'>Test OCR Search Features</a></li>";
    echo "<li><a href='generate_all_features.php'>Generate All Features</a></li>";
    echo "<li><a href='/admin/dashboard.php'>Back to Admin</a></li>";
    echo "</ul>";
    echo "</body></html>";
}
?>
