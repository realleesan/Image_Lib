<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Cập nhật tất cả sản phẩm để xóa giá đặt in
        $stmt = $pdo->prepare("UPDATE products SET price = 0 WHERE price > 0");
        $result = $stmt->execute();
        
        if ($result) {
            $affectedRows = $stmt->rowCount();
            $message = "Đã cập nhật thành công {$affectedRows} sản phẩm. Tất cả giá đặt in đã được đặt về 0.";
        } else {
            $error = "Có lỗi xảy ra khi cập nhật database.";
        }
    } catch (Exception $e) {
        $error = "Lỗi: " . $e->getMessage();
    }
}

// Lấy thống kê hiện tại
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products");
$stmt->execute();
$totalProducts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE price > 0");
$stmt->execute();
$productsWithPrice = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE price = 0 OR price IS NULL");
$stmt->execute();
$productsWithoutPrice = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cập nhật giá sản phẩm - Admin</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default" style="margin-top: 50px;">
                    <div class="panel-heading">
                        <h3><i class="fa fa-dollar"></i> Cập nhật giá sản phẩm</h3>
                    </div>
                    <div class="panel-body">
                        
                        <?php if ($message): ?>
                            <div class="alert alert-success">
                                <i class="fa fa-check"></i> <?php echo $message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fa fa-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info">
                            <h4><i class="fa fa-info-circle"></i> Thông tin hiện tại:</h4>
                            <ul>
                                <li><strong>Tổng số sản phẩm:</strong> <?php echo $totalProducts; ?></li>
                                <li><strong>Sản phẩm có giá đặt in:</strong> <?php echo $productsWithPrice; ?></li>
                                <li><strong>Sản phẩm không có giá đặt in:</strong> <?php echo $productsWithoutPrice; ?></li>
                            </ul>
                        </div>
                        
                        <div class="alert alert-warning">
                            <h4><i class="fa fa-exclamation-triangle"></i> Lưu ý quan trọng:</h4>
                            <p>Script này sẽ cập nhật tất cả sản phẩm trong database để đặt giá đặt in về 0. Điều này phù hợp với việc bạn đã hardcode giá 70-120k/m2 trên frontend.</p>
                            <p><strong>Hành động này không thể hoàn tác!</strong></p>
                        </div>
                        
                        <?php if ($productsWithPrice > 0): ?>
                            <form method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn cập nhật tất cả sản phẩm? Hành động này không thể hoàn tác!');">
                                <button type="submit" class="btn btn-warning btn-lg">
                                    <i class="fa fa-refresh"></i> Cập nhật tất cả sản phẩm
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fa fa-check-circle"></i> Tất cả sản phẩm đã được cập nhật! Không cần thực hiện thêm hành động nào.
                            </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <div class="text-center">
                            <a href="dashboard.php" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Quay lại Dashboard
                            </a>
                            <a href="products.php" class="btn btn-primary">
                                <i class="fa fa-list"></i> Quản lý sản phẩm
                            </a>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
</body>
</html> 