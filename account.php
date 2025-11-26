<?php
session_start();
require_once 'includes/config.php';

// Kiểm tra đăng nhập
if (!isLoggedIn()) {
    // Lưu URL hiện tại để redirect sau khi đăng nhập
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    redirectTo('dang-nhap');
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Lấy thông tin user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Kiểm tra nếu không tìm thấy user
if (!$user) {
    // Xóa session và redirect về trang đăng nhập
    session_destroy();
    redirectTo('dang-nhap?error=user_not_found');
}

// Lấy đơn hàng của user (hiển thị tất cả đơn hàng chưa hủy, bao gồm cả đơn hàng đặt in pending)
$stmt = $pdo->prepare("
    SELECT o.*, p.title as product_title, p.image as product_image, p.price as product_price 
    FROM orders o 
    LEFT JOIN products p ON o.product_id = p.id 
    WHERE o.user_id = ? 
    AND o.status != 'cancelled'
    AND (
        o.status != 'pending' 
        OR (o.status = 'pending' AND o.customer_name IS NOT NULL AND o.customer_email IS NOT NULL)
        OR (o.status = 'pending' AND o.type = 'print')
    )
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê đơn hàng (tính tất cả đơn hàng có thông tin khách hàng và đơn hàng đặt in)
$stmt = $pdo->prepare("
    SELECT 
        -- Tổng đơn hàng: đang chờ + đã xác nhận + đã thanh toán (bao gồm đơn hàng đặt in)
        SUM(CASE WHEN 
            (status = 'pending' AND customer_name IS NOT NULL AND customer_email IS NOT NULL)
            OR (status = 'pending' AND type = 'print')
            OR status IN ('confirmed', 'paid')
            THEN 1 ELSE 0 END) as total_orders,
        
        -- Đang chờ: pending và có thông tin khách hàng hoặc đơn hàng đặt in
        SUM(CASE WHEN 
            (status = 'pending' AND customer_name IS NOT NULL AND customer_email IS NOT NULL)
            OR (status = 'pending' AND type = 'print')
            THEN 1 ELSE 0 END) as pending_orders,
        
        -- Đã xác nhận: confirmed hoặc paid
        SUM(CASE WHEN status IN ('confirmed', 'paid') THEN 1 ELSE 0 END) as confirmed_orders,
        
        -- Đã thanh toán: chỉ paid
        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
        
        -- Tổng chi tiêu: chỉ tính các đơn hàng đã thanh toán
        SUM(CASE WHEN status = 'paid' THEN total_price ELSE 0 END) as total_spent
    FROM orders 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$order_stats = $stmt->fetch(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>
    <link rel="stylesheet" href="<?php echo asset('assets/css/account.css'); ?>">

<div class="container">
    <div class="list-cate">
        <ul>
            <?php foreach(getCategories() as $category): ?>
                <li><a href="/danh-muc/<?php echo $category['slug']; ?>"><?php echo $category['name']; ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="account-container">
    <!-- Thông báo lỗi/thành công -->
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?php 
            $error_message = '';
            switch ($_GET['error']) {
                case 'invalid_order':
                    $error_message = 'Đơn hàng không hợp lệ.';
                    break;
                case 'order_not_found':
                    $error_message = 'Không tìm thấy đơn hàng.';
                    break;
                case 'cannot_cancel':
                    if (isset($_GET['reason']) && $_GET['reason'] === 'no_customer_info') {
                        $error_message = 'Không thể hủy đơn hàng này vì chưa có thông tin khách hàng.';
                    } else {
                        $error_message = 'Không thể hủy đơn hàng này.';
                    }
                    break;
                default:
                    $error_message = htmlspecialchars($_GET['error']);
            }
            echo $error_message;
            ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <!-- Header với nút đăng xuất -->
    <div class="account-header">
        <div class="account-header-content">
            <div class="account-header-text">
                <h1>Tài khoản của tôi</h1>
                <p>Xin chào, <?php echo htmlspecialchars($user_name); ?>!</p>
            </div>
            <div class="account-header-actions">
                <a href="/dang-xuat" class="logout-btn">
                    <i class="fa fa-sign-out"></i> Đăng xuất
                </a>
            </div>
        </div>
    </div>

    <!-- Thông tin tài khoản -->
    <div class="account-section">
        <h2>Thông tin tài khoản</h2>
        <div class="user-info">
            <div class="info-group">
                <label>Họ và tên:</label>
                <div class="value"><?php echo htmlspecialchars($user['name']); ?></div>
            </div>
            <div class="info-group">
                <label>Email:</label>
                <div class="value"><?php echo htmlspecialchars($user['email']); ?></div>
            </div>
            <div class="info-group">
                <label>Ngày tham gia:</label>
                <div class="value"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></div>
            </div>
            <div class="info-group">
                <label>Vai trò:</label>
                <div class="value"><?php echo $user['role'] === 'admin' ? 'Quản trị viên' : 'Khách hàng'; ?></div>
            </div>
        </div>
    </div>

    <!-- Thống kê đơn giản -->
    <div class="account-stats">
        <div class="stat-card">
            <h3>Tổng đơn hàng</h3>
            <div class="number"><?php echo $order_stats['total_orders']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Đang chờ</h3>
            <div class="number"><?php echo $order_stats['pending_orders']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Đã xác nhận</h3>
            <div class="number"><?php echo $order_stats['confirmed_orders']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Đã thanh toán</h3>
            <div class="number"><?php echo $order_stats['paid_orders']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Tổng chi tiêu</h3>
            <div class="number"><?php echo formatPrice($order_stats['total_spent'] ?? 0); ?></div>
        </div>
    </div>

    <!-- Giỏ hàng -->
    <div class="account-section">
        <h2>Giỏ hàng của tôi</h2>
        <?php if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])): ?>
            <div class="empty-state">
                <i class="fa fa-shopping-cart"></i>
                <h3>Giỏ hàng trống</h3>
                <p>Bạn chưa có sản phẩm nào trong giỏ hàng. Hãy khám phá các sản phẩm của chúng tôi!</p>
                <a href="tat-ca-san-pham" class="btn-primary">Xem sản phẩm</a>
            </div>
        <?php else: ?>
            <div class="cart-list">
                <?php 
                $cart_total = 0;
                foreach ($_SESSION['cart'] as $index => $item): 
                    $item_total = $item['price'] * $item['quantity'];
                    $cart_total += $item_total;
                ?>
                    <div class="cart-item">
                        <div class="cart-item-image">
                            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>">
                        </div>
                        <div class="cart-item-info">
                            <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                            <p class="cart-item-type">
                                Loại: <?php echo $item['purchase_type'] === 'print' ? 'In tranh' : 'File gốc'; ?>
                            </p>
                            <p class="cart-item-price">
                                Giá: <?php echo $item['purchase_type'] === 'print' ? '70.000 - 120.000 VND/m²' : formatPrice($item['price']); ?>
                            </p>
                        </div>
                        <?php if ($item['purchase_type'] === 'print'): ?>
                        <div class="cart-item-quantity">
                            <label>Số lượng:</label>
                            <div class="quantity-controls">
                                <button type="button" onclick="updateCartQuantity(<?php echo $index; ?>, -1)" class="qty-btn">-</button>
                                <span class="qty-display"><?php echo $item['quantity']; ?></span>
                                <button type="button" onclick="updateCartQuantity(<?php echo $index; ?>, 1)" class="qty-btn">+</button>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="cart-item-total">
                            <strong><?php echo formatPrice($item_total); ?></strong>
                        </div>
                        <div class="cart-item-actions">
                            <button type="button" onclick="removeFromCart(<?php echo $index; ?>)" class="btn-remove">
                                <i class="fa fa-trash"></i> Xóa
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="cart-summary">
                    <div class="cart-total">
                        <h3>Tổng cộng: <?php echo formatPrice($cart_total); ?></h3>
                    </div>
                    <div class="cart-actions">
                        <a href="/tat-ca-san-pham" class="btn btn-outline">Tiếp tục mua hàng</a>
                        <a href="/gio-hang" class="btn btn-primary">Thanh toán</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Đơn hàng của tôi -->
    <div class="account-section">
        <h2>Đơn hàng của tôi</h2>
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="fa fa-shopping-cart"></i>
                <h3>Chưa có đơn hàng nào</h3>
                <p>Bạn chưa có đơn hàng nào. Hãy khám phá các sản phẩm của chúng tôi!</p>
                <a href="tat-ca-san-pham" class="btn-primary">Xem sản phẩm</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-item">
                        <div class="order-header">
                            <div>
                                <span class="order-id">Đơn hàng #<?php echo $order['id']; ?></span>
                                <span class="order-date"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                            </div>
                            <span class="order-status status-<?php echo $order['status']; ?>">
                                <?php
                                $status_labels = [
                                    'pending' => 'Chờ xác nhận',
                                    'confirmed' => 'Đã xác nhận',
                                    'paid' => 'Đã thanh toán',
                                    'shipping' => 'Đang vận chuyển',
                                    'cancelled' => 'Đã hủy'
                                ];
                                echo $status_labels[$order['status']] ?? $order['status'];
                                ?>
                            </span>
                        </div>
                        
                        <div class="order-details">
                            <?php if ($order['product_image']): ?>
                                <img src="<?php echo htmlspecialchars($order['product_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($order['product_title']); ?>" 
                                     class="product-image">
                            <?php else: ?>
                                <div class="product-image" style="background: #ddd; display: flex; align-items: center; justify-content: center;">
                                    <i class="fa fa-image" style="font-size: 2em; color: #999;"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="product-info">
                                <h4><?php echo htmlspecialchars($order['product_title'] ?? 'Sản phẩm không xác định'); ?></h4>
                                <p>Loại: <?php echo $order['type'] === 'print' ? 'In tranh' : 'File gốc'; ?></p>
                                <p>Số lượng: <?php echo $order['quantity']; ?></p>
                                <?php if ($order['notes']): ?>
                                    <p>Ghi chú: <?php echo htmlspecialchars($order['notes']); ?></p>
                                <?php endif; ?>
                                
                                <!-- Thông báo trạng thái thanh toán -->
                                <?php if ($order['status'] === 'pending'): ?>
                                    <?php if ($order['type'] === 'print'): ?>
                                        <!-- Đơn hàng đặt in -->
                                        <p class="payment-status"><i class="fa fa-info-circle"></i> Đơn hàng đặt in - Liên hệ Zalo/Facebook để xác nhận</p>
                                    <?php else: ?>
                                        <!-- Đơn hàng file gốc -->
                                        <?php if ($order['payment_image']): ?>
                                            <p class="payment-status"><i class="fa fa-check-circle"></i> Đã tải lên biên lai thanh toán</p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="order-price">
                                <?php echo $order['type'] === 'print' ? '70.000 - 120.000 VND/m²' : formatPrice($order['total_price']); ?>
                            </div>
                        </div>
                        
                        <?php if ($order['payment_image']): ?>
                            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #dee2e6;">
                                <strong>Ảnh thanh toán:</strong>
                                <img src="<?php echo htmlspecialchars(imageUrl($order['payment_image'])); ?>" 
                                     alt="Payment" style="max-width: 200px; margin-top: 10px; border-radius: 5px;">
                            </div>
                        <?php endif; ?>
                        
                        <!-- Nút hủy đơn hàng -->
                        <?php 
                        // Chỉ hiển thị nút hủy cho đơn hàng file gốc đang chờ xác nhận
                        $can_cancel = ($order['status'] === 'pending') && 
                                    ($order['type'] === 'file') &&
                                    ($order['customer_name'] && $order['customer_email']);
                        ?>
                        <?php if ($can_cancel): ?>
                            <div class="order-actions" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #dee2e6; text-align: right;">
                                <button type="button" class="btn btn-danger btn-sm" onclick="confirmCancelOrder(<?php echo $order['id']; ?>)">
                                    <i class="fa fa-times"></i> Hủy đơn hàng
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script src="<?php echo asset('assets/js/account.js'); ?>"></script>

<script>
// Hàm xác nhận hủy đơn hàng
function confirmCancelOrder(orderId) {
    if (confirm('Bạn có chắc chắn muốn hủy đơn hàng #' + orderId + '?\n\nHành động này không thể hoàn tác.')) {
        // Tạo form ẩn để submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'huy-don-hang?order_id=' + orderId;
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'confirm_cancel';
        input.value = 'yes';
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}


</script> 
