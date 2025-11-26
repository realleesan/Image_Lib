<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products");
$stmt->execute();
$totalProducts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders");
$stmt->execute();
$totalOrders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE status = 'pending'");
$stmt->execute();
$pendingOrders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stmt->execute();
$totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get revenue statistics using helper functions
$totalRevenue = getTotalRevenue();
$monthlyRevenue = getMonthlyRevenue();
$weeklyRevenue = getWeeklyRevenue();
$confirmedRevenue = getConfirmedRevenue();
$revenueByStatus = getRevenueByStatus();
$revenueByMonth = getRevenueByMonth(date('Y'));

// Get recent orders
$stmt = $pdo->prepare("
    SELECT o.*, p.title as product_title, u.name as user_name 
    FROM orders o 
    JOIN products p ON o.product_id = p.id 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 10
");
$stmt->execute();
$recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Thư Viện Tranh</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="admin.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fa fa-dashboard"></i> Admin Dashboard</h1>
                    <p>Chào mừng, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                </div>
                <div class="col-md-4 text-right">
                    <a href="../index.php" class="btn btn-default"><i class="fa fa-home"></i> Về trang chủ</a>
                    <a href="../logout.php" class="logout-btn"><i class="fa fa-sign-out"></i> Đăng xuất</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Statistics -->
            <div class="col-md-3">
                <div class="stats-card products">
                    <i class="fa fa-cube icon"></i>
                    <h3>Sản phẩm</h3>
                    <div class="number"><?php echo $totalProducts; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card orders">
                    <i class="fa fa-shopping-cart icon"></i>
                    <h3>Đơn hàng</h3>
                    <div class="number"><?php echo $totalOrders; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card users">
                    <i class="fa fa-clock-o icon"></i>
                    <h3>Chờ xác nhận</h3>
                    <div class="number"><?php echo $pendingOrders; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card users">
                    <i class="fa fa-users icon"></i>
                    <h3>Người dùng</h3>
                    <div class="number"><?php echo $totalUsers; ?></div>
                </div>
            </div>
        </div>

        <!-- Revenue Statistics -->
        <div class="row">
            <div class="col-md-3">
                <div class="stats-card revenue">
                    <i class="fa fa-money icon"></i>
                    <h3>Tổng doanh thu</h3>
                    <div class="number"><?php echo formatPrice($totalRevenue); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card revenue">
                    <i class="fa fa-calendar icon"></i>
                    <h3>Doanh thu tháng</h3>
                    <div class="number"><?php echo formatPrice($monthlyRevenue); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card revenue">
                    <i class="fa fa-calendar-o icon"></i>
                    <h3>Doanh thu tuần</h3>
                    <div class="number"><?php echo formatPrice($weeklyRevenue); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card revenue">
                    <i class="fa fa-check-circle icon"></i>
                    <h3>Đã xác nhận</h3>
                    <div class="number"><?php echo formatPrice($confirmedRevenue); ?></div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Navigation -->
            <div class="col-md-4">
                <div class="admin-nav">
                    <h3><i class="fa fa-cogs"></i> Quản lý hệ thống</h3>
                    <a href="products.php" class="nav-link">
                        <i class="fa fa-cube"></i> Quản lý sản phẩm
                    </a>
                    <a href="categories.php" class="nav-link">
                        <i class="fa fa-tags"></i> Quản lý danh mục
                    </a>
                    <a href="tags.php" class="nav-link">
                        <i class="fa fa-tag"></i> Quản lý tags
                    </a>
                    <a href="orders.php" class="nav-link">
                        <i class="fa fa-shopping-cart"></i> Quản lý đơn hàng
                    </a>
                    <a href="users.php" class="nav-link">
                        <i class="fa fa-users"></i> Quản lý người dùng
                    </a>
                    <a href="materials.php" class="nav-link">
                        <i class="fa fa-paint-brush"></i> Quản lý chất liệu
                    </a>
                    <a href="videos.php" class="nav-link">
                        <i class="fa fa-video-camera"></i> Quản lý video
                    </a>
                    <a href="gallery.php" class="nav-link">
                        <i class="fa fa-image"></i> Quản lý gallery
                    </a>
                    <a href="contacts.php" class="nav-link">
                        <i class="fa fa-envelope"></i> Quản lý liên hệ
                    </a>
                    <a href="revenue_report.php" class="nav-link">
                        <i class="fa fa-money"></i> Báo cáo doanh thu
                    </a>
                    <a href="settings.php" class="nav-link">
                        <i class="fa fa-cogs"></i> Quản lý cấu hình
                    </a>
                </div>

                <!-- Revenue by Status -->
                <div class="revenue-chart">
                    <h3><i class="fa fa-chart-pie"></i> Doanh thu theo trạng thái</h3>
                    <?php if (empty($revenueByStatus)): ?>
                        <p class="text-muted">Chưa có dữ liệu doanh thu.</p>
                    <?php else: ?>
                        <?php foreach ($revenueByStatus as $revenue): ?>
                            <div class="revenue-item">
                                <div class="revenue-label">
                                    <?php 
                                    $statusLabels = [
                                        'paid' => 'Đã thanh toán',
                                        'confirmed' => 'Đã xác nhận',
                                        'shipping' => 'Đang vận chuyển'
                                    ];
                                    echo $statusLabels[$revenue['status']] ?? $revenue['status'];
                                    ?>
                                    <br>
                                    <small class="text-muted"><?php echo $revenue['order_count']; ?> đơn hàng</small>
                                </div>
                                <div class="revenue-value">
                                    <?php echo formatPrice($revenue['total_revenue']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Charts and Recent Orders -->
            <div class="col-md-8">
                <!-- Revenue Chart -->
                <div class="chart-container">
                    <h3><i class="fa fa-chart-area"></i> Biểu đồ doanh thu theo tháng (<?php echo date('Y'); ?>)</h3>
                    <canvas id="revenueChart" width="400" height="200"></canvas>
                </div>

                <!-- Recent Orders -->
                <div class="recent-orders">
                    <h3><i class="fa fa-clock-o"></i> Đơn hàng gần đây</h3>
                    <?php if (empty($recentOrders)): ?>
                        <p class="text-muted">Chưa có đơn hàng nào.</p>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $order): ?>
                            <div class="order-item">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>#<?php echo $order['id']; ?></strong> - 
                                        <?php echo htmlspecialchars($order['product_title']); ?>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($order['customer_name']); ?> - 
                                            <?php echo htmlspecialchars($order['customer_phone']); ?>
                                        </small>
                                    </div>
                                    <div class="col-md-2">
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php 
                                            $statusLabels = [
                                                'pending' => 'Chờ xác nhận',
                                                'confirmed' => 'Đã xác nhận',
                                                'paid' => 'Đã thanh toán',
                                                'shipping' => 'Đang vận chuyển',
                                                'cancelled' => 'Đã hủy'
                                            ];
                                            echo $statusLabels[$order['status']] ?? $order['status'];
                                            ?>
                                        </span>
                                    </div>
                                    <div class="col-md-2 text-right">
                                        <strong><?php echo $order['type'] === 'print' ? '70.000 - 120.000 VND/m²' : formatPrice($order['total_price']); ?></strong>
                                    </div>
                                    <div class="col-md-2 text-right">
                                        <a href="orders.php?action=edit&id=<?php echo $order['id']; ?>" 
                                           class="btn btn-sm btn-primary">
                                            <i class="fa fa-edit"></i> Xem chi tiết
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="text-center" style="margin-top: 20px;">
                            <a href="orders.php" class="btn btn-primary">Xem tất cả đơn hàng</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script>
        // Revenue Chart
        const ctx = document.getElementById('revenueChart').getContext('2d');
        const revenueData = <?php echo json_encode($revenueByMonth); ?>;
        
        const months = ['T1', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'T8', 'T9', 'T10', 'T11', 'T12'];
        const revenueValues = new Array(12).fill(0);
        
        revenueData.forEach(item => {
            revenueValues[item.month - 1] = item.total_revenue;
        });

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Doanh thu (VND)',
                    data: revenueValues,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return new Intl.NumberFormat('vi-VN').format(value) + ' VND';
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html> 