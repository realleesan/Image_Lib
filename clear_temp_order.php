<?php
session_start();
require_once 'includes/config.php';

// CHỈ XÓA TEMP_ORDER KHỎI SESSION, KHÔNG XÓA KHỎI DATABASE
// Để giữ lại đơn hàng cho thống kê và admin quản lý
if (isset($_SESSION['temp_order'])) {
    // Chỉ xóa temp_order khỏi session
    unset($_SESSION['temp_order']);
}

// Xóa cart nếu có
if (isset($_SESSION['cart'])) {
    unset($_SESSION['cart']);
}

// Trả về JSON response
header('Content-Type: application/json');
echo json_encode(['success' => true, 'message' => 'Đã xóa đơn hàng tạm thời khỏi giỏ hàng (giữ lại trong database)']);
?>
