<?php
session_start();
require_once 'includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirectTo('./');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm_password) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = 'Email này đã được sử dụng.';
        } else {
            // Create new user
            try {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");
                $stmt->execute([$name, $email, $password]);
                
                $success = 'Đăng ký thành công! Bạn có thể đăng nhập ngay bây giờ.';
                
                // Auto login after registration
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'user';
                
                // Redirect to homepage
                header("refresh:2;url=./");
                
            } catch (PDOException $e) {
                $error = 'Có lỗi xảy ra. Vui lòng thử lại.';
            }
        }
    }
}

require_once 'includes/header.php';
?>

    <link rel="stylesheet" href="<?php echo asset('assets/css/register.css'); ?>">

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
            <h2>Đăng ký tài khoản</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Họ và tên:</label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        class="form-control" 
                        value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                        required
                    >
                </div>
                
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
                    <label for="password">Mật khẩu:</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        minlength="6"
                        required
                    >
                    <small class="form-text">Tối thiểu 6 ký tự</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Xác nhận mật khẩu:</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        class="form-control" 
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" required>
                        <span>Tôi đồng ý với <a href="#" onclick="openModal('terms')">điều khoản sử dụng</a> và <a href="#" onclick="openModal('privacy')">chính sách bảo mật</a></span>
                    </label>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Đăng ký</button>
                </div>
            </form>
            
            <div class="auth-links">
                <p>Đã có tài khoản? <a href="/dang-nhap">Đăng nhập ngay</a></p>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Terms and Privacy -->
<div id="modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modal-title">Điều khoản sử dụng</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body" id="modal-body">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<script src="<?php echo asset('assets/js/register.js'); ?>"></script>

<?php require_once 'includes/footer.php'; ?> 
