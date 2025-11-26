<?php
require_once 'includes/config.php';

try {
    // Thêm cột price vào bảng materials
    $sql = "ALTER TABLE materials ADD COLUMN price_per_sqm DECIMAL(10,2) DEFAULT 0.00 AFTER image";
    $pdo->exec($sql);
    
    // Cập nhật giá mặc định cho các chất liệu hiện có
    $materials = [
        ['name' => 'Canvas', 'price' => 95000],
        ['name' => 'Lụa bóng', 'price' => 120000],
        ['name' => 'Decal', 'price' => 90000],
        ['name' => 'Bạt', 'price' => 70000]
    ];
    
    foreach ($materials as $material) {
        $stmt = $pdo->prepare("UPDATE materials SET price_per_sqm = ? WHERE name LIKE ?");
        $stmt->execute([$material['price'], '%' . $material['name'] . '%']);
    }
    
    echo "Đã thêm cột price_per_sqm vào bảng materials thành công!";
    
} catch (PDOException $e) {
    echo "Lỗi: " . $e->getMessage();
}
?>
