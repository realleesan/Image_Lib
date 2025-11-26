<?php
/**
 * Debug Script - Kiểm tra lỗi tạo image features
 */

set_time_limit(0);
ini_set('memory_limit', '512M');

require_once 'includes/config.php';
require_once 'includes/image-hash.php';

echo "<!DOCTYPE html><html><head><title>Debug Image Features</title></head><body>";
echo "<h1>🔧 Debug Image Features System</h1>";
echo "<div style='font-family: monospace; background: #f5f5f5; padding: 20px;'>";

// Function to output with styling
function debugOutput($message, $isError = false) {
    $color = $isError ? 'red' : 'green';
    echo "<span style='color: {$color};'>" . htmlspecialchars($message) . "</span><br>";
    flush();
}

function debugHeader($title) {
    echo "<h3 style='color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px;'>{$title}</h3>";
    flush();
}

try {
    debugHeader("1. KIỂM TRA HỆ THỐNG");
    
    // Check PHP extensions
    debugOutput("✓ PHP Version: " . PHP_VERSION);
    debugOutput("✓ GD Extension: " . (extension_loaded('gd') ? 'Có' : 'KHÔNG CÓ'), !extension_loaded('gd'));
    debugOutput("✓ PDO Extension: " . (extension_loaded('pdo') ? 'Có' : 'KHÔNG CÓ'), !extension_loaded('pdo'));
    
    if (extension_loaded('gd')) {
        $gdInfo = gd_info();
        debugOutput("  - JPEG Support: " . ($gdInfo['JPEG Support'] ? 'Có' : 'Không'));
        debugOutput("  - PNG Support: " . ($gdInfo['PNG Support'] ? 'Có' : 'Không'));
        debugOutput("  - GIF Support: " . ($gdInfo['GIF Read Support'] ? 'Có' : 'Không'));
        debugOutput("  - WebP Support: " . (function_exists('imagecreatefromwebp') ? 'Có' : 'Không'));
    }
    
    debugHeader("2. KIỂM TRA DATABASE CONNECTION");
    
    try {
        $stmt = $pdo->query("SELECT 1");
        debugOutput("✓ Database connection: OK");
    } catch (Exception $e) {
        debugOutput("❌ Database connection: " . $e->getMessage(), true);
    }
    
    debugHeader("3. KIỂM TRA CẤU TRÚC BẢNG");
    
    // Check required tables
    $requiredTables = ['products', 'product_image_hashes', 'product_features'];
    foreach ($requiredTables as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
            if ($stmt->rowCount() > 0) {
                debugOutput("✓ Bảng '{$table}': Tồn tại");
                
                // Show table structure
                $stmt = $pdo->query("DESCRIBE {$table}");
                $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                debugOutput("  Columns: " . implode(', ', array_column($columns, 'Field')));
            } else {
                debugOutput("❌ Bảng '{$table}': KHÔNG TỒN TẠI", true);
            }
        } catch (Exception $e) {
            debugOutput("❌ Lỗi kiểm tra bảng '{$table}': " . $e->getMessage(), true);
        }
    }
    
    debugHeader("4. KIỂM TRA DỮ LIỆU SẢN PHẨM");
    
    // Get first product with image
    $stmt = $pdo->prepare("SELECT id, title, image FROM products WHERE image IS NOT NULL AND image != '' LIMIT 1");
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        debugOutput("❌ Không tìm thấy sản phẩm nào có ảnh", true);
    } else {
        debugOutput("✓ Sản phẩm test: ID {$product['id']} - {$product['title']}");
        debugOutput("  Đường dẫn ảnh: {$product['image']}");
        
        // Check if image file exists
        $imagePath = $product['image'];
        $fullPaths = [
            $imagePath,
            ltrim($imagePath, '/'),
            '../' . ltrim($imagePath, '/'),
            './' . ltrim($imagePath, '/')
        ];
        
        $foundPath = null;
        foreach ($fullPaths as $path) {
            if (file_exists($path)) {
                $foundPath = $path;
                debugOutput("✓ File ảnh tồn tại tại: {$path}");
                debugOutput("  File size: " . number_format(filesize($path)) . " bytes");
                break;
            }
        }
        
        if (!$foundPath) {
            debugOutput("❌ File ảnh KHÔNG TỒN TẠI ở các đường dẫn:", true);
            foreach ($fullPaths as $path) {
                debugOutput("  - {$path}", true);
            }
        } else {
            debugHeader("5. TEST TẠO FEATURES");
            
            // Test image loading
            try {
                $imageInfo = getimagesize($foundPath);
                if ($imageInfo) {
                    debugOutput("✓ getimagesize() OK: {$imageInfo[0]}x{$imageInfo[1]}");
                    debugOutput("  MIME type: {$imageInfo['mime']}");
                    
                    // Test creating image resource
                    switch ($imageInfo[2]) {
                        case IMAGETYPE_JPEG:
                            $testImage = imagecreatefromjpeg($foundPath);
                            break;
                        case IMAGETYPE_PNG:
                            $testImage = imagecreatefrompng($foundPath);
                            break;
                        case IMAGETYPE_GIF:
                            $testImage = imagecreatefromgif($foundPath);
                            break;
                        case IMAGETYPE_WEBP:
                            $testImage = imagecreatefromwebp($foundPath);
                            break;
                        default:
                            $testImage = false;
                    }
                    
                    if ($testImage) {
                        debugOutput("✓ Tạo image resource: OK");
                        imagedestroy($testImage);
                        
                        // Test individual feature generation
                        debugOutput("Testing individual features...");
                        
                        // Test pHash
                        $pHash = ImageHash::perceptualHash($foundPath);
                        if ($pHash) {
                            debugOutput("✓ pHash: {$pHash}");
                        } else {
                            debugOutput("❌ pHash: FAILED", true);
                        }
                        
                        // Test Color Histogram
                        $colorHist = ImageHash::colorHistogram($foundPath);
                        if ($colorHist) {
                            debugOutput("✓ Color Histogram: OK (" . count($colorHist['red']) . " bins)");
                        } else {
                            debugOutput("❌ Color Histogram: FAILED", true);
                        }
                        
                        // Test Edge Features
                        $edgeFeatures = ImageHash::edgeFeatures($foundPath);
                        if ($edgeFeatures) {
                            debugOutput("✓ Edge Features: OK (mean: " . round($edgeFeatures['mean'], 2) . ")");
                        } else {
                            debugOutput("❌ Edge Features: FAILED", true);
                        }
                        
                        // Test LBP Features
                        $lbpFeatures = ImageHash::lbpFeatures($foundPath);
                        if ($lbpFeatures) {
                            debugOutput("✓ LBP Features: OK (mean: " . round($lbpFeatures['mean'], 2) . ")");
                        } else {
                            debugOutput("❌ LBP Features: FAILED", true);
                        }
                        
                        debugHeader("6. TEST LƯU DATABASE");
                        
                        // Test saving pHash
                        if ($pHash) {
                            $saveResult = ImageHash::saveHashToDatabase($product['id'], $product['image'], $pHash, 'phash');
                            if ($saveResult) {
                                debugOutput("✓ Lưu pHash: OK");
                            } else {
                                debugOutput("❌ Lưu pHash: FAILED", true);
                            }
                        }
                        
                        // Test saving features
                        if ($colorHist && $edgeFeatures && $lbpFeatures) {
                            $saveResult = ImageHash::saveFeaturesToDatabase($product['id'], $foundPath);
                            if ($saveResult) {
                                debugOutput("✓ Lưu Features: OK");
                            } else {
                                debugOutput("❌ Lưu Features: FAILED", true);
                            }
                        }
                        
                    } else {
                        debugOutput("❌ Tạo image resource: FAILED", true);
                    }
                } else {
                    debugOutput("❌ getimagesize() FAILED", true);
                }
            } catch (Exception $e) {
                debugOutput("❌ Lỗi test features: " . $e->getMessage(), true);
            }
        }
    }
    
    debugHeader("7. KIỂM TRA QUYỀN THƯ MỤC");
    
    $directories = [
        'assets/images/products/',
        'uploads/temp/',
        'logs/'
    ];
    
    foreach ($directories as $dir) {
        if (is_dir($dir)) {
            $writable = is_writable($dir);
            debugOutput("Thư mục {$dir}: " . ($writable ? "Writable" : "NOT Writable"), !$writable);
        } else {
            debugOutput("Thư mục {$dir}: KHÔNG TỒN TẠI", true);
        }
    }
    
} catch (Exception $e) {
    debugOutput("❌ LỖI NGHIÊM TRỌNG: " . $e->getMessage(), true);
    debugOutput("Stack trace: " . $e->getTraceAsString(), true);
}

echo "</div>";
echo "<h3>🔗 Hành động tiếp theo:</h3>";
echo "<ul>";
echo "<li><a href='generate_all_features.php'>Chạy lại Generate All Features</a></li>";
echo "<li><a href='/admin/products.php'>Quản lý sản phẩm</a></li>";
echo "</ul>";
echo "</body></html>";
?>
