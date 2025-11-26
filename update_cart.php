<?php
session_start();
require_once 'includes/config.php';

// Kiểm tra đăng nhập
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện thao tác này']);
    exit();
}

// Kiểm tra method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit();
}

// Lấy action từ request
$action = $_POST['action'] ?? '';

// Khởi tạo giỏ hàng nếu chưa có
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'update_quantity':
        $index = (int)($_POST['index'] ?? -1);
        $change = (int)($_POST['change'] ?? 0);
        
        if ($index < 0 || $index >= count($_SESSION['cart'])) {
            echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại trong giỏ hàng']);
            exit();
        }
        
        $new_quantity = $_SESSION['cart'][$index]['quantity'] + $change;
        
        if ($new_quantity <= 0) {
            // Xóa sản phẩm nếu số lượng <= 0
            array_splice($_SESSION['cart'], $index, 1);
            echo json_encode([
                'success' => true, 
                'message' => 'Đã xóa sản phẩm khỏi giỏ hàng',
                'item_count' => count($_SESSION['cart'])
            ]);
        } else {
            // Cập nhật số lượng
            $_SESSION['cart'][$index]['quantity'] = $new_quantity;
            echo json_encode([
                'success' => true, 
                'message' => 'Đã cập nhật số lượng sản phẩm',
                'item_count' => count($_SESSION['cart'])
            ]);
        }
        break;
        
    case 'remove_item':
        $index = (int)($_POST['index'] ?? -1);
        
        if ($index < 0 || $index >= count($_SESSION['cart'])) {
            echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại trong giỏ hàng']);
            exit();
        }
        
        // Xóa sản phẩm
        array_splice($_SESSION['cart'], $index, 1);
        echo json_encode([
            'success' => true, 
            'message' => 'Đã xóa sản phẩm khỏi giỏ hàng',
            'item_count' => count($_SESSION['cart'])
        ]);
        break;
        
    case 'clear_cart':
        // Xóa toàn bộ giỏ hàng
        $_SESSION['cart'] = [];
        echo json_encode([
            'success' => true, 
            'message' => 'Đã xóa toàn bộ giỏ hàng',
            'item_count' => 0
        ]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);
        break;
}
?> 