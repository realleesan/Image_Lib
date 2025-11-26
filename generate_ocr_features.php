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
}

outputHeader("GENERATE OCR FEATURES");

try {
    // Check if ocr_features column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'ocr_features'");
    if ($stmt->rowCount() === 0) {
        output("❌ Error: 'ocr_features' column does not exist. Please run add_ocr_features_column.php first.", true);
        exit;
    }
    
    // Get all products that need OCR features
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image
        FROM products p 
        LEFT JOIN product_features pf ON p.id = pf.product_id
        WHERE p.image IS NOT NULL AND p.image != '' 
        AND (pf.ocr_features IS NULL OR pf.ocr_features = '')
        ORDER BY p.id ASC
    ");
    $stmt->execute();
    $productsNeedingOCR = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $needsOCR = count($productsNeedingOCR);
    output("Found $needsOCR products that need OCR features generation.");
    
    if ($needsOCR === 0) {
        output("✅ All products already have OCR features generated!");
        if (php_sapi_name() !== 'cli') {
            echo "</div><p><a href='/tim-kiem-anh'>Test OCR Features</a></p></body></html>";
        }
        exit;
    }
    
    outputHeader("PROCESSING OCR FEATURES");
    
    $processedOCR = 0;
    $errors = 0;
    $startTime = time();
    
    foreach ($productsNeedingOCR as $index => $product) {
        $progress = round((($index + 1) / $needsOCR) * 100, 1);
        output("Processing OCR features for product {$product['id']} ({$product['title']}) - Progress: $progress%");
        
        $imagePath = $_SERVER['DOCUMENT_ROOT'] . '/' . $product['image'];
        
        if (!file_exists($imagePath)) {
            output("⚠️  Warning: Image file not found for product {$product['id']}: $imagePath", true);
            $errors++;
            continue;
        }
        
        try {
            // Generate OCR features
            $ocrFeatures = ImageHash::ocrFeatures($imagePath);
            
            if ($ocrFeatures) {
                // Save to database
                $stmt = $pdo->prepare("
                    UPDATE product_features 
                    SET ocr_features = ?, updated_at = NOW() 
                    WHERE product_id = ?
                ");
                $stmt->execute([json_encode($ocrFeatures), $product['id']]);
                
                $processedOCR++;
                output("✅ Generated OCR features for product {$product['id']}");
            } else {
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
            
            // Force output buffer flush for web interface
            if (php_sapi_name() !== 'cli') {
                ob_flush();
                flush();
            }
        }
    }
    
    $endTime = time();
    $duration = $endTime - $startTime;
    
    outputHeader("OCR FEATURES GENERATION COMPLETE");
    output("✅ Successfully processed: $processedOCR products");
    if ($errors > 0) {
        output("⚠️  Errors encountered: $errors products", true);
    }
    output("⏱️  Total time: " . gmdate("H:i:s", $duration));
    output("📊 Average time per product: " . round($duration / max($needsOCR, 1), 2) . " seconds");
    
} catch (Exception $e) {
    output("❌ Fatal Error: " . $e->getMessage(), true);
    error_log("Error in generate_ocr_features.php: " . $e->getMessage());
}

if (php_sapi_name() !== 'cli') {
    echo "</div><p><a href='/tim-kiem-anh'>Test OCR Features</a></p></body></html>";
}
?>
