<?php
session_start();
require_once 'includes/config.php';

// Don't redirect if already logged in - allow access to registration link
// Only redirect if user is trying to login while already logged in
if (isLoggedIn() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    redirectTo('./');
}

$email = '';
$password = '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    } else {
        // Check user credentials
        $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && $password === $user['password']) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            // Redirect admin to dashboard, regular users to intended page or homepage
            if ($user['role'] === 'admin') {
                redirectTo('admin/dashboard.php');
            } else {
                $redirect = $_SESSION['redirect_after_login'] ?? $_GET['redirect'] ?? './';
                unset($_SESSION['redirect_after_login']); // Clear the redirect URL
                redirectTo($redirect);
            }
        } else {
            $error = 'Email hoặc mật khẩu không đúng.';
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
            <h2>Đăng nhập</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error']) && $_GET['error'] === 'user_not_found'): ?>
                <div class="alert alert-warning">Phiên đăng nhập đã hết hạn hoặc tài khoản không tồn tại. Vui lòng đăng nhập lại.</div>
            <?php endif; ?>
            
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
                    <label for="password">Mật khẩu:</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        required
                    >
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
                </div>
            </form>
            
            <div class="auth-links">
                <p>Chưa có tài khoản? <a href="/dang-ky">Đăng ký ngay</a></p>
                <p><a href="/quen-mat-khau">Quên mật khẩu?</a></p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 
