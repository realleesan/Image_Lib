<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

// Get filter parameters
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');

// Get revenue data
$totalRevenue = getTotalRevenue();
$monthlyRevenue = getMonthlyRevenue();
$weeklyRevenue = getWeeklyRevenue();
$confirmedRevenue = getConfirmedRevenue();
$revenueByStatus = getRevenueByStatus();
$revenueByMonth = getRevenueByMonth($year);
$topSellingProducts = getTopSellingProducts(10);

// Calculate growth percentage
$previousMonthRevenue = 0;
$currentMonthRevenue = 0;
foreach ($revenueByMonth as $revenue) {
    if ($revenue['month'] == $month) {
        $currentMonthRevenue = $revenue['total_revenue'];
    } elseif ($revenue['month'] == ($month - 1)) {
        $previousMonthRevenue = $revenue['total_revenue'];
    }
}

$growthPercentage = $previousMonthRevenue > 0 ? 
    (($currentMonthRevenue - $previousMonthRevenue) / $previousMonthRevenue) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Báo cáo doanh thu - Admin</title>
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
                    <h1><i class="fa fa-chart-line"></i> Báo cáo doanh thu</h1>
                    <p>Thống kê chi tiết về doanh thu và hiệu suất kinh doanh</p>
                </div>
                <div class="col-md-4 text-right">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="../logout.php" class="btn btn-danger"><i class="fa fa-sign-out"></i> Đăng xuất</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <a href="dashboard.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại Dashboard</a>

        <!-- Filter Form -->
        <div class="filter-form">
            <form method="GET" class="form-inline">
                <div class="form-group">
                    <label for="year" style="margin-right: 10px;">Năm:</label>
                    <select name="year" id="year" class="form-control">
                        <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-left: 15px;">
                    <label for="month" style="margin-right: 10px;">Tháng:</label>
                    <select name="month" id="month" class="form-control">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $m == $month ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-left: 15px;">
                    <i class="fa fa-filter"></i> Lọc
                </button>
            </form>
        </div>

        <!-- Revenue Overview -->
        <div class="row">
            <div class="col-md-3">
                <div class="stats-card">
                    <h3>Tổng doanh thu</h3>
                    <div class="number"><?php echo formatPrice($totalRevenue); ?></div>
                    <div class="growth <?php echo $growthPercentage >= 0 ? 'positive' : 'negative'; ?>">
                        <i class="fa fa-<?php echo $growthPercentage >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                        <?php echo abs(round($growthPercentage, 1)); ?>% so với tháng trước
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3>Doanh thu tháng này</h3>
                    <div class="number"><?php echo formatPrice($monthlyRevenue); ?></div>
                    <div class="growth">Tháng <?php echo date('n/Y'); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3>Doanh thu tuần này</h3>
                    <div class="number"><?php echo formatPrice($weeklyRevenue); ?></div>
                    <div class="growth">7 ngày qua</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3>Đã xác nhận</h3>
                    <div class="number"><?php echo formatPrice($confirmedRevenue); ?></div>
                    <div class="growth">Chờ thanh toán</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Revenue Chart -->
            <div class="col-md-8">
                <div class="chart-container">
                    <h3><i class="fa fa-chart-area"></i> Biểu đồ doanh thu theo tháng (<?php echo $year; ?>)</h3>
                    <canvas id="revenueChart" width="400" height="200"></canvas>
                </div>
            </div>

            <!-- Revenue by Status -->
            <div class="col-md-4">
                <div class="chart-container">
                    <h3><i class="fa fa-chart-pie"></i> Doanh thu theo trạng thái</h3>
                    <?php if (empty($revenueByStatus)): ?>
                        <p class="text-muted">Chưa có dữ liệu doanh thu.</p>
                    <?php else: ?>
                        <?php foreach ($revenueByStatus as $revenue): ?>
                            <div class="product-item">
                                <div class="product-info">
                                    <div class="product-details">
                                        <h5>
                                            <?php 
                                            $statusLabels = [
                                                'paid' => 'Đã thanh toán',
                                                'confirmed' => 'Đã xác nhận',
                                                'shipping' => 'Đang vận chuyển'
                                            ];
                                            echo $statusLabels[$revenue['status']] ?? $revenue['status'];
                                            ?>
                                        </h5>
                                        <small><?php echo $revenue['order_count']; ?> đơn hàng</small>
                                    </div>
                                </div>
                                <div class="product-revenue">
                                    <div class="amount"><?php echo formatPrice($revenue['total_revenue']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Top Selling Products -->
        <div class="row">
            <div class="col-md-12">
                <div class="chart-container">
                    <h3><i class="fa fa-trophy"></i> Sản phẩm bán chạy nhất</h3>
                    <?php if (empty($topSellingProducts)): ?>
                        <p class="text-muted">Chưa có dữ liệu sản phẩm bán chạy.</p>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($topSellingProducts as $product): ?>
                                <div class="col-md-6">
                                    <div class="product-item">
                                        <div class="product-info">
                                            <?php if ($product['image']): ?>
                                                <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                                     class="product-image">
                                            <?php else: ?>
                                                <div class="product-image" style="background: #ddd; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fa fa-image" style="color: #999;"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div class="product-details">
                                                <h5><?php echo htmlspecialchars($product['title']); ?></h5>
                                                <small><?php echo $product['order_count']; ?> đơn hàng</small>
                                            </div>
                                        </div>
                                        <div class="product-revenue">
                                            <div class="amount"><?php echo formatPrice($product['total_revenue']); ?></div>
                                            <div class="orders"><?php echo $product['order_count']; ?> đơn</div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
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