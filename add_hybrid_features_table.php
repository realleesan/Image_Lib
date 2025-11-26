<?php
/**
 * Script để thêm bảng product_features cho Color Histogram và Edge Features
 * Chạy file này để tạo bảng cần thiết cho hybrid search
 */

require_once 'includes/config.php';

try {
    // Tạo bảng product_features
    $sql = "
    CREATE TABLE IF NOT EXISTS product_features (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        color_histogram LONGTEXT NOT NULL COMMENT 'JSON data for RGB color histogram',
        edge_features LONGTEXT NOT NULL COMMENT 'JSON data for edge detection features',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        UNIQUE KEY unique_product_features (product_id),
        INDEX idx_product_features (product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql);
    echo "✅ Tạo bảng product_features thành công!\n";
    
    // Kiểm tra xem bảng product_image_hashes có tồn tại không
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_image_hashes'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Bảng product_image_hashes đã tồn tại!\n";
    } else {
        echo "⚠️ Bảng product_image_hashes chưa tồn tại. Chạy add_image_hash_table.php trước!\n";
    }
    
    // Thống kê hiện tại
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE image IS NOT NULL AND image != ''");
    $productsWithImages = $stmt->fetchColumn();
    echo "📊 Số sản phẩm có ảnh: {$productsWithImages}\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features");
    $productsWithFeatures = $stmt->fetchColumn();
    echo "📊 Số sản phẩm đã có features: {$productsWithFeatures}\n";
    
    if (isset($_GET['test']) || (php_sapi_name() === 'cli' && isset($argv[1]) && $argv[1] === '--test')) {
        echo "\n🧪 TESTING COLOR HISTOGRAM & EDGE DETECTION:\n";
        
        // Test với một ảnh mẫu
        $testImages = [
            'assets/images/products/cafe-1.jpg',
            'assets/images/products/co-gai-1.jpg',
            'assets/images/hero-banner.jpg'
        ];
        
        require_once 'includes/image-hash.php';
        
        foreach ($testImages as $imagePath) {
            if (file_exists($imagePath)) {
                echo "\n📸 Testing: {$imagePath}\n";
                
                // Test Color Histogram
                $colorHist = ImageHash::colorHistogram($imagePath);
                if ($colorHist) {
                    echo "  ✅ Color Histogram: Generated successfully\n";
                    echo "  📊 Red bins: " . count($colorHist['red']) . "\n";
                    echo "  📊 Green bins: " . count($colorHist['green']) . "\n";
                    echo "  📊 Blue bins: " . count($colorHist['blue']) . "\n";
                } else {
                    echo "  ❌ Color Histogram: Failed\n";
                }
                
                // Test Edge Features
                $edgeFeatures = ImageHash::edgeFeatures($imagePath);
                if ($edgeFeatures) {
                    echo "  ✅ Edge Features: Generated successfully\n";
                    echo "  📊 Edge mean: " . round($edgeFeatures['mean'], 2) . "\n";
                    echo "  📊 Edge median: " . round($edgeFeatures['median'], 2) . "\n";
                    echo "  📊 Density map size: " . count($edgeFeatures['density_map']) . "\n";
                } else {
                    echo "  ❌ Edge Features: Failed\n";
                }
                
                break; // Chỉ test 1 ảnh
            }
        }
    }
    
    echo "\n✅ Cài đặt hybrid features hoàn tất!\n";
    echo "➡️ Tiếp theo: Chạy generate_hybrid_features.php để tạo features cho sản phẩm hiện có\n";
    
} catch (PDOException $e) {
    echo "❌ Lỗi: " . $e->getMessage() . "\n";
}
?>
