<?php
/**
 * Script để cập nhật cơ sở dữ liệu cho phép tên sản phẩm trùng nhau
 * Chạy script này một lần để cập nhật cấu trúc cơ sở dữ liệu
 */

require_once 'includes/config.php';

echo "<h2>🔄 Cập nhật cơ sở dữ liệu cho phép tên sản phẩm trùng nhau</h2>";

try {
    // Bước 1: Kiểm tra xem có ràng buộc UNIQUE trên slug không
    $stmt = $pdo->prepare("
        SELECT CONSTRAINT_NAME 
        FROM information_schema.TABLE_CONSTRAINTS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'products' 
        AND CONSTRAINT_TYPE = 'UNIQUE' 
        AND CONSTRAINT_NAME LIKE '%slug%'
    ");
    $stmt->execute();
    $uniqueConstraints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($uniqueConstraints)) {
        echo "<p>📋 Tìm thấy ràng buộc UNIQUE trên trường slug:</p>";
        foreach ($uniqueConstraints as $constraint) {
            echo "<p>• " . $constraint['CONSTRAINT_NAME'] . "</p>";
        }
        
        // Xóa ràng buộc UNIQUE
        foreach ($uniqueConstraints as $constraint) {
            $constraintName = $constraint['CONSTRAINT_NAME'];
            $sql = "ALTER TABLE products DROP INDEX `{$constraintName}`";
            $pdo->exec($sql);
            echo "<p>✅ Đã xóa ràng buộc UNIQUE: {$constraintName}</p>";
        }
    } else {
        echo "<p>ℹ️ Không tìm thấy ràng buộc UNIQUE trên trường slug</p>";
    }
    
    // Bước 2: Kiểm tra và thêm index thường cho slug
    $stmt = $pdo->prepare("
        SELECT INDEX_NAME 
        FROM information_schema.STATISTICS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'products' 
        AND COLUMN_NAME = 'slug' 
        AND INDEX_NAME != 'PRIMARY'
    ");
    $stmt->execute();
    $existingIndexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($existingIndexes)) {
        $sql = "ALTER TABLE products ADD INDEX idx_slug (slug)";
        $pdo->exec($sql);
        echo "<p>✅ Đã thêm index cho trường slug</p>";
    } else {
        echo "<p>ℹ️ Index cho trường slug đã tồn tại</p>";
    }
    
    // Bước 3: Kiểm tra và sửa các slug trùng lặp hiện tại
    $stmt = $pdo->prepare("
        SELECT slug, COUNT(*) as count 
        FROM products 
        GROUP BY slug 
        HAVING COUNT(*) > 1
    ");
    $stmt->execute();
    $duplicateSlugs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($duplicateSlugs)) {
        echo "<p>⚠️ Tìm thấy slug trùng lặp:</p>";
        
        foreach ($duplicateSlugs as $duplicate) {
            $slug = $duplicate['slug'];
            $count = $duplicate['count'];
            
            echo "<p>• Slug '{$slug}' xuất hiện {$count} lần</p>";
            
            // Lấy danh sách sản phẩm có slug trùng lặp
            $stmt = $pdo->prepare("SELECT id, title FROM products WHERE slug = ? ORDER BY id");
            $stmt->execute([$slug]);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Giữ nguyên sản phẩm đầu tiên, thêm số vào các sản phẩm còn lại
            for ($i = 1; $i < count($products); $i++) {
                $product = $products[$i];
                $newSlug = $slug . '-' . $i;
                
                $stmt = $pdo->prepare("UPDATE products SET slug = ? WHERE id = ?");
                $stmt->execute([$newSlug, $product['id']]);
                
                echo "<p>  → Sản phẩm '{$product['title']}' (ID: {$product['id']}) được đổi slug thành: {$newSlug}</p>";
            }
        }
    } else {
        echo "<p>✅ Không có slug trùng lặp nào</p>";
    }
    
    echo "<h3>✅ Hoàn thành cập nhật!</h3>";
    echo "<p>Bây giờ bạn có thể:</p>";
    echo "<ul>";
    echo "<li>✅ Tạo sản phẩm với tên trùng nhau</li>";
    echo "<li>✅ Slug sẽ được tạo tự động với số thứ tự</li>";
    echo "<li>✅ Ví dụ: 'Sản phẩm A', 'Sản phẩm A' → 'san-pham-a', 'san-pham-a-1'</li>";
    echo "</ul>";
    
    echo "<p><a href='admin/products.php'>← Quay lại quản lý sản phẩm</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Lỗi: " . $e->getMessage() . "</p>";
    echo "<p>Vui lòng kiểm tra lại cấu hình cơ sở dữ liệu.</p>";
}
?> 