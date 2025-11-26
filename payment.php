<?php
session_start();
require_once 'includes/config.php';

// Ensure session is working properly
if (session_status() !== PHP_SESSION_ACTIVE) {
    error_log("Payment: Session not active!");
}

// Check if user is logged in or has valid order
$is_logged_in = isLoggedIn();
$order_id = (int)($_GET['order_id'] ?? 0);
$next_orders = $_GET['next_orders'] ?? '';
$error = '';
$success = '';

// Debug logging
error_log("Payment: Session data - user_id: " . ($_SESSION['user_id'] ?? 'NULL') . ", is_logged_in: " . ($is_logged_in ? 'true' : 'false'));

// Get order details
if ($order_id <= 0) {
    error_log("Payment: Invalid order_id: $order_id");
    redirectTo('./');
}

$order = getOrderWithDetails($order_id);

if (!$order) {
    error_log("Payment: Order not found: $order_id");
    redirectTo('./');
}

error_log("Payment: Order found - ID: $order_id, Type: " . $order['type'] . ", User ID: " . ($order['user_id'] ?? 'NULL') . ", is_logged_in: " . ($is_logged_in ? 'true' : 'false'));

// Check if user has access to this order
if ($is_logged_in) {
    // Logged in user - check if they own the order
    error_log("Payment: Logged in user check - order user_id: " . ($order['user_id'] ?? 'NULL') . ", session user_id: " . $_SESSION['user_id']);
    if ($order['user_id'] != $_SESSION['user_id']) {
        error_log("Payment access denied: Logged in user doesn't own order #$order_id");
        redirectTo('./');
    }
} else {
    // Guest user - check if order belongs to guest user (user_id is null)
    error_log("Payment: Guest user check - order user_id: " . ($order['user_id'] ?? 'NULL'));
    
    // Allow guest checkout if order has null user_id (guest order)
    if ($order['user_id'] !== null) {
        // This order belongs to a registered user, guest cannot access
        error_log("Payment access denied: Guest user trying to access order #$order_id belonging to user_id: " . $order['user_id']);
        redirectTo('dang-nhap?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

// Parse next orders if available
$next_order_ids = [];
if (!empty($next_orders)) {
    $next_order_ids = array_map('intval', explode(',', $next_orders));
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {

                
            case 'file_customer_info':
                // Handle customer info for file orders
                if ($order['type'] === 'file') {
                    $customer_name = sanitizeInput($_POST['customer_name']);
                    $customer_phone = sanitizeInput($_POST['customer_phone'] ?? '');
                    $customer_email = sanitizeInput($_POST['customer_email']);
                    $notes = sanitizeInput($_POST['notes'] ?? '');
                    
                    // For file orders, only require email
                    if (empty($customer_email)) {
                        $error = "Vui lòng điền đầy đủ thông tin bắt buộc.";
                    } else {
                        // Update order with customer info
                        $stmt = $pdo->prepare("
                            UPDATE orders SET 
                                customer_name = ?, customer_phone = ?, customer_email = ?, notes = ?
                            WHERE id = ?
                        ");
                        if ($stmt->execute([$customer_name, $customer_phone, $customer_email, $notes, $order_id])) {
                            $order['customer_name'] = $customer_name;
                            $order['customer_phone'] = $customer_phone;
                            $order['customer_email'] = $customer_email;
                            $order['notes'] = $notes;
                            
                            // Don't show success message here, just update the order data
                            // The success message will be shown after payment is completed
                        } else {
                            $error = "Có lỗi xảy ra khi cập nhật đơn hàng.";
                        }
                    }
                }
                break;
                
                         case 'confirm_payment':
                 // Handle payment confirmation for file orders
                 if ($order['type'] === 'file') {
                     // Update order status to pending
                     $stmt = $pdo->prepare("UPDATE orders SET status = 'pending' WHERE id = ?");
                     if ($stmt->execute([$order_id])) {
                         $success = "Xác nhận thanh toán thành công! Đơn hàng đã được chuyển sang trạng thái chờ xác nhận.";
                         $order['status'] = 'pending';
                         
                         // Check if there are more orders to process
                         if (!empty($next_order_ids)) {
                             $success .= " Chuyển đến đơn hàng tiếp theo...";
                         }
                         
                         // Xóa temp_order khỏi session nếu đây là guest user
                         if (!$is_logged_in && isset($_SESSION['temp_order']) && $_SESSION['temp_order'] == $order_id) {
                             unset($_SESSION['temp_order']);
                         }
                     } else {
                         $error = "Có lỗi xảy ra khi cập nhật đơn hàng.";
                     }
                 }
                 break;
                 
             case 'upload_receipt':
                 // Handle receipt upload
                 if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
                     $upload_dir = 'uploads/receipts/';
                     if (!is_dir($upload_dir)) {
                         mkdir($upload_dir, 0777, true);
                     }
                     
                     $file_name = uniqid() . '_' . basename($_FILES['receipt_image']['name']);
                     $target_file = $upload_dir . $file_name;
                     $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                     
                     // Validate file type
                     $allowed_types = array('jpg', 'png', 'jpeg', 'gif');
                     if (!in_array($imageFileType, $allowed_types)) {
                         $error = "Chỉ cho phép tải lên file JPG, JPEG, PNG & GIF.";
                     } else if (move_uploaded_file($_FILES['receipt_image']['tmp_name'], $target_file)) {
                         // Update order with receipt image
                         $stmt = $pdo->prepare("UPDATE orders SET payment_image = ?, status = 'pending' WHERE id = ?");
                         if ($stmt->execute([$target_file, $order_id])) {
                             $success = "Tải lên biên lai thành công! Đơn hàng đã được chuyển sang trạng thái chờ xác nhận.";
                             $order['payment_image'] = $target_file;
                             $order['status'] = 'pending';
                             
                             // Check if there are more orders to process
                             if (!empty($next_order_ids)) {
                                 $success .= " Chuyển đến đơn hàng tiếp theo...";
                             }
                             
                             // Xóa temp_order khỏi session nếu đây là guest user
                             if (!$is_logged_in && isset($_SESSION['temp_order']) && $_SESSION['temp_order'] == $order_id) {
                                 unset($_SESSION['temp_order']);
                             }
                         } else {
                             $error = "Có lỗi xảy ra khi cập nhật đơn hàng.";
                         }
                     } else {
                         $error = "Có lỗi xảy ra khi tải lên file.";
                     }
                 } else {
                     $error = "Vui lòng chọn file ảnh biên lai.";
                 }
                 break;
        }
    }
}

require_once 'includes/header.php';
?>

    <link rel="stylesheet" href="<?php echo asset('assets/css/payment.css'); ?>">

<style>
.next-orders-notice {
    background: #e7f3ff;
    border: 1px solid #b3d9ff;
    border-radius: 8px;
    padding: 1.5rem;
    margin-top: 1.5rem;
}

.info-message {
    margin: 1.5rem 0;
}

.info-message .alert-info {
    background: #d1ecf1;
    border: 1px solid #bee5eb;
    color: #0c5460;
    border-radius: 8px;
    padding: 1rem;
}

.info-message .alert-info h4 {
    margin-bottom: 0.5rem;
    color: #0c5460;
}

.info-message .alert-info i {
    margin-right: 0.5rem;
}

.next-orders-notice h4 {
    color: #0056b3;
    margin-bottom: 1rem;
}

.next-orders-notice p {
    color: #333;
    margin-bottom: 1.5rem;
}

.next-orders-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.next-orders-actions .btn {
    padding: 0.75rem 1.5rem;
    border-radius: 4px;
    text-decoration: none;
    font-weight: 500;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.3s ease;
}

.next-orders-actions .btn-primary {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.next-orders-actions .btn-primary:hover {
    background: #0056b3;
    border-color: #0056b3;
    color: white;
}

.next-orders-actions .btn-outline {
    background: transparent;
    color: #007bff;
    border-color: #007bff;
}

.next-orders-actions .btn-outline:hover {
    background: #007bff;
    color: white;
}

.orders-progress {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 2rem;
}

.progress-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.current-order {
    color: #007bff;
    font-weight: 500;
}

.remaining-orders {
    color: #6c757d;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #007bff, #28a745);
    border-radius: 4px;
    transition: width 0.3s ease;
}

@media (max-width: 768px) {
    .next-orders-actions {
        flex-direction: column;
    }
    
    .progress-info {
        flex-direction: column;
        gap: 0.5rem;
        text-align: center;
    }
}

.bank-transfer-details .alert-info {
    background: #d1ecf1;
    border: 1px solid #bee5eb;
    color: #0c5460;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1.5rem;
}

.bank-transfer-details .alert-info i {
    margin-right: 0.5rem;
}

.bank-transfer-details .alert-info strong {
    color: #0c5460;
}

.qr-code-container {
    text-align: center;
    margin: 15px 0;
}

 .qr-code-container img {
     max-width: 200px;
     width: 100%;
     height: auto;
     border: 2px solid #e9ecef;
     border-radius: 8px;
     box-shadow: 0 2px 8px rgba(0,0,0,0.1);
 }
 
 .contact-buttons {
     display: flex;
     gap: 1rem;
     justify-content: center;
     margin: 2rem 0;
     flex-wrap: wrap;
 }
 
 .contact-buttons .btn {
     padding: 0.75rem 1.5rem;
     border-radius: 4px;
     text-decoration: none;
     font-weight: 500;
     border: 1px solid transparent;
     cursor: pointer;
     transition: all 0.3s ease;
     display: inline-flex;
     align-items: center;
     gap: 0.5rem;
 }
 
 .contact-buttons .btn-success {
     background: #28a745;
     color: white;
     border-color: #28a745;
 }
 
 .contact-buttons .btn-success:hover {
     background: #218838;
     border-color: #1e7e34;
     color: white;
 }
 
 .contact-buttons .btn-primary {
     background: #007bff;
     color: white;
     border-color: #007bff;
 }
 
 .contact-buttons .btn-primary:hover {
     background: #0056b3;
     border-color: #0056b3;
     color: white;
 }
 
 .contact-buttons .btn-warning {
     background: #ffc107;
     color: #212529;
     border-color: #ffc107;
 }
 
 .contact-buttons .btn-warning:hover {
     background: #e0a800;
     border-color: #d39e00;
     color: #212529;
 }
 
 .payment-instructions {
     background: #f8f9fa;
     border: 1px solid #e9ecef;
     border-radius: 8px;
     padding: 1.5rem;
     margin-top: 1.5rem;
 }
 
 .payment-instructions h5 {
     color: #333;
     margin-bottom: 1rem;
 }
 
 .payment-instructions p {
     color: #666;
     margin-bottom: 1.5rem;
 }
 
 .copy-info-section {
     text-align: center;
     margin-bottom: 1rem;
 }
 
 .copy-info-section .btn-info {
     background: #17a2b8;
     border-color: #17a2b8;
     color: white;
 }
 
 .copy-info-section .btn-info:hover {
     background: #138496;
     border-color: #117a8b;
     color: white;
 }
 
                               /* Payment page contact buttons - matching footer buttons */
     .payment-instructions .btn-call-now {
         position: static !important;
         right: auto !important;
         bottom: auto !important;
         width: 180px !important;
         min-width: 180px !important;
         margin-bottom: 0 !important;
         z-index: auto !important;
         padding: 12px 15px !important;
         white-space: nowrap !important;
         overflow: hidden !important;
         text-overflow: ellipsis !important;
     }
     
     .payment-instructions .btn-call-now img {
         width: 24px !important;
         height: 24px !important;
     }
     
     .payment-instructions .btn-call-now span {
         font-size: 14px !important;
         font-weight: 500 !important;
     }
  
        .payment-instructions .contact-buttons {
        display: flex;
        flex-direction: row;
        gap: 15px;
        margin: 2rem 0;
        justify-content: center;
    }
</style>


<div class="container">
    <div class="payment-container">
        <h2>Thanh toán đơn hàng #<?php echo $order_id; ?></h2>
        
        <?php if (!empty($next_order_ids)): ?>
            <div class="orders-progress">
                <div class="progress-info">
                    <span class="current-order">Đơn hàng hiện tại: #<?php echo $order_id; ?></span>
                    <span class="remaining-orders">Còn <?php echo count($next_order_ids); ?> đơn hàng cần thanh toán</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo (1 / (count($next_order_ids) + 1)) * 100; ?>%"></div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Order Summary -->
        <div class="order-summary">
            <h3>Thông tin đơn hàng</h3>
            <div class="order-details">
                <div class="product-info">
                    <img src="<?php echo htmlspecialchars($order['product_image']); ?>" 
                         alt="<?php echo htmlspecialchars($order['product_title']); ?>">
                    <div>
                        <h4><?php echo htmlspecialchars($order['product_title']); ?></h4>
                                                 <p>Hình thức: <?php echo $order['type'] === 'print' ? 'Đặt in tranh' : 'Mua file gốc'; ?></p>
                         <p>Giá: <?php echo $order['type'] === 'print' ? '70.000 - 120.000 VND/m²' : formatPrice($order['total_price']); ?></p>
                    </div>
                </div>
            </div>
        </div>


                         <!-- File Order Form -->
             <div class="payment-form">
                 <h3>Thanh toán mua file gốc</h3>
                 
                 <!-- Bank Transfer Details -->
                 <div class="bank-transfer-details">
                     <h4>Thông tin chuyển khoản</h4>
                     <div class="bank-info">
                         <p><strong>Ngân hàng:</strong> VIB</p>
                         <p><strong>Số tài khoản:</strong> 188011</p>
                         <p><strong>Chủ tài khoản:</strong> NGUYEN VAN HUY</p>
                         <p><strong>Nội dung:</strong> Thanh toan don hang #<?php echo $order_id; ?></p>
                         <p><strong>QR chuyển khoản:</strong></p>
                         <div class="qr-code-container">
                             <img src="/assets/images/qr_code.jpg" alt="QR Code">
                         </div>
                     </div>
                     
                     <div class="payment-instructions">
                         <h5>Hướng dẫn nhận sản phẩm:</h5>
                         <p>Vui lòng sau khi chuyển khoản gửi biên lai qua Zalo/Facebook/Email để nhận file gốc.</p>
                         
                         <!-- Copy Info Button -->
                         <div class="copy-info-section" style="margin-bottom: 1rem;">
                             <button type="button" class="btn btn-info btn-sm" onclick="copyOrderInfo()">
                                 <i class="fa fa-copy"></i> Copy thông tin đơn hàng
                             </button>
                             <small class="text-muted d-block mt-1">
                                 <i class="fa fa-info-circle"></i> Copy thông tin để gửi kèm biên lai
                             </small>
                         </div>
                         
                                                   <div class="contact-buttons">
                              <a href="https://zalo.me/0934493670" target="_blank" class="btn-call-now btn-call-now-2 btn-call-now-3" onclick="confirmPayment()">
                                  <i class="fa"><img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/zaloicon.png?1735524264839" alt="hotline" /></i>
                                  <span>0934493670</span>
                              </a>
                              <a href="https://www.messenger.com/t/103458725765147/?messaging_source=source%3Apages%3Amessage_shortlink&source_id=1441792&recurring_notification=0" target="_blank" class="btn-call-now btn-call-now-2" onclick="confirmPayment()">
                                  <i class="fa"><img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/mess-icon.png?1735524264839" alt="hotline" width="42"/></i>
                                  <span>Messenger</span>
                              </a>
                              <a href="mailto:thuvientranh.com@gmail.com?subject=Thanh toán đơn hàng #<?php echo $order_id; ?>&body=Đã thanh toán đơn hàng #<?php echo $order_id; ?>" class="btn-call-now" onclick="confirmPayment()">
                                  <i class="fa"><img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/phoneico.svg?1735524264839" alt="hotline" /></i>
                                  <span>Email</span>
                              </a>
                          </div>
                     </div>
                 </div>
             </div>

                                   <!-- Success Message -->
          <?php if ($success): ?>
              <div class="success-message">
                  <h3>Cảm ơn bạn đã mua hàng!</h3>
                  <p>Đơn hàng của bạn đã được xử lý thành công. Chúng tôi sẽ liên hệ với bạn sớm nhất.</p>
                  
                  <?php if ($is_logged_in): ?>
                      <div class="contact-buttons">
                          <a href="https://zalo.me/0934493670" target="_blank" class="btn btn-success">
                              <i class="fa fa-phone"></i> Liên hệ Zalo
                          </a>
                          <a href="https://www.messenger.com/t/103458725765147/?messaging_source=source%3Apages%3Amessage_shortlink&source_id=1441792&recurring_notification=0" target="_blank" class="btn btn-primary">
                              <i class="fa fa-facebook"></i> Liên hệ Facebook
                          </a>
                      </div>
                      
                      <?php if (!empty($next_order_ids)): ?>
                          <div class="next-orders-notice">
                              <h4><i class="fa fa-arrow-right"></i> Còn <?php echo count($next_order_ids); ?> đơn hàng cần thanh toán</h4>
                              <p>Bạn có thể tiếp tục thanh toán đơn hàng tiếp theo hoặc quay lại tài khoản để xem tất cả đơn hàng.</p>
                              <div class="next-orders-actions">
                                  <a href="thanh-toan?order_id=<?php echo $next_order_ids[0]; ?>&next_orders=<?php echo implode(',', array_slice($next_order_ids, 1)); ?>" 
                                     class="btn btn-primary">
                                      <i class="fa fa-arrow-right"></i> Thanh toán đơn hàng tiếp theo
                                  </a>
                                  <a href="tai-khoan" class="btn btn-outline">Xem tất cả đơn hàng</a>
                              </div>
                          </div>
                      <?php else: ?>
                          <a href="tai-khoan" class="btn btn-outline">Xem đơn hàng của tôi</a>
                      <?php endif; ?>
                  <?php endif; ?>
              </div>
          <?php endif; ?>
        
        

    </div>
</div>

 <script>
 // Copy order information function
   function copyOrderInfo() {
      const orderInfo = `Đơn hàng #<?php echo $order_id; ?>

Tên sản phẩm: <?php echo htmlspecialchars($order['product_title']); ?>

Mã sản phẩm: <?php echo htmlspecialchars($order['product_id']); ?>

Loại mua: <?php echo $order['type'] === 'print' ? 'Đặt in tranh' : 'Mua file gốc'; ?>

Giá: <?php echo $order['type'] === 'print' ? '70.000 - 120.000 VND/m²' : formatPrice($order['total_price']); ?>

Tổng cộng: <?php echo formatPrice($order['total_price']); ?>

---
Thông tin thanh toán:
Đã thanh toán qua chuyển khoản ngân hàng VIB
Số tài khoản: 188011
Chủ tài khoản: NGUYEN VAN HUY

Vui lòng xác nhận và gửi file gốc sớm nhất. Cảm ơn!`;

     if (navigator.clipboard && window.isSecureContext) {
         navigator.clipboard.writeText(orderInfo).then(function() {
             showNotification('Đã copy thông tin đơn hàng!', 'success');
         }).catch(function() {
             fallbackCopyTextToClipboard(orderInfo);
         });
     } else {
         fallbackCopyTextToClipboard(orderInfo);
     }
 }

 function fallbackCopyTextToClipboard(text) {
     const textArea = document.createElement("textarea");
     textArea.value = text;
     textArea.style.top = "0";
     textArea.style.left = "0";
     textArea.style.position = "fixed";
     document.body.appendChild(textArea);
     textArea.focus();
     textArea.select();
     
     try {
         const successful = document.execCommand('copy');
         if (successful) {
             showNotification('Đã copy thông tin đơn hàng!', 'success');
         } else {
             showNotification('Không thể copy thông tin', 'error');
         }
     } catch (err) {
         showNotification('Không thể copy thông tin', 'error');
     }
     
     document.body.removeChild(textArea);
 }

   // Confirm payment function
  function confirmPayment() {
      // Send AJAX request to confirm payment
      const formData = new FormData();
      formData.append('action', 'confirm_payment');
      
      fetch(window.location.href, {
          method: 'POST',
          body: formData
      })
      .then(response => response.text())
      .then(data => {
          // Show success notification immediately
          showNotification('Đã xác nhận thanh toán thành công!', 'success');
          
          // Reload page after a short delay to show success message
          setTimeout(() => {
              window.location.reload();
          }, 1500);
      })
      .catch(error => {
          console.error('Error:', error);
          showNotification('Có lỗi xảy ra khi xác nhận thanh toán', 'error');
      });
  }

 // Show notification function
 function showNotification(message, type) {
     const notification = document.createElement('div');
     notification.className = `alert alert-${type === 'success' ? 'success' : 'danger'}`;
     notification.style.position = 'fixed';
     notification.style.top = '20px';
     notification.style.right = '20px';
     notification.style.zIndex = '9999';
     notification.style.minWidth = '300px';
     notification.textContent = message;
     
     document.body.appendChild(notification);
     
     setTimeout(() => {
         notification.remove();
     }, 3000);
 }
 </script>

<?php require_once 'includes/footer.php'; ?> 
