<?php
/**
 * Script để thêm bảng product_image_hashes vào database
 * Chạy file này một lần để tạo bảng cần thiết cho chức năng tìm kiếm ảnh
 */

require_once 'includes/config.php';

try {
    // Tạo bảng product_image_hashes
    $sql = "
    CREATE TABLE IF NOT EXISTS product_image_hashes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        hash_value VARCHAR(64) NOT NULL,
        hash_type ENUM('ahash', 'dhash', 'phash') DEFAULT 'phash',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        INDEX idx_hash (hash_value),
        INDEX idx_product (product_id),
        INDEX idx_hash_type (hash_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql);
    echo "✅ Tạo bảng product_image_hashes thành công!\n";
    
    // Tạo thư mục tạm cho ảnh tìm kiếm
    $temp_dir = 'uploads/temp/search/';
    if (!is_dir($temp_dir)) {
        mkdir($temp_dir, 0777, true);
        echo "✅ Tạo thư mục tạm $temp_dir thành công!\n";
    }
    
    echo "✅ Cài đặt hoàn tất! Bạn có thể xóa file này sau khi chạy.\n";
    
} catch (PDOException $e) {
    echo "❌ Lỗi: " . $e->getMessage() . "\n";
}
?>
