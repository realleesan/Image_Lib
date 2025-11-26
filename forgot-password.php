<?php
session_start();
require_once 'includes/config.php';

// Nếu đã đăng nhập thì chuyển về trang chủ
if (isLoggedIn()) {
    redirectTo('./');
}

$error = '';
$success = '';
$step = $_GET['step'] ?? 'email'; // email, verify, reset

// Xử lý form nhập email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'email') {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Vui lòng nhập email của bạn.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        // Kiểm tra email có tồn tại trong database không
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            $error = 'Email này chưa được đăng ký trong hệ thống.';
        } else {
            // Tạo mã xác nhận 5 số
            $otp = str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);
            
            // Lưu mã vào database với thời hạn 10 phút
            $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))");
            $stmt->execute([$email, $otp]);
            
            // Gửi email chứa mã xác nhận
            $subject = "Mã xác nhận đặt lại mật khẩu - Thư Viện Tranh";
            $message = "Xin chào {$user['name']},\n\n";
            $message .= "Bạn đã yêu cầu đặt lại mật khẩu cho tài khoản tại Thư Viện Tranh.\n\n";
            $message .= "Mã xác nhận của bạn là: {$otp}\n\n";
            $message .= "Mã này có hiệu lực trong 10 phút.\n";
            $message .= "Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này.\n\n";
            $message .= "Trân trọng,\nThư Viện Tranh";
            
            if (sendEmail($email, $subject, $message)) {
                $_SESSION['reset_email'] = $email;
                redirectTo('quen-mat-khau?step=verify');
            } else {
                $error = 'Không thể gửi email. Vui lòng thử lại sau.';
            }
        }
    }
}

// Xử lý form xác nhận mã OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'verify') {
    $otp = sanitizeInput($_POST['otp'] ?? '');
    $email = $_SESSION['reset_email'] ?? '';
    
    if (empty($email)) {
        redirectTo('quen-mat-khau');
    }
    
    if (empty($otp)) {
        $error = 'Vui lòng nhập mã xác nhận.';
    } else {
        // Kiểm tra mã OTP
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND token = ? AND used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$email, $otp]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$reset) {
            $error = 'Mã xác nhận không đúng hoặc đã hết hạn.';
        } else {
            // Đánh dấu mã đã sử dụng
            $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
            $stmt->execute([$reset['id']]);
            
            $_SESSION['reset_token'] = $otp;
            redirectTo('quen-mat-khau?step=reset');
        }
    }
}

// Xử lý form đặt mật khẩu mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'reset') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email = $_SESSION['reset_email'] ?? '';
    $token = $_SESSION['reset_token'] ?? '';
    
    if (empty($email) || empty($token)) {
        redirectTo('quen-mat-khau');
    }
    
    if (empty($password)) {
        $error = 'Vui lòng nhập mật khẩu mới.';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm_password) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        // Cập nhật mật khẩu mới
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        if ($stmt->execute([$password, $email])) {
            // Xóa session
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_token']);
            
            $success = 'Mật khẩu đã được đặt lại thành công. Bạn có thể đăng nhập với mật khẩu mới.';
            $step = 'success';
        } else {
            $error = 'Có lỗi xảy ra. Vui lòng thử lại.';
        }
    }
}

require_once 'includes/header.php';
?>
    <link rel="stylesheet" href="<?php echo asset('assets/css/login.css'); ?>">

<div class="container">
    <div class="list-cate">
        <ul>
            <?php foreach(getCategories() as $category): ?>
                <li><a href="/danh-muc/<?php echo $category['slug']; ?>"><?php echo $category['name']; ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="container">
    <div class="auth-container">
        <div class="auth-form">
            <h2>Quên mật khẩu</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($step === 'email'): ?>
                <!-- Bước 1: Nhập email -->
                <p class="text-muted">Nhập email đã đăng ký để nhận mã xác nhận đặt lại mật khẩu.</p>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-block">Gửi mã xác nhận</button>
                    </div>
                </form>
                
            <?php elseif ($step === 'verify'): ?>
                <!-- Bước 2: Xác nhận mã OTP -->
                <p class="text-muted">Mã xác nhận đã được gửi đến email: <strong><?php echo htmlspecialchars($_SESSION['reset_email'] ?? ''); ?></strong></p>
                <p class="text-muted">Vui lòng kiểm tra email và nhập mã 5 số.</p>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="otp">Mã xác nhận:</label>
                        <input 
                            type="text" 
                            id="otp" 
                            name="otp" 
                            class="form-control" 
                            maxlength="5" 
                            pattern="[0-9]{5}"
                            placeholder="Nhập mã 5 số"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-block">Xác nhận</button>
                    </div>
                </form>
                
                <div class="text-center mt-3">
                    <a href="/quen-mat-khau" class="btn btn-link">Quay lại nhập email khác</a>
                </div>
                
            <?php elseif ($step === 'reset'): ?>
                <!-- Bước 3: Đặt mật khẩu mới -->
                <p class="text-muted">Vui lòng nhập mật khẩu mới cho tài khoản.</p>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="password">Mật khẩu mới:</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control" 
                            minlength="6"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Xác nhận mật khẩu:</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-control" 
                            minlength="6"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-block">Đặt lại mật khẩu</button>
                    </div>
                </form>
                
            <?php elseif ($step === 'success'): ?>
                <!-- Thành công -->
                <div class="text-center">
                    <div class="alert alert-success">
                        <i class="fa fa-check-circle" style="font-size: 48px; color: #28a745;"></i>
                        <h4 class="mt-3">Đặt lại mật khẩu thành công!</h4>
                        <p>Mật khẩu của bạn đã được cập nhật. Bạn có thể đăng nhập với mật khẩu mới.</p>
                    </div>
                    
                    <a href="/dang-nhap" class="btn btn-primary">Đăng nhập ngay</a>
                </div>
            <?php endif; ?>
            
            <div class="auth-links">
                <p><a href="/dang-nhap">← Quay lại đăng nhập</a></p>
                <p>Chưa có tài khoản? <a href="/dang-ky">Đăng ký ngay</a></p>
            </div>
        </div>
    </div>
</div>

<script>
// Auto focus vào input đầu tiên
document.addEventListener('DOMContentLoaded', function() {
    const firstInput = document.querySelector('input[type="email"], input[type="text"], input[type="password"]');
    if (firstInput) {
        firstInput.focus();
    }
    
    // Format OTP input
    const otpInput = document.getElementById('otp');
    if (otpInput) {
        otpInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '').substring(0, 5);
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 
