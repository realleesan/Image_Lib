<?php
require_once 'includes/config.php';

try {
    // Thêm cột show_on_homepage vào bảng materials
    $sql = "ALTER TABLE materials ADD COLUMN show_on_homepage TINYINT(1) DEFAULT 0 AFTER show_in_dropdown";
    $pdo->exec($sql);
    
    // Cập nhật các chất liệu hiện có để hiển thị trên trang chủ (mặc định là 0)
    $stmt = $pdo->prepare("UPDATE materials SET show_on_homepage = 0");
    $stmt->execute();
    
    echo "Đã thêm cột show_on_homepage vào bảng materials thành công!";
    echo "<br>Các chất liệu hiện có đã được đánh dấu không hiển thị trên trang chủ (mặc định).";
    
} catch (PDOException $e) {
    echo "Lỗi: " . $e->getMessage();
}
?>
