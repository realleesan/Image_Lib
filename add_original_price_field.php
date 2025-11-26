<?php
/**
 * Script để thêm trường original_price vào bảng products
 * Chạy script này một lần để cập nhật cấu trúc cơ sở dữ liệu
 */

require_once 'includes/config.php';

echo "<h2>🔄 Thêm trường original_price vào bảng products</h2>";

try {
    // Kiểm tra xem trường original_price đã tồn tại chưa
    $stmt = $pdo->prepare("
        SELECT COLUMN_NAME 
        FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'products' 
        AND COLUMN_NAME = 'original_price'
    ");
    $stmt->execute();
    $existingColumn = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingColumn) {
        echo "<p>ℹ️ Trường original_price đã tồn tại trong bảng products</p>";
    } else {
        // Thêm trường original_price vào bảng products
        $sql = "ALTER TABLE products ADD COLUMN original_price DECIMAL(10,2) DEFAULT NULL AFTER price";
        $pdo->exec($sql);
        echo "<p>✅ Đã thêm trường original_price vào bảng products</p>";
        
        // Cập nhật giá file gốc cho tất cả sản phẩm hiện có (50% giá đặt in)
        $sql = "UPDATE products SET original_price = price * 0.5 WHERE original_price IS NULL";
        $pdo->exec($sql);
        echo "<p>✅ Đã cập nhật giá file gốc cho tất cả sản phẩm hiện có (50% giá đặt in)</p>";
    }
    
    echo "<h3>✅ Hoàn thành cập nhật!</h3>";
    echo "<p>Bây giờ bạn có thể:</p>";
    echo "<ul>";
    echo "<li>✅ Nhập giá file gốc độc lập trong admin</li>";
    echo "<li>✅ Giá file gốc không còn tự động tính bằng 50% giá đặt in</li>";
    echo "<li>✅ Admin có thể tùy chỉnh giá file gốc theo ý muốn</li>";
    echo "</ul>";
    
    echo "<p><a href='admin/products.php'>← Quay lại quản lý sản phẩm</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Lỗi: " . $e->getMessage() . "</p>";
    echo "<p>Vui lòng kiểm tra lại cấu hình cơ sở dữ liệu.</p>";
}
?> 