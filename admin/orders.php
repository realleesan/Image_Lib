<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

$message = '';
$error = '';

// Handle order deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $order_id = (int)$_POST['order_id'];
    
    // Get order details for confirmation
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        // Delete the order
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        if ($stmt->execute([$order_id])) {
            $message = "Đã xóa đơn hàng #$order_id thành công!";
        } else {
            $error = "Không thể xóa đơn hàng!";
        }
    } else {
        $error = "Không tìm thấy đơn hàng!";
    }
}

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    $order_ids = $_POST['selected_orders'] ?? [];
    
    if (!empty($order_ids)) {
        try {
            $pdo->beginTransaction();
            
            foreach ($order_ids as $order_id) {
                $order_id = (int)$order_id;
                
                // Delete order
                $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
                $stmt->execute([$order_id]);
            }
            
            $pdo->commit();
            $message = "Xóa " . count($order_ids) . " đơn hàng thành công!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Lỗi: " . $e->getMessage();
        }
    } else {
        $error = "Vui lòng chọn ít nhất một đơn hàng để xóa!";
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    if (updateOrderStatus($order_id, $new_status)) {
        // Send email notification
        if (sendOrderStatusEmail($order_id, $new_status)) {
            $message = "Cập nhật trạng thái thành công và đã gửi email thông báo!";
        } else {
            $message = "Cập nhật trạng thái thành công nhưng không thể gửi email!";
        }
    } else {
        $error = "Không thể cập nhật trạng thái đơn hàng!";
    }
}

// Handle final price update for print orders
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_final_price'])) {
    $order_id = (int)$_POST['order_id'];
    $final_price = (float)$_POST['final_price'];
    
    if ($final_price > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET total_price = ?, final_price_updated_at = NOW() WHERE id = ? AND type = 'print'");
            if ($stmt->execute([$final_price, $order_id])) {
                $message = "Cập nhật giá cuối thành công cho đơn hàng #$order_id!";
            } else {
                $error = "Không thể cập nhật giá cuối!";
            }
        } catch (Exception $e) {
            $error = "Lỗi: " . $e->getMessage();
        }
    } else {
        $error = "Giá cuối phải lớn hơn 0!";
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "o.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $where_conditions[] = "(o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.customer_email LIKE ? OR p.title LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get orders with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

$query = "
    SELECT o.*, p.title as product_title, p.image as product_image, u.name as user_name 
    FROM orders o 
    JOIN products p ON o.product_id = p.id 
    LEFT JOIN users u ON o.user_id = u.id 
    $where_clause
    ORDER BY o.created_at DESC 
    LIMIT $per_page OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_query = "
    SELECT COUNT(*) as total 
    FROM orders o 
    JOIN products p ON o.product_id = p.id 
    LEFT JOIN users u ON o.user_id = u.id 
    $where_clause
";

$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_orders / $per_page);

// Get status options
$status_options = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'paid' => 'Đã thanh toán',
    'shipping' => 'Đang vận chuyển',
    'cancelled' => 'Đã hủy'
];

// Helper function createSlug is already defined in config.php
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn hàng - Admin</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: 'Roboto', sans-serif;
        }
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
        }
        .admin-header h1 {
            margin: 0;
            font-size: 28px;
        }
        .content-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .order-image {
            max-width: 80px;
            max-height: 80px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending { background: #ffc107; color: #212529; }
        .status-confirmed { background: #17a2b8; color: white; }
        .status-paid { background: #28a745; color: white; }
        .status-shipping { background: #6f42c1; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        .action-buttons {
            margin-bottom: 20px;
        }
        .action-buttons .btn {
            margin-right: 10px;
            margin-bottom: 10px;
        }
        .search-box {
            margin-bottom: 20px;
        }
        .search-box .input-group {
            max-width: 400px;
        }
        .bulk-actions {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }
        .bulk-actions.show {
            display: block;
        }
        .checkbox-column {
            width: 50px;
            text-align: center;
        }
        .select-all-checkbox {
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fa fa-shopping-cart"></i> Quản lý đơn hàng</h1>
                </div>
                <div class="col-md-4 text-right">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="../logout.php" class="btn btn-danger"><i class="fa fa-sign-out"></i> Đăng xuất</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Orders List -->
        <div class="content-card">
            <div class="row">
                <div class="col-md-8">
                    <h3><i class="fa fa-list"></i> Danh sách đơn hàng</h3>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
            </div>

            <!-- Search and Filter Box -->
            <div class="search-box">
                <form method="GET" class="form-inline">
                    <div class="input-group" style="margin-right: 10px;">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Tìm kiếm theo tên, SĐT, email khách hàng..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <div class="input-group-btn">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> Tìm kiếm
                            </button>
                        </div>
                    </div>
                    
                    <select name="status" class="form-control" style="margin-right: 10px;">
                        <option value="">Tất cả trạng thái</option>
                        <?php foreach ($status_options as $value => $label): ?>
                            <option value="<?php echo $value; ?>" <?php echo $status_filter === $value ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" class="btn btn-info">
                        <i class="fa fa-filter"></i> Lọc
                    </button>
                    
                    <?php if (!empty($search) || !empty($status_filter)): ?>
                        <a href="orders.php" class="btn btn-default">
                            <i class="fa fa-times"></i> Xóa bộ lọc
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Bulk Actions -->
            <div class="bulk-actions" id="bulk-actions">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Đã chọn <span id="selected-count">0</span> đơn hàng</strong>
                    </div>
                    <div class="col-md-6 text-right">
                        <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                onclick="return confirm('Bạn có chắc muốn xóa các đơn hàng đã chọn?');">
                            <i class="fa fa-trash"></i> Xóa đã chọn
                        </button>
                    </div>
                </div>
            </div>

            <!-- Orders Table -->
            <?php if (empty($orders)): ?>
                <p class="text-muted">Không có đơn hàng nào.</p>
            <?php else: ?>
                <form method="POST" id="bulk-delete-form">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th class="checkbox-column">
                                        <input type="checkbox" id="select-all" class="select-all-checkbox">
                                    </th>
                                    <th>Mã đơn hàng</th>
                                    <th>Sản phẩm</th>
                                    <th>Loại mua</th>
                                    <th>Khách hàng</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày đặt</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td class="checkbox-column">
                                            <input type="checkbox" name="selected_orders[]" 
                                                   value="<?php echo $order['id']; ?>" 
                                                   class="order-checkbox">
                                        </td>
                                        <td>
                                            <strong>#<?php echo $order['id']; ?></strong>
                                        </td>
                                        <td>
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <?php if ($order['product_image']): ?>
                                                        <img src="../<?php echo $order['product_image']; ?>" class="order-image">
                                                    <?php else: ?>
                                                        <span class="text-muted">Không có ảnh</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-9">
                                                    <strong><?php echo htmlspecialchars($order['product_title']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">Số lượng: <?php echo $order['quantity']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($order['type'] === 'print'): ?>
                                                <span class="badge badge-primary">Đặt in</span>
                                            <?php else: ?>
                                                <span class="badge badge-success">File gốc</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($order['user_id']): ?>
                                                <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($order['customer_phone']); ?><br>
                                                    <?php echo htmlspecialchars($order['customer_email']); ?>
                                                </small>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Khách không đăng nhập</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($order['type'] === 'print'): ?>
                                                <?php if ($order['total_price'] > 0): ?>
                                                    <strong><?php echo formatPrice($order['total_price']); ?>/m²</strong>
                                                    <br><small class="text-success">✓ Giá đã được chọn</small>
                                                <?php else: ?>
                                                    <strong>70.000 - 120.000 VND/m²</strong>
                                                    <br><small class="text-warning">⚠ Chưa chọn chất liệu</small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <strong><?php echo formatPrice($order['total_price']); ?></strong>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                                <?php echo $status_options[$order['status']] ?? $order['status']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-primary dropdown-toggle" 
                                                        data-toggle="dropdown">
                                                    <i class="fa fa-cog"></i> Thao tác
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a href="#" data-toggle="modal" 
                                                           data-target="#statusModal<?php echo $order['id']; ?>">
                                                            <i class="fa fa-edit"></i> Cập nhật trạng thái
                                                        </a>
                                                    </li>
                                                    <?php if ($order['type'] === 'print'): ?>
                                                    <li>
                                                        <a href="#" data-toggle="modal" 
                                                           data-target="#finalPriceModal<?php echo $order['id']; ?>">
                                                            <i class="fa fa-money"></i> Nhập giá cuối
                                                        </a>
                                                    </li>
                                                    <?php endif; ?>
                                                    <li>
                                                        <form method="POST" style="display: inline;" 
                                                              onsubmit="return confirm('Bạn có chắc muốn xóa đơn hàng này?');">
                                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                            <button type="submit" name="delete_order" class="btn btn-link" 
                                                                    style="text-decoration: none; padding: 3px 20px; border: none; background: none; width: 100%; text-align: left;">
                                                                <i class="fa fa-trash"></i> Xóa
                                                            </button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Status Update Modal -->
                                    <div class="modal fade" id="statusModal<?php echo $order['id']; ?>" tabindex="-1" role="dialog">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    <h4 class="modal-title">Cập nhật trạng thái đơn hàng #<?php echo $order['id']; ?></h4>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                        <div class="form-group">
                                                            <label for="status">Trạng thái mới:</label>
                                                            <select name="status" class="form-control" required>
                                                                <?php foreach ($status_options as $value => $label): ?>
                                                                    <option value="<?php echo $value; ?>" 
                                                                            <?php echo $order['status'] === $value ? 'selected' : ''; ?>>
                                                                        <?php echo $label; ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-default" data-dismiss="modal">Hủy</button>
                                                        <button type="submit" name="update_status" class="btn btn-primary">
                                                            <i class="fa fa-save"></i> Cập nhật
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Final Price Modal for Print Orders -->
                                    <?php if ($order['type'] === 'print'): ?>
                                    <div class="modal fade" id="finalPriceModal<?php echo $order['id']; ?>" tabindex="-1" role="dialog">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    <h4 class="modal-title">Nhập giá cuối - Đơn hàng #<?php echo $order['id']; ?></h4>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                        <div class="form-group">
                                                            <label for="final_price">Giá cuối (VND):</label>
                                                            <input type="number" name="final_price" class="form-control" 
                                                                   value="<?php echo $order['total_price']; ?>" 
                                                                   min="0" step="1" required>
                                                            <small class="text-muted">Nhập giá cuối sau khi thỏa thuận với khách hàng qua Zalo</small>
                                                        </div>
                                                        <div class="alert alert-info">
                                                            <strong>Lưu ý:</strong> Giá này sẽ được tính vào tổng doanh thu của website.
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-default" data-dismiss="modal">Hủy</button>
                                                        <button type="submit" name="update_final_price" class="btn btn-success">
                                                            <i class="fa fa-save"></i> Cập nhật giá cuối
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav>
                        <ul class="pagination">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="<?php echo $i === $page ? 'active' : ''; ?>">
                                    <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Select all functionality
            $('#select-all').change(function() {
                $('.order-checkbox').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.order-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.order-checkbox').length;
                var checkedCheckboxes = $('.order-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.order-checkbox:checked').length;
                
                if (selectedCount > 0) {
                    $('#bulk-actions').addClass('show');
                    $('#selected-count').text(selectedCount);
                } else {
                    $('#bulk-actions').removeClass('show');
                }
            }
        });
    </script>
</body>
</html> 