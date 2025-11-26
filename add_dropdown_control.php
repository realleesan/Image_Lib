<?php
require_once 'includes/config.php';

try {
    // Thêm cột show_in_dropdown vào bảng materials
    $sql = "ALTER TABLE materials ADD COLUMN show_in_dropdown TINYINT(1) DEFAULT 0 AFTER price_per_sqm";
    $pdo->exec($sql);
    
    // Cập nhật các chất liệu hiện có để hiển thị trong dropdown (chỉ những chất liệu có giá > 0)
    $stmt = $pdo->prepare("UPDATE materials SET show_in_dropdown = 1 WHERE price_per_sqm > 0");
    $stmt->execute();
    
    echo "Đã thêm cột show_in_dropdown vào bảng materials thành công!";
    echo "<br>Các chất liệu có giá > 0 đã được đánh dấu hiển thị trong dropdown.";
    
} catch (PDOException $e) {
    echo "Lỗi: " . $e->getMessage();
}
?>
