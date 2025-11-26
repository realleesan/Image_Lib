<?php
session_start();
require_once 'includes/config.php';

// Kiểm tra action
$action = isset($_POST['action']) ? $_POST['action'] : 'add_to_cart';

// Nếu là consult_only hoặc buy_now thì không cần đăng nhập
if ($action !== 'consult_only' && $action !== 'buy_now') {
    // Kiểm tra đăng nhập cho các action khác
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng', 'redirect' => '/dang-nhap']);
        exit();
    }
}

// Kiểm tra method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit();
}

// Lấy dữ liệu từ request
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$purchase_type = isset($_POST['purchase_type']) ? $_POST['purchase_type'] : 'print';
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
$consult_type = isset($_POST['consult_type']) ? $_POST['consult_type'] : '';
$material_id = isset($_POST['material_id']) ? (int)$_POST['material_id'] : 0;

// Validate dữ liệu
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID sản phẩm không hợp lệ']);
    exit();
}

if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Số lượng phải lớn hơn 0']);
    exit();
}

if (!in_array($purchase_type, ['print', 'file'])) {
    echo json_encode(['success' => false, 'message' => 'Loại mua hàng không hợp lệ']);
    exit();
}

// Validate consult_type nếu có
if ($consult_type && !in_array($consult_type, ['zalo', 'facebook'])) {
    echo json_encode(['success' => false, 'message' => 'Loại tư vấn không hợp lệ']);
    exit();
}

// Lấy thông tin sản phẩm
$product = getProductById($product_id);
if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại']);
    exit();
}

// Tính giá dựa trên loại mua hàng và chất liệu
if ($purchase_type === 'file') {
    $price = $product['original_price'] ?: 50000;
} else {
    // Đặt in - tính giá theo chất liệu
    if ($material_id > 0) {
        $material = getMaterialById($material_id);
        $price = $material ? $material['price_per_sqm'] : 0;
    } else {
        $price = 0; // Không có chất liệu được chọn
    }
}

// Nếu có consult_type, tạo đơn hàng pending thay vì thêm vào giỏ hàng
if ($consult_type) {
    try {
        // Tạo đơn hàng với trạng thái pending
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id, type, quantity, total_price, status, notes) VALUES (?, ?, ?, ?, ?, 'pending', ?)");
        
        $consult_text = $consult_type === 'zalo' ? 'Tư vấn qua Zalo' : 'Tư vấn qua Facebook';
        $material_info = '';
        $final_price = 0;
        if ($material_id > 0 && $purchase_type === 'print') {
            $material = getMaterialById($material_id);
            if ($material) {
                $material_info = " - Chất liệu: {$material['name']} (" . number_format($material['price_per_sqm'], 0, ',', '.') . " VND/m²)";
                $final_price = $material['price_per_sqm'];
            }
        }
        $notes = "Đơn hàng {$purchase_type} - {$consult_text} - {$product['title']}{$material_info}";
        
        // Nếu không đăng nhập, sử dụng user_id = NULL
        $user_id = isLoggedIn() ? $_SESSION['user_id'] : null;
        
        $stmt->execute([
            $user_id,
            $product_id,
            $purchase_type,
            $quantity,
            $final_price,
            $notes
        ]);
        
        $order_id = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Đã tạo đơn hàng tư vấn',
            'order_id' => $order_id,
            'consult_type' => $consult_type
        ]);
        
    } catch (PDOException $e) {
        error_log("Error creating pending order: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi tạo đơn hàng: ' . $e->getMessage()]);
    }
    exit();
}

// Nếu có action buy_now, tạo đơn hàng và chuyển đến checkout
if ($action === 'buy_now') {
    try {
        // Tạo đơn hàng với trạng thái draft cho người dùng không đăng nhập mua file gốc
        // Chỉ chuyển thành pending khi họ bấm nút nhận file qua Zalo/Facebook/Gmail
        $initial_status = (!isLoggedIn() && $purchase_type === 'file') ? 'draft' : 'pending';
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id, type, quantity, total_price, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $notes = "Đơn hàng {$purchase_type} - Mua ngay - {$product['title']}";
        
        // Nếu không đăng nhập, sử dụng user_id = NULL
        $user_id = isLoggedIn() ? $_SESSION['user_id'] : null;
        
        $stmt->execute([
            $user_id,
            $product_id,
            $purchase_type,
            $quantity,
            $price,
            $initial_status,
            $notes
        ]);
        
        $order_id = $pdo->lastInsertId();
        
        // Đối với người dùng không đăng nhập mua file gốc, lưu order_id vào session để redirect
        // Nhưng không bắt buộc phải có session này để truy cập checkout
        if (!isLoggedIn()) {
            $_SESSION['temp_order'] = $order_id;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Đã tạo đơn hàng thành công',
            'order_id' => $order_id
        ]);
        
    } catch (PDOException $e) {
        error_log("Error creating buy now order: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi tạo đơn hàng: ' . $e->getMessage()]);
    }
    exit();
}

// Thêm vào giỏ hàng (nếu không có consult_type)
    // Khởi tạo giỏ hàng nếu chưa có
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Kiểm tra xem sản phẩm đã có trong giỏ hàng chưa
    $cart_item_key = $product_id . '_' . $purchase_type;
    $item_exists = false;

    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['product_id'] == $product_id && $item['purchase_type'] == $purchase_type) {
            // Cập nhật số lượng nếu sản phẩm đã tồn tại
            $_SESSION['cart'][$key]['quantity'] += $quantity;
            $item_exists = true;
            break;
        }
    }

    // Thêm sản phẩm mới vào giỏ hàng nếu chưa tồn tại
    if (!$item_exists) {
        $_SESSION['cart'][] = [
            'product_id' => $product_id,
            'title' => $product['title'],
            'image' => $product['image'],
            'price' => $price,
            'purchase_type' => $purchase_type,
            'quantity' => $quantity,
            'added_at' => date('Y-m-d H:i:s')
        ];
    }

    // Tính tổng số sản phẩm trong giỏ hàng
    $total_items = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total_items += $item['quantity'];
    }

    echo json_encode([
        'success' => true, 
        'message' => 'Đã thêm sản phẩm vào giỏ hàng thành công!', 
        'cart_count' => $total_items,
        'product_title' => $product['title']
    ]);
?> 