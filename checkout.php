<?php
session_start();
require_once 'includes/config.php';

// Ensure session is working properly
if (session_status() !== PHP_SESSION_ACTIVE) {
    error_log("Checkout: Session not active!");
}

// Check if user is logged in or has temp order or order_id in URL
$is_logged_in = isLoggedIn();
$has_cart = isset($_SESSION['cart']) && !empty($_SESSION['cart']);
$has_temp_order = isset($_SESSION['temp_order']) && $_SESSION['temp_order'] !== null && $_SESSION['temp_order'] !== '';
$guest_order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

// For multi-device support, prioritize order_id from URL over session temp_order
if ($guest_order_id > 0) {
    // If we have order_id in URL, use it and update session
    $_SESSION['temp_order'] = $guest_order_id;
    $has_temp_order = true;
}

// Debug logging
error_log("Checkout: Session check - is_logged_in: " . ($is_logged_in ? 'true' : 'false') . ", user_id: " . ($_SESSION['user_id'] ?? 'NULL') . ", has_cart: " . ($has_cart ? 'true' : 'false') . ", has_temp_order: " . ($has_temp_order ? 'true' : 'false') . ", temp_order value: " . ($_SESSION['temp_order'] ?? 'NULL') . ", guest_order_id: " . $guest_order_id . ", REQUEST_URI: " . $_SERVER['REQUEST_URI']);

// SIMPLIFIED LOGIC: Allow access if any of these conditions are met:
// 1. User is logged in with cart
// 2. User is logged in with temp_order
// 3. Guest user has order_id in URL (verified to exist and belong to guest)
// 4. Guest user has temp_order in session

$can_access = false;
$access_reason = "";

if ($is_logged_in && $has_cart) {
    $can_access = true;
    $access_reason = "logged_in_with_cart";
} elseif ($is_logged_in && $has_temp_order) {
    $can_access = true;
    $access_reason = "logged_in_with_temp_order";
} elseif (!$is_logged_in && $guest_order_id > 0) {
    // Verify guest order exists and belongs to guest
    $stmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id IS NULL");
    $stmt->execute([$guest_order_id]);
    $guest_order_exists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($guest_order_exists) {
        $can_access = true;
        $access_reason = "guest_with_valid_order_id";
    } else {
        error_log("Checkout: Guest order #$guest_order_id not found or belongs to logged user");
    }
} elseif (!$is_logged_in && $has_temp_order) {
    // Verify temp_order exists and belongs to guest
    $stmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id IS NULL");
    $stmt->execute([$_SESSION['temp_order']]);
    $temp_order_exists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($temp_order_exists) {
        $can_access = true;
        $access_reason = "guest_with_valid_temp_order";
    } else {
        error_log("Checkout: Temp order #" . $_SESSION['temp_order'] . " not found or belongs to logged user");
        unset($_SESSION['temp_order']); // Clean up invalid session
    }
}

error_log("Checkout: Access decision - can_access: " . ($can_access ? 'true' : 'false') . ", reason: " . $access_reason);

if (!$can_access) {
    error_log("Checkout: Redirecting to login - no valid access method found");
    redirectTo('dang-nhap?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// This check is now handled by the simplified logic above

// Separate cart items by type
$print_items = [];
$file_items = [];
$cart_total = 0;

// Process items based on access method
if ($access_reason === "logged_in_with_cart") {
    // Logged in user with cart - process cart items
    // Nếu người dùng đăng nhập có temp_order, xóa nó đi để tránh xung đột
    if ($has_temp_order) {
        unset($_SESSION['temp_order']);
    }
    
    foreach ($_SESSION['cart'] as $item) {
        $item_total = $item['price'] * $item['quantity'];
        $cart_total += $item_total;
        
        if ($item['purchase_type'] === 'print') {
            $print_items[] = $item;
        } else if ($item['purchase_type'] === 'file') {
            $file_items[] = $item;
        }
    }
} elseif ($access_reason === "logged_in_with_temp_order") {
    // Logged in user with temp_order - this is an edge case, redirect to account
    unset($_SESSION['temp_order']);
    redirectTo('tai-khoan');
} elseif ($access_reason === "guest_with_valid_order_id" || $access_reason === "guest_with_valid_temp_order") {
    // Guest user with valid order - process the order
    $order_id_to_process = $guest_order_id > 0 ? $guest_order_id : $_SESSION['temp_order'];
    error_log("Checkout: Processing order #$order_id_to_process for guest user (from " . ($guest_order_id > 0 ? 'URL' : 'session') . ")");
    
    $stmt = $pdo->prepare("SELECT o.*, p.title, p.image FROM orders o JOIN products p ON o.product_id = p.id WHERE o.id = ? AND o.user_id IS NULL");
    $stmt->execute([$order_id_to_process]);
    $guest_order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    error_log("Checkout: Guest order found: " . ($guest_order ? 'true' : 'false') . ", type: " . ($guest_order['type'] ?? 'NULL') . ", order_id: " . $order_id_to_process);
    
    if ($guest_order) {
        $cart_total = $guest_order['total_price']; // Only one product for guest
        if ($guest_order['type'] === 'print') {
            $print_items[] = [
                'product_id' => $guest_order['product_id'],
                'title' => $guest_order['title'],
                'image' => $guest_order['image'],
                'price' => $guest_order['total_price'],
                'quantity' => $guest_order['quantity'],
                'purchase_type' => 'print'
            ];
        } else {
            $file_items[] = [
                'product_id' => $guest_order['product_id'],
                'title' => $guest_order['title'],
                'image' => $guest_order['image'],
                'price' => $guest_order['total_price'],
                'quantity' => $guest_order['quantity'],
                'purchase_type' => 'file'
            ];
        }
        
        // Cập nhật session temp_order nếu truy cập qua URL để tránh xung đột
        if (!$has_temp_order && $guest_order_id > 0) {
            $_SESSION['temp_order'] = $guest_order_id;
        }
    }
}

// Handle form submission - create orders and redirect appropriately
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        $print_order_ids = [];
        $file_order_ids = [];
        
        // Process based on access method
        if ($access_reason === "guest_with_valid_order_id" || $access_reason === "guest_with_valid_temp_order") {
            // Guest user with existing order - update the existing order
            $order_id_to_update = $guest_order_id > 0 ? $guest_order_id : $_SESSION['temp_order'];
            error_log("Checkout: Using existing order #$order_id_to_update for guest user");
            
            // Update the existing order with notes
            $stmt = $pdo->prepare("UPDATE orders SET notes = ? WHERE id = ? AND user_id IS NULL");
            $stmt->execute([$notes, $order_id_to_update]);
            
            // Get the order details
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id IS NULL");
            $stmt->execute([$order_id_to_update]);
            $guest_order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($guest_order && $guest_order['type'] === 'print') {
                $print_order_ids[] = $order_id_to_update;
            } else if ($guest_order) {
                $file_order_ids[] = $order_id_to_update;
            }
            
            // Chỉ xóa temp_order khỏi session sau khi redirect thành công
            // Không xóa ở đây để tránh bị bắt đăng nhập khi redirect
            
        } elseif ($access_reason === "logged_in_with_cart") {
            // Create new orders for logged in users or when no temp order exists
            // Create orders for print items
            if (!empty($print_items)) {
                $contact_method = $_POST['contact_method'] ?? 'zalo';
                $contact_text = $contact_method === 'facebook' ? 'Liên hệ Facebook để xác nhận' : 'Liên hệ Zalo để xác nhận';
                
                foreach ($print_items as $item) {
                    $item_total = $item['price'] * $item['quantity'];
                    
                    $user_id = $is_logged_in ? $_SESSION['user_id'] : null;
                    
                    $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id, type, quantity, total_price, status, notes) VALUES (?, ?, ?, ?, ?, 'pending', ?)");
                    $stmt->execute([
                        $user_id, 
                        $item['product_id'], 
                        $item['purchase_type'], 
                        $item['quantity'], 
                        $item_total, 
                        'Đơn hàng đặt in - ' . $contact_text
                    ]);
                    
                    $print_order_ids[] = $pdo->lastInsertId();
                }
            }
            
            // Create orders for file items
            if (!empty($file_items)) {
                foreach ($file_items as $item) {
                    $item_total = $item['price'] * $item['quantity'];
                    
                    $user_id = $is_logged_in ? $_SESSION['user_id'] : null;
                    
                    // Debug logging
                    error_log("Creating file order: user_id=" . ($user_id ?? 'NULL') . ", is_logged_in=" . ($is_logged_in ? 'true' : 'false'));
                    
                    $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id, type, quantity, total_price, status, notes) VALUES (?, ?, ?, ?, ?, 'pending', ?)");
                    $stmt->execute([
                        $user_id, 
                        $item['product_id'], 
                        $item['purchase_type'], 
                        $item['quantity'], 
                        $item_total, 
                        $notes
                    ]);
                    
                    $new_order_id = $pdo->lastInsertId();
                    $file_order_ids[] = $new_order_id;
                    
                    // Debug logging
                    error_log("Created file order #$new_order_id with user_id=" . ($user_id ?? 'NULL'));
                }
            }
            
            // Clear cart
            unset($_SESSION['cart']);
        }
        
        $pdo->commit();
        
        // Redirect based on order types and contact method
        $contact_method = $_POST['contact_method'] ?? 'zalo';
        
        // Debug logging before redirect
        error_log("Checkout: About to redirect - is_logged_in: " . ($is_logged_in ? 'true' : 'false') . ", session user_id: " . ($_SESSION['user_id'] ?? 'NULL'));
        
        if (!empty($print_order_ids) && !empty($file_order_ids)) {
            // Both types exist - redirect to Zalo for print orders
            redirectTo("https://zalo.me/0946525984");
        } elseif (!empty($print_order_ids)) {
            // Only print orders - redirect based on contact method
            if ($contact_method === 'facebook') {
                redirectTo("https://www.messenger.com/t/103458725765147/?messaging_source=source%3Apages%3Amessage_shortlink&source_id=1441792&recurring_notification=0");
            } else {
                redirectTo("https://zalo.me/0946525984");
            }
                         } elseif (!empty($file_order_ids)) {
             // Only file orders - redirect to payment using JavaScript to preserve session
             error_log("Checkout: Redirecting to payment.php with order_id: " . $file_order_ids[0]);
             
             // Ensure session is written before redirect
             session_write_close();
             
                         // Redirect to payment page
            echo "<script>window.location.href = 'payment.php?order_id=" . $file_order_ids[0] . "';</script>";
             exit();
         }
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Có lỗi xảy ra khi tạo đơn hàng. Vui lòng thử lại.';
    }
}

require_once 'includes/header.php';
?>


<div class="container">
    <div class="checkout-container">
        <h2>Xác nhận đơn hàng</h2>
        
        <?php if (isset($error) && $error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        

        
        <div class="checkout-form">
            <div class="row">
                <div class="col-md-8">
                    <div class="order-details">
                        <h3>Thông tin đơn hàng</h3>
                        
                        <!-- Print Items Section -->
                        <?php if (!empty($print_items)): ?>
                            <div class="order-section">
                                <h4 class="section-title print-section">
                                    <i class="fa fa-print"></i> Sản phẩm đặt in
                                </h4>
                                <div class="cart-items">
                                    <?php foreach ($print_items as $index => $item): ?>
                                        <div class="cart-item-checkout">
                                            <div class="product-image">
                                                <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['title']); ?>">
                                            </div>
                                            <div class="product-info">
                                                <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                                <p class="product-type">
                                                    <strong>Hình thức:</strong> Đặt in tranh
                                                </p>
                                                <p class="product-quantity">
                                                    <strong>Giá:</strong> 70.000 - 120.000 VND/m²
                                                </p>
                                            </div>
                                            <div class="product-price">
                                                70.000 - 120.000 VND/m²
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="section-total">
                                    <strong>Tổng sản phẩm đặt in: 70.000 - 120.000 VND/m²</strong>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- File Items Section -->
                        <?php if (!empty($file_items)): ?>
                            <div class="order-section">
                                <h4 class="section-title file-section">
                                    <i class="fa fa-file-image-o"></i> Sản phẩm file gốc
                                </h4>
                                <div class="cart-items">
                                    <?php foreach ($file_items as $index => $item): ?>
                                        <div class="cart-item-checkout">
                                            <div class="product-image">
                                                <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($item['title']); ?>">
                                            </div>
                                            <div class="product-info">
                                                <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                                <p class="product-type">
                                                    <strong>Hình thức:</strong> Mua file gốc
                                                </p>

                                            </div>
                                            <div class="product-price">
                                                <?php echo formatPrice($item['price'] * $item['quantity']); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="section-total">
                                    <strong>Tổng sản phẩm file gốc: <?php echo formatPrice(array_sum(array_map(function($item) { return $item['price'] * $item['quantity']; }, $file_items))); ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            
                            <div class="order-total">
                                <h4>Tổng cộng: <span id="totalPrice"><?php echo formatPrice($cart_total); ?></span></h4>
                            </div>
                            
                            <div class="checkout-actions">
                                <?php if (!empty($print_items) && !empty($file_items)): ?>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-arrow-right"></i> Tiếp tục (Đặt in → Zalo, File → Thanh toán)
                                    </button>
                                <?php elseif (!empty($print_items)): ?>
                                    <button type="submit" name="contact_method" value="facebook" class="btn btn-primary" style="margin-right: 10px;">
                                        <i class="fa fa-facebook"></i> Tiếp tục đặt in (Liên hệ Facebook)
                                    </button>
                                    <button type="submit" name="contact_method" value="zalo" class="btn btn-primary">
                                        <i class="fa fa-arrow-right"></i> Tiếp tục đặt in (Liên hệ Zalo)
                                    </button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-arrow-right"></i> Tiếp tục thanh toán
                                    </button>
                                <?php endif; ?>
                                <?php if ($is_logged_in): ?>
                                    <a href="tai-khoan" class="btn btn-outline">Quay lại giỏ hàng</a>
                                <?php else: ?>
                                    <a href="javascript:clearTempOrderAndGoBack()" class="btn btn-outline">Quay lại</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="payment-info">
                        <h3>Quy trình thanh toán</h3>
                        
                        <div class="payment-methods">
                            <h4>Phương thức thanh toán:</h4>
                            <ul>
                                <li>✓ Chuyển khoản ngân hàng VIB</li>
                                <li>✓ Thanh toán khi nhận hàng (COD) - Chỉ cho đặt in</li>
                            </ul>
                        </div>
                        
                        <div class="order-process">
                            <h4>Quy trình mua hàng:</h4>
                            <ol>
                                <li><strong>Chọn sản phẩm:</strong> Xem và chọn sản phẩm mong muốn</li>
                                <li><strong>Chọn hình thức mua:</strong>
                                    <ul style="margin: 0.5rem 0 0.5rem 1rem; padding-left: 1rem;">
                                        <li>• <strong>Đặt in:</strong> Chọn chất liệu → Tư vấn Zalo/Facebook</li>
                                        <li>• <strong>File gốc:</strong> Mua ngay → Thanh toán trực tiếp</li>
                                    </ul>
                                </li>
                                <li><strong>Xác nhận đơn hàng:</strong> Kiểm tra thông tin tại trang checkout</li>
                                <li><strong>Thanh toán:</strong>
                                    <ul style="margin: 0.5rem 0 0.5rem 1rem; padding-left: 1rem;">
                                        <li>• <strong>Đặt in:</strong> Liên hệ Zalo/Facebook để tư vấn và thanh toán</li>
                                        <li>• <strong>File gốc:</strong> Chuyển khoản VIB hoặc COD</li>
                                    </ul>
                                </li>
                                <li><strong>Gửi biên lai:</strong> Chụp ảnh biên lai và gửi qua Zalo/Facebook/Email</li>
                                <li><strong>Nhận sản phẩm:</strong> 
                                    <ul style="margin: 0.5rem 0 0.5rem 1rem; padding-left: 1rem;">
                                        <li>• <strong>Đặt in:</strong> Giao hàng tận nơi</li>
                                        <li>• <strong>File gốc:</strong> Gửi file qua email</li>
                                    </ul>
                                </li>
                            </ol>
                        </div>
                        
                        <div class="support-info">
                            <h4>Liên hệ hỗ trợ:</h4>
                            <p><i class="fa fa-phone"></i> 0946525984</p>
                            <p><i class="fa fa-envelope"></i> thuvientranh.com@gmail.com</p>
                            <p><i class="fa fa-clock-o"></i> 8:00 - 22:00 hàng ngày</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.checkout-container {
    background-color: #fff;
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    margin-bottom: 2rem;
}

.checkout-container h2 {
    margin-bottom: 2rem;
    color: #333;
    text-align: center;
}

.order-separation-notice {
    background: #d1ecf1;
    border: 1px solid #bee5eb;
    color: #0c5460;
    margin-bottom: 2rem;
}

.order-separation-notice h4 {
    color: #0c5460;
    margin-bottom: 1rem;
}

.order-separation-notice ul {
    margin: 1rem 0;
    padding-left: 1.5rem;
}

.order-separation-notice li {
    margin-bottom: 0.5rem;
}

.order-details {
    background-color: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 1rem;
}

.order-details h3 {
    margin-bottom: 1.5rem;
    color: #333;
}

.order-section {
    margin-bottom: 2rem;
    padding: 1rem;
    background: white;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.section-title {
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid;
    font-size: 1.1rem;
}

.section-title.print-section {
    color: #28a745;
    border-bottom-color: #28a745;
}

.section-title.file-section {
    color: #007bff;
    border-bottom-color: #007bff;
}

.section-total {
    text-align: right;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 4px;
    margin-top: 1rem;
    color: #333;
}

.cart-items {
    margin-bottom: 1rem;
}

.cart-item-checkout {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 1rem;
    border: 1px solid #e9ecef;
}

.product-image img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 4px;
}

.product-info {
    flex: 1;
}

.product-info h4 {
    margin-bottom: 0.5rem;
    color: #333;
}

.product-type, .product-quantity {
    margin-bottom: 0.25rem;
    color: #666;
    font-size: 0.9rem;
}

.product-price {
    font-weight: bold;
    color: #333;
    font-size: 1.1rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: bold;
    color: #333;
}

.form-control {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ced4da;
    border-radius: 4px;
    font-size: 1rem;
}

.form-control:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.order-total {
    background: #e9ecef;
    padding: 1rem;
    border-radius: 4px;
    margin-bottom: 1.5rem;
    text-align: right;
}

.order-total h4 {
    margin: 0;
    color: #333;
    font-size: 1.2rem;
}

.checkout-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

.btn {
    padding: 0.75rem 1.5rem;
    border-radius: 4px;
    text-decoration: none;
    font-weight: 500;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-primary {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.btn-primary:hover {
    background: #0056b3;
    border-color: #0056b3;
    color: white;
}

.btn-outline {
    background: transparent;
    color: #007bff;
    border-color: #007bff;
}

.btn-outline:hover {
    background: #007bff;
    color: white;
}

.payment-info {
    background-color: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.payment-info h3 {
    margin-bottom: 1.5rem;
    color: #333;
}

.payment-info h4 {
    margin-bottom: 1rem;
    color: #333;
    font-size: 1rem;
}

.payment-methods ul, .order-process ol {
    padding-left: 1.5rem;
    margin-bottom: 1.5rem;
}

.payment-methods li, .order-process li {
    margin-bottom: 0.5rem;
    color: #666;
}

.support-info p {
    margin-bottom: 0.5rem;
    color: #666;
}

.support-info i {
    margin-right: 0.5rem;
    color: #007bff;
}

.alert {
    padding: 1rem;
    border-radius: 4px;
    margin-bottom: 1rem;
}

.alert-danger {
    background: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
}

.alert-success {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
}

.alert-info {
    background: #d1ecf1;
    border: 1px solid #bee5eb;
    color: #0c5460;
}

@media (max-width: 768px) {
    .cart-item-checkout {
        flex-direction: column;
        text-align: center;
    }
    
    .product-price {
        margin-top: 1rem;
    }
    
    .checkout-actions {
        flex-direction: column;
    }
    
    .checkout-container {
        padding: 1rem;
    }
    
    .section-total {
        text-align: center;
    }
}
</style>

<script>
function clearTempOrderAndGoBack() {
    // Gọi API để xóa temp_order
    fetch('xoa-don-hang-tam', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Xóa thành công, quay lại trang trước
            history.back();
        } else {
            // Nếu có lỗi, vẫn quay lại nhưng hiển thị thông báo
            console.error('Lỗi khi xóa đơn hàng tạm thời:', data.message);
            history.back();
        }
    })
    .catch(error => {
        console.error('Lỗi:', error);
        // Nếu có lỗi network, vẫn quay lại
        history.back();
    });
}

// Xử lý khi người dùng thoát khỏi trang (beforeunload)
// Chỉ xóa temp_order khi người dùng không đăng nhập để tránh giỏ hàng ảo
window.addEventListener('beforeunload', function(e) {
    <?php if (!$is_logged_in && $has_temp_order): ?>
    // Gửi request để xóa temp_order khi thoát trang
    navigator.sendBeacon('xoa-don-hang-tam', JSON.stringify({}));
    <?php endif; ?>
});
</script>

<?php require_once 'includes/footer.php'; ?> 
