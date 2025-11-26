<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_material'])) {
        $name = sanitizeInput($_POST['name']);
        $slug = createSlug($name);
        $price_per_sqm = (float)$_POST['price_per_sqm'];
        $show_in_dropdown = isset($_POST['show_in_dropdown']) ? 1 : 0;
        $show_on_homepage = isset($_POST['show_on_homepage']) ? 1 : 0;
        
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/materials/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = $slug . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = 'assets/images/materials/' . $file_name;
            }
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO materials (name, slug, image, price_per_sqm, show_in_dropdown, show_on_homepage) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if ($stmt->execute([$name, $slug, $image, $price_per_sqm, $show_in_dropdown, $show_on_homepage])) {
            $message = "Thêm chất liệu thành công!";
        } else {
            $error = "Lỗi khi thêm chất liệu.";
        }
    } elseif (isset($_POST['update_material'])) {
        $material_id = (int)$_POST['material_id'];
        $name = sanitizeInput($_POST['name']);
        $slug = createSlug($name);
        $price_per_sqm = (float)$_POST['price_per_sqm'];
        $show_in_dropdown = isset($_POST['show_in_dropdown']) ? 1 : 0;
        $show_on_homepage = isset($_POST['show_on_homepage']) ? 1 : 0;
        
        // Handle image upload
        $image = $_POST['current_image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/materials/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = $slug . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = 'assets/images/materials/' . $file_name;
            }
        }
        
        $stmt = $pdo->prepare("
            UPDATE materials SET name = ?, slug = ?, image = ?, price_per_sqm = ?, 
            show_in_dropdown = ?, show_on_homepage = ? WHERE id = ?
        ");
        if ($stmt->execute([$name, $slug, $image, $price_per_sqm, $show_in_dropdown, $show_on_homepage, $material_id])) {
            $message = "Cập nhật chất liệu thành công!";
        } else {
            $error = "Lỗi khi cập nhật chất liệu.";
        }
    } elseif (isset($_POST['delete_material'])) {
        $material_id = (int)$_POST['material_id'];
        
        $stmt = $pdo->prepare("DELETE FROM materials WHERE id = ?");
        if ($stmt->execute([$material_id])) {
            $message = "Xóa chất liệu thành công!";
        } else {
            $error = "Lỗi khi xóa chất liệu.";
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $material_ids = $_POST['selected_materials'] ?? [];
        
        if (!empty($material_ids)) {
            try {
                $pdo->beginTransaction();
                
                foreach ($material_ids as $material_id) {
                    $material_id = (int)$material_id;
                    
                    // Delete material
                    $stmt = $pdo->prepare("DELETE FROM materials WHERE id = ?");
                    $stmt->execute([$material_id]);
                }
                
                $pdo->commit();
                $message = "Xóa " . count($material_ids) . " chất liệu thành công!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Lỗi: " . $e->getMessage();
            }
        } else {
            $error = "Vui lòng chọn ít nhất một chất liệu để xóa!";
        }
    }
}

// Get search query
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Get materials with search
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE name LIKE ? ORDER BY id DESC");
    $stmt->execute(['%' . $search . '%']);
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM materials ORDER BY id DESC");
    $stmt->execute();
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get material for edit
$edit_material = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $material_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE id = ?");
    $stmt->execute([$material_id]);
    $edit_material = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Helper function createSlug is already defined in config.php
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý chất liệu - Admin</title>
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
        .material-image {
            max-width: 100px;
            max-height: 100px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .back-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }
        .back-btn:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
        }
        .badge-dropdown {
            background: #17a2b8;
            color: white;
        }
        .badge-homepage {
            background: #28a745;
            color: white;
        }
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
        .price-column {
            text-align: right;
        }
        .status-column {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fa fa-cubes"></i> Quản lý chất liệu</h1>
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

        <?php if ($edit_material): ?>
            <!-- Edit Material Form -->
            <a href="materials.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
            
            <div class="content-card">
                <h3><i class="fa fa-edit"></i> Chỉnh sửa chất liệu</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="material_id" value="<?php echo $edit_material['id']; ?>">
                    <input type="hidden" name="current_image" value="<?php echo $edit_material['image']; ?>">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="name">Tên chất liệu *</label>
                                <input type="text" name="name" id="name" class="form-control" 
                                       value="<?php echo htmlspecialchars($edit_material['name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="price_per_sqm">Giá mỗi mét vuông (VNĐ)</label>
                                <input type="number" name="price_per_sqm" id="price_per_sqm" class="form-control" 
                                       value="<?php echo $edit_material['price_per_sqm']; ?>" step="0.01" min="0">
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="image">Hình ảnh</label>
                                <?php if ($edit_material['image']): ?>
                                    <img src="../<?php echo $edit_material['image']; ?>" class="material-image" style="display: block; margin-bottom: 10px;">
                                <?php endif; ?>
                                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="show_in_dropdown" value="1" <?php echo $edit_material['show_in_dropdown'] ? 'checked' : ''; ?>>
                                    <strong>Hiển thị trong dropdown</strong>
                                </label>
                                <small class="text-muted">Chất liệu sẽ xuất hiện trong danh sách thả xuống khi chọn chất liệu.</small>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="show_on_homepage" value="1" <?php echo $edit_material['show_on_homepage'] ? 'checked' : ''; ?>>
                                    <strong>Hiển thị trên trang chủ</strong>
                                </label>
                                <small class="text-muted">Chất liệu sẽ được hiển thị trên trang chủ.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_material" class="btn btn-primary">
                            <i class="fa fa-save"></i> Cập nhật chất liệu
                        </button>
                        <a href="materials.php" class="btn btn-default">Hủy</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Materials List -->
            <div class="content-card">
                <div class="row">
                    <div class="col-md-8">
                        <h3><i class="fa fa-list"></i> Danh sách chất liệu</h3>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> Thêm chất liệu</a>
                </div>

                <!-- Search Box -->
                <div class="search-box">
                    <form method="GET" class="form-inline">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Tìm kiếm theo tên chất liệu..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Tìm kiếm
                                </button>
                                <?php if (!empty($search)): ?>
                                    <a href="materials.php" class="btn btn-default">
                                        <i class="fa fa-times"></i> Xóa tìm kiếm
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Bulk Actions -->
                <div class="bulk-actions" id="bulk-actions">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Đã chọn <span id="selected-count">0</span> chất liệu</strong>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                    onclick="return confirm('Bạn có chắc muốn xóa các chất liệu đã chọn?');">
                                <i class="fa fa-trash"></i> Xóa đã chọn
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                    <!-- Add Material Form -->
                    <div class="content-card">
                        <h3><i class="fa fa-plus"></i> Thêm chất liệu mới</h3>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="name">Tên chất liệu *</label>
                                        <input type="text" name="name" id="name" class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="price_per_sqm">Giá mỗi mét vuông (VNĐ)</label>
                                        <input type="number" name="price_per_sqm" id="price_per_sqm" class="form-control" 
                                               value="0" step="0.01" min="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="image">Hình ảnh</label>
                                        <input type="file" name="image" id="image" class="form-control" accept="image/*">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>
                                            <input type="checkbox" name="show_in_dropdown" value="1">
                                            <strong>Hiển thị trong dropdown</strong>
                                        </label>
                                        <small class="text-muted">Chất liệu sẽ xuất hiện trong danh sách thả xuống khi chọn chất liệu.</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>
                                            <input type="checkbox" name="show_on_homepage" value="1">
                                            <strong>Hiển thị trên trang chủ</strong>
                                        </label>
                                        <small class="text-muted">Chất liệu sẽ được hiển thị trên trang chủ.</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="add_material" class="btn btn-success">
                                    <i class="fa fa-plus"></i> Thêm chất liệu
                                </button>
                                <a href="materials.php" class="btn btn-default">Hủy</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Materials Table -->
                    <?php if (empty($materials)): ?>
                        <p class="text-muted">Không có chất liệu nào.</p>
                    <?php else: ?>
                        <form method="POST" id="bulk-delete-form">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th class="checkbox-column">
                                                <input type="checkbox" id="select-all" class="select-all-checkbox">
                                            </th>
                                            <th>ID</th>
                                            <th>Hình ảnh</th>
                                            <th>Tên chất liệu</th>
                                            <th class="price-column">Giá/m² (VNĐ)</th>
                                            <th class="status-column">Dropdown</th>
                                            <th class="status-column">Trang chủ</th>
                                            <th>Ngày tạo</th>
                                            <th>Ngày cập nhật</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($materials as $material): ?>
                                            <tr>
                                                <td class="checkbox-column">
                                                    <input type="checkbox" name="selected_materials[]" 
                                                           value="<?php echo $material['id']; ?>" 
                                                           class="material-checkbox">
                                                </td>
                                                <td><?php echo $material['id']; ?></td>
                                                <td>
                                                    <?php if ($material['image']): ?>
                                                        <img src="../<?php echo $material['image']; ?>" class="material-image">
                                                    <?php else: ?>
                                                        <span class="text-muted">Không có ảnh</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($material['name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($material['slug']); ?></small>
                                                </td>
                                                <td class="price-column">
                                                    <?php if ($material['price_per_sqm'] > 0): ?>
                                                        <?php echo number_format($material['price_per_sqm'], 0, ',', '.'); ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">0</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="status-column">
                                                    <?php if ($material['show_in_dropdown']): ?>
                                                        <span class="badge badge-dropdown">
                                                            <i class="fa fa-check"></i> Có
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="status-column">
                                                    <?php if ($material['show_on_homepage']): ?>
                                                        <span class="badge badge-homepage">
                                                            <i class="fa fa-check"></i> Có
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <small><?php echo date('d/m/Y H:i', strtotime($material['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <small><?php echo date('d/m/Y H:i', strtotime($material['updated_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $material['id']; ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="fa fa-edit"></i> Sửa
                                                    </a>
                                                    
                                                    <form method="POST" style="display: inline;" 
                                                          onsubmit="return confirm('Bạn có chắc muốn xóa chất liệu này?');">
                                                        <input type="hidden" name="material_id" value="<?php echo $material['id']; ?>">
                                                        <button type="submit" name="delete_material" class="btn btn-sm btn-danger">
                                                            <i class="fa fa-trash"></i> Xóa
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Select all functionality
            $('#select-all').change(function() {
                $('.material-checkbox').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.material-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.material-checkbox').length;
                var checkedCheckboxes = $('.material-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.material-checkbox:checked').length;
                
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
