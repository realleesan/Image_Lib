<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = sanitizeInput($_POST['name']);
                $url = sanitizeInput($_POST['url']);
                $position = sanitizeInput($_POST['position']);
                $sort_order = (int)$_POST['sort_order'];
                
                $stmt = $pdo->prepare("INSERT INTO menu_items (name, url, position, sort_order) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $url, $position, $sort_order])) {
                    $success_message = "Thêm menu item thành công!";
                } else {
                    $error_message = "Có lỗi xảy ra khi thêm menu item!";
                }
                break;
                
            case 'edit':
                $id = (int)$_POST['id'];
                $name = sanitizeInput($_POST['name']);
                $url = sanitizeInput($_POST['url']);
                $position = sanitizeInput($_POST['position']);
                $sort_order = (int)$_POST['sort_order'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("UPDATE menu_items SET name = ?, url = ?, position = ?, sort_order = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$name, $url, $position, $sort_order, $is_active, $id])) {
                    $success_message = "Cập nhật menu item thành công!";
                } else {
                    $error_message = "Có lỗi xảy ra khi cập nhật menu item!";
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $success_message = "Xóa menu item thành công!";
                } else {
                    $error_message = "Có lỗi xảy ra khi xóa menu item!";
                }
                break;
        }
    }
}

// Get available pages for menu items
function getAvailablePages() {
    $pages = [
        '/san-pham-hot' => 'Mẫu hot nhất',
        '/danh-muc' => 'Các chủ đề',
        '/tat-ca-san-pham' => 'Tất cả các mẫu',
        '/thu-vien-anh' => 'Hình ảnh thực tế',
        '/vat-lieu' => 'Vật liệu',
        '/video' => 'Video',
        '/lien-he' => 'Liên hệ',
        '/tai-khoan' => 'Tài khoản',
        '/dang-nhap' => 'Đăng nhập',
        '/dang-ky' => 'Đăng ký',
        'https://zalo.me/0946525984' => 'Đặt in (Zalo)',
        '/bo-suu-tap' => 'Bộ sưu tập'
    ];
    
    return $pages;
}

// Get menu items
$stmt = $pdo->prepare("SELECT * FROM menu_items ORDER BY position, sort_order ASC");
$stmt->execute();
$menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$header_items = array_filter($menu_items, function($item) {
    return $item['position'] === 'header' && $item['is_active'];
});

$footer_items = array_filter($menu_items, function($item) {
    return $item['position'] === 'footer' && $item['is_active'];
});

$available_pages = getAvailablePages();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý cấu hình - Admin</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="admin.css" rel="stylesheet">
    <style>
        .menu-preview {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin: 10px 0;
        }
        .menu-item {
            display: inline-block;
            margin: 5px;
            padding: 5px 10px;
            background: #007bff;
            color: white;
            border-radius: 3px;
            text-decoration: none;
        }
        .menu-item:hover {
            background: #0056b3;
            color: white;
            text-decoration: none;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .btn-group-sm > .btn, .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fa fa-cogs"></i> Quản lý cấu hình</h1>
                    <p>Quản lý menu header và footer</p>
                </div>
                <div class="col-md-4 text-right">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-arrow-left"></i> Quay lại Dashboard</a>
                    <a href="../index.php" class="btn btn-default"><i class="fa fa-home"></i> Về trang chủ</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <i class="fa fa-check"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fa fa-exclamation-triangle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Add new menu item -->
            <div class="col-md-4">
                <div class="panel panel-primary">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-plus"></i> Thêm menu item mới</h3>
                    </div>
                    <div class="panel-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add">
                            
                            <div class="form-group">
                                <label>Tên menu:</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label>URL:</label>
                                <select name="url" class="form-control" required>
                                    <option value="">Chọn trang...</option>
                                    <?php foreach ($available_pages as $page => $title): ?>
                                        <option value="<?php echo $page; ?>"><?php echo $title; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Vị trí:</label>
                                <select name="position" class="form-control" required>
                                    <option value="header">Header</option>
                                    <option value="footer">Footer</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Thứ tự:</label>
                                <input type="number" name="sort_order" class="form-control" value="0" min="0">
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Thêm
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Menu items list -->
            <div class="col-md-8">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title"><i class="fa fa-list"></i> Danh sách menu items</h3>
                    </div>
                    <div class="panel-body">
                        <ul class="nav nav-tabs">
                            <li class="active"><a href="#header" data-toggle="tab">Header Menu</a></li>
                            <li><a href="#footer" data-toggle="tab">Footer Menu</a></li>
                        </ul>
                        
                        <div class="tab-content">
                            <div class="tab-pane active" id="header">
                                <div class="menu-preview">
                                    <strong>Preview Header Menu:</strong><br>
                                    <?php foreach ($header_items as $item): ?>
                                        <a href="<?php echo $item['url']; ?>" class="menu-item"><?php echo $item['name']; ?></a>
                                    <?php endforeach; ?>
                                </div>
                                
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Tên</th>
                                            <th>URL</th>
                                            <th>Thứ tự</th>
                                            <th>Trạng thái</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($menu_items as $item): ?>
                                            <?php if ($item['position'] === 'header'): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($item['url']); ?></td>
                                                    <td><?php echo $item['sort_order']; ?></td>
                                                    <td>
                                                        <span class="label label-<?php echo $item['is_active'] ? 'success' : 'danger'; ?>">
                                                            <?php echo $item['is_active'] ? 'Hoạt động' : 'Ẩn'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-primary" onclick="editItem(<?php echo $item['id']; ?>)">
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="deleteItem(<?php echo $item['id']; ?>)">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="tab-pane" id="footer">
                                <div class="menu-preview">
                                    <strong>Preview Footer Menu:</strong><br>
                                    <?php foreach ($footer_items as $item): ?>
                                        <a href="<?php echo $item['url']; ?>" class="menu-item"><?php echo $item['name']; ?></a>
                                    <?php endforeach; ?>
                                </div>
                                
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Tên</th>
                                            <th>URL</th>
                                            <th>Thứ tự</th>
                                            <th>Trạng thái</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($menu_items as $item): ?>
                                            <?php if ($item['position'] === 'footer'): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($item['url']); ?></td>
                                                    <td><?php echo $item['sort_order']; ?></td>
                                                    <td>
                                                        <span class="label label-<?php echo $item['is_active'] ? 'success' : 'danger'; ?>">
                                                            <?php echo $item['is_active'] ? 'Hoạt động' : 'Ẩn'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-primary" onclick="editItem(<?php echo $item['id']; ?>)">
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="deleteItem(<?php echo $item['id']; ?>)">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Sửa menu item</h4>
                </div>
                <form method="POST" id="editForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="form-group">
                            <label>Tên menu:</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label>URL:</label>
                            <select name="url" id="edit_url" class="form-control" required>
                                <?php foreach ($available_pages as $page => $title): ?>
                                    <option value="<?php echo $page; ?>"><?php echo $title; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Vị trí:</label>
                            <select name="position" id="edit_position" class="form-control" required>
                                <option value="header">Header</option>
                                <option value="footer">Footer</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Thứ tự:</label>
                            <input type="number" name="sort_order" id="edit_sort_order" class="form-control" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="is_active" id="edit_is_active"> Hoạt động
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary">Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Xác nhận xóa</h4>
                </div>
                <div class="modal-body">
                    <p>Bạn có chắc chắn muốn xóa menu item này?</p>
                </div>
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-danger">Xóa</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    
    <script>
        function editItem(id) {
            // Get item data via AJAX
            $.get('get_menu_item.php', {id: id}, function(data) {
                $('#edit_id').val(data.id);
                $('#edit_name').val(data.name);
                $('#edit_url').val(data.url);
                $('#edit_position').val(data.position);
                $('#edit_sort_order').val(data.sort_order);
                $('#edit_is_active').prop('checked', data.is_active == 1);
                $('#editModal').modal('show');
            });
        }
        
        function deleteItem(id) {
            $('#delete_id').val(id);
            $('#deleteModal').modal('show');
        }
    </script>
</body>
</html> 