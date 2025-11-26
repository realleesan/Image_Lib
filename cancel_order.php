<?php
session_start();
require_once 'includes/config.php';

// Kiểm tra đăng nhập
if (!isLoggedIn()) {
    redirectTo('dang-nhap');
}

$user_id = $_SESSION['user_id'];
$order_id = (int)($_GET['order_id'] ?? 0);
$error = '';
$success = '';

// Kiểm tra order_id
if ($order_id <= 0) {
    redirectTo('tai-khoan?error=invalid_order');
}

// Lấy thông tin đơn hàng
$stmt = $pdo->prepare("
    SELECT o.*, p.title as product_title 
    FROM orders o 
    LEFT JOIN products p ON o.product_id = p.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Kiểm tra đơn hàng có tồn tại và thuộc về user không
if (!$order) {
    redirectTo('tai-khoan?error=order_not_found');
}

// Kiểm tra trạng thái đơn hàng - chỉ cho phép hủy khi đang chờ xác nhận
if ($order['status'] !== 'pending') {
    redirectTo('tai-khoan?error=cannot_cancel');
}

// Kiểm tra đơn hàng có thông tin khách hàng chưa
$can_cancel = ($order['customer_name'] && $order['customer_email']);

if (!$can_cancel) {
    redirectTo('tai-khoan?error=cannot_cancel&reason=no_customer_info');
}

// Xử lý hủy đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirm_cancel']) && $_POST['confirm_cancel'] === 'yes') {
        // Cập nhật trạng thái đơn hàng thành cancelled
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$order_id, $user_id])) {
            $success = "Đơn hàng #{$order_id} đã được hủy thành công!";
        } else {
            $error = "Có lỗi xảy ra khi hủy đơn hàng.";
        }
    } else {
        $error = "Xác nhận hủy đơn hàng không hợp lệ.";
    }
}

// Redirect về tai-khoan với thông báo
$redirect_url = 'tai-khoan';
if ($success) {
    $redirect_url .= '?success=' . urlencode($success);
} elseif ($error) {
    $redirect_url .= '?error=' . urlencode($error);
}

redirectTo($redirect_url);
?> 
