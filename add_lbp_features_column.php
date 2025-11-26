<?php
/**
 * Script để thêm cột lbp_features vào bảng product_features
 * Chạy file này để cập nhật database hỗ trợ LBP (Local Binary Patterns) features
 */

require_once 'includes/config.php';

try {
    // Kiểm tra xem bảng product_features có tồn tại không
    $stmt = $pdo->query("SHOW TABLES LIKE 'product_features'");
    if ($stmt->rowCount() === 0) {
        echo "❌ Bảng 'product_features' không tồn tại! Chạy add_hybrid_features_table.php trước.\n";
        exit;
    }
    
    // Kiểm tra xem cột lbp_features đã tồn tại chưa
    $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'lbp_features'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Cột 'lbp_features' đã tồn tại trong bảng product_features!\n";
    } else {
        // Thêm cột lbp_features
        $sql = "
        ALTER TABLE product_features 
        ADD COLUMN lbp_features LONGTEXT NULL COMMENT 'JSON data for Local Binary Patterns features' 
        AFTER edge_features
        ";
        
        $pdo->exec($sql);
        echo "✅ Đã thêm cột 'lbp_features' vào bảng product_features!\n";
    }
    
    // Kiểm tra cấu trúc bảng hiện tại
    echo "\n📊 Cấu trúc bảng product_features hiện tại:\n";
    $stmt = $pdo->query("DESCRIBE product_features");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo "  - {$column['Field']} ({$column['Type']}) - {$column['Null']} - {$column['Key']}\n";
    }
    
    // Thống kê hiện tại
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features");
    $totalFeatures = $stmt->fetchColumn();
    echo "\n📊 Tổng số products có features: {$totalFeatures}\n";
    
    // Kiểm tra số products có LBP features
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE lbp_features IS NOT NULL AND lbp_features != ''");
    $lbpFeatures = $stmt->fetchColumn();
    echo "📊 Số products có LBP features: {$lbpFeatures}\n";
    
    if ($lbpFeatures === 0 && $totalFeatures > 0) {
        echo "\n⚠️  Cần chạy generate_lbp_features.php để tạo LBP features cho products hiện có.\n";
    }
    
    echo "\n✅ Cài đặt LBP features hoàn tất!\n";
    echo "➡️ Tiếp theo: Chạy generate_lbp_features.php để tạo LBP features cho sản phẩm hiện có\n";
    
} catch (PDOException $e) {
    echo "❌ Lỗi: " . $e->getMessage() . "\n";
}
?>
