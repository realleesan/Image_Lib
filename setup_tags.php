<?php
// File để tạo các bảng tags tự động
require_once 'includes/config.php';

echo "<h2>Setting up Tags Tables</h2>";

try {
    // Tạo bảng tags
    $sql_tags = "
    CREATE TABLE IF NOT EXISTS `tags` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `name` varchar(255) NOT NULL,
      `slug` varchar(255) NOT NULL,
      `description` text,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `slug` (`slug`),
      KEY `name` (`name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql_tags);
    echo "<p>✅ Bảng 'tags' đã được tạo thành công!</p>";
    
    // Tạo bảng product_tags
    $sql_product_tags = "
    CREATE TABLE IF NOT EXISTS `product_tags` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `product_id` int(11) NOT NULL,
      `tag_id` int(11) NOT NULL,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `product_tag_unique` (`product_id`, `tag_id`),
      KEY `product_id` (`product_id`),
      KEY `tag_id` (`tag_id`),
      CONSTRAINT `product_tags_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
      CONSTRAINT `product_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql_product_tags);
    echo "<p>✅ Bảng 'product_tags' đã được tạo thành công!</p>";
    
    // Kiểm tra các bảng đã tồn tại
    $tables = ['tags', 'product_tags'];
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if ($stmt->fetch()) {
            echo "<p>✅ Bảng '$table' đã tồn tại</p>";
        } else {
            echo "<p>❌ Bảng '$table' chưa tồn tại</p>";
        }
    }
    
    echo "<h3>✅ Hoàn thành! Bạn có thể truy cập:</h3>";
    echo "<ul>";
    echo "<li><a href='admin/products.php'>Quản lý sản phẩm</a></li>";
    echo "<li><a href='admin/tags.php'>Quản lý tags</a></li>";
    echo "<li><a href='admin/categories.php'>Quản lý danh mục</a></li>";
    echo "<li><a href='admin/materials.php'>Quản lý chất liệu</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p>❌ Lỗi: " . $e->getMessage() . "</p>";
}
?> 