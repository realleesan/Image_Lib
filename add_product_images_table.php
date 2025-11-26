<?php
require_once 'includes/config.php';

try {
    // Tạo bảng product_images
    $sql = "CREATE TABLE IF NOT EXISTS product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image_url VARCHAR(500) NOT NULL,
        alt_text VARCHAR(255),
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        INDEX idx_product_id (product_id),
        INDEX idx_sort_order (sort_order)
    )";
    
    $pdo->exec($sql);
    echo "✅ Bảng product_images đã được tạo thành công!\n";
    
    // Thêm cột product_images vào bảng products nếu chưa có
    $checkColumn = $pdo->query("SHOW COLUMNS FROM products LIKE 'product_images'");
    if ($checkColumn->rowCount() == 0) {
        $sql = "ALTER TABLE products ADD COLUMN product_images TEXT COMMENT 'JSON array of additional image URLs'";
        $pdo->exec($sql);
        echo "✅ Cột product_images đã được thêm vào bảng products!\n";
    } else {
        echo "ℹ️ Cột product_images đã tồn tại trong bảng products.\n";
    }
    
    echo "\n🎉 Hoàn thành! Bảng product_images đã sẵn sàng sử dụng.\n";
    
} catch (PDOException $e) {
    echo "❌ Lỗi: " . $e->getMessage() . "\n";
}
?> 