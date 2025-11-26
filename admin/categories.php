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
    if (isset($_POST['add_category'])) {
        $name = sanitizeInput($_POST['name']);
        $slug = createSlug($name);
        $description = sanitizeInput($_POST['description']);
        $is_popular = isset($_POST['is_popular']) ? 1 : 0;
        
        // Auto-assign sort order: Hot categories get priority (lower numbers = higher priority)
        if ($is_popular) {
            // Get the highest sort_order among hot categories and add 1
            $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_order FROM categories WHERE is_popular = 1");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $sort_order = ($result['max_order'] ?? 0) + 1;
        } else {
            // Non-hot categories get higher sort_order (lower priority)
            $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_order FROM categories");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $sort_order = ($result['max_order'] ?? 0) + 1;
        }
        
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/categories/';
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = $slug . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = 'assets/images/categories/' . $file_name;
            }
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO categories (name, slug, description, image, is_popular, sort_order) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if ($stmt->execute([$name, $slug, $description, $image, $is_popular, $sort_order])) {
            $message = "Thêm danh mục thành công!";
        } else {
            $error = "Lỗi khi thêm danh mục.";
        }
    } elseif (isset($_POST['update_category'])) {
        $category_id = (int)$_POST['category_id'];
        $name = sanitizeInput($_POST['name']);
        $slug = createSlug($name);
        $description = sanitizeInput($_POST['description']);
        $is_popular = isset($_POST['is_popular']) ? 1 : 0;
        
        // Get current category info
        $stmt = $pdo->prepare("SELECT is_popular, sort_order FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        $current_category = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Auto-assign sort order based on hot status change
        if ($is_popular && !$current_category['is_popular']) {
            // Becoming hot - move to top of hot categories
            $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_order FROM categories WHERE is_popular = 1");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $sort_order = ($result['max_order'] ?? 0) + 1;
        } elseif (!$is_popular && $current_category['is_popular']) {
            // Becoming non-hot - move to bottom
            $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_order FROM categories");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $sort_order = ($result['max_order'] ?? 0) + 1;
        } else {
            // Status not changing, keep current sort_order
            $sort_order = $current_category['sort_order'];
        }
        
        // Handle image upload
        $image = $_POST['current_image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/categories/';
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = $slug . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = 'assets/images/categories/' . $file_name;
            }
        }
        
        $stmt = $pdo->prepare("
            UPDATE categories SET name = ?, slug = ?, description = ?, image = ?, 
            is_popular = ?, sort_order = ? WHERE id = ?
        ");
        if ($stmt->execute([$name, $slug, $description, $image, $is_popular, $sort_order, $category_id])) {
            $message = "Cập nhật danh mục thành công!";
        } else {
            $error = "Lỗi khi cập nhật danh mục.";
        }
    } elseif (isset($_POST['toggle_hot'])) {
        $category_id = (int)$_POST['category_id'];
        
        // Get current status
        $stmt = $pdo->prepare("SELECT is_popular, sort_order FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($category) {
            $new_status = $category['is_popular'] ? 0 : 1;
            
            // Auto-assign sort order based on hot status change
            if ($new_status && !$category['is_popular']) {
                // Becoming hot - move to top of hot categories
                $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_order FROM categories WHERE is_popular = 1");
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $new_sort_order = ($result['max_order'] ?? 0) + 1;
            } elseif (!$new_status && $category['is_popular']) {
                // Becoming non-hot - move to bottom
                $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_order FROM categories");
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $new_sort_order = ($result['max_order'] ?? 0) + 1;
            } else {
                // Status not changing, keep current sort_order
                $new_sort_order = $category['sort_order'];
            }
            
            $stmt = $pdo->prepare("UPDATE categories SET is_popular = ?, sort_order = ? WHERE id = ?");
            if ($stmt->execute([$new_status, $new_sort_order, $category_id])) {
                $status_text = $new_status ? 'đánh dấu Hot' : 'bỏ đánh dấu Hot';
                $message = "Đã {$status_text} cho danh mục thành công!";
            } else {
                $error = "Lỗi khi cập nhật trạng thái danh mục.";
            }
        } else {
            $error = "Không tìm thấy danh mục.";
        }
    } elseif (isset($_POST['delete_category'])) {
        $category_id = (int)$_POST['category_id'];
        
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt->execute([$category_id])) {
            $message = "Xóa danh mục thành công!";
        } else {
            $error = "Lỗi khi xóa danh mục.";
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $category_ids = $_POST['selected_categories'] ?? [];
        
        if (!empty($category_ids)) {
            try {
                $pdo->beginTransaction();
                
                foreach ($category_ids as $category_id) {
                    $category_id = (int)$category_id;
                    
                    // Delete category
                    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                    $stmt->execute([$category_id]);
                }
                
                $pdo->commit();
                $message = "Xóa " . count($category_ids) . " danh mục thành công!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Lỗi: " . $e->getMessage();
            }
        } else {
            $error = "Vui lòng chọn ít nhất một danh mục để xóa!";
        }
    }
}

// Get search query
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Get categories with search
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE name LIKE ? ORDER BY sort_order ASC, name ASC");
    $stmt->execute(['%' . $search . '%']);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY sort_order ASC, name ASC");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get category for edit
$edit_category = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $category_id = (int)$_GET['id'];
    $edit_category = getCategoryById($category_id);
}

// Helper function createSlug is already defined in config.php
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý danh mục - Admin</title>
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
        .category-image {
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
        .badge-popular {
            background: #ffc107;
            color: #212529;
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
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fa fa-folder"></i> Quản lý danh mục</h1>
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

        <!-- Info about Hot Categories -->
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            <strong>Hướng dẫn:</strong> Chỉ những danh mục được đánh dấu "Hot" mới xuất hiện ở phần "Các chủ đề đang thịnh hành" trên trang chủ người dùng. 
            Danh mục mới được đánh dấu Hot sẽ tự động nằm đầu tiên, đẩy các danh mục Hot khác xuống dưới.
        </div>

        <?php if ($edit_category): ?>
            <!-- Edit Category Form -->
            <a href="categories.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
            
            <div class="content-card">
                <h3><i class="fa fa-edit"></i> Chỉnh sửa danh mục</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="category_id" value="<?php echo $edit_category['id']; ?>">
                    <input type="hidden" name="current_image" value="<?php echo $edit_category['image']; ?>">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="name">Tên danh mục *</label>
                                <input type="text" name="name" id="name" class="form-control" 
                                       value="<?php echo htmlspecialchars($edit_category['name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Mô tả</label>
                                <textarea name="description" id="description" class="form-control" rows="4"><?php echo htmlspecialchars($edit_category['description']); ?></textarea>
                            </div>
                            
                                                         <!-- Sort order is auto-assigned based on hot status -->
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="image">Hình ảnh</label>
                                <?php if ($edit_category['image']): ?>
                                    <img src="../<?php echo $edit_category['image']; ?>" class="category-image" style="display: block; margin-bottom: 10px;">
                                <?php endif; ?>
                                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="is_popular" value="1" <?php echo $edit_category['is_popular'] ? 'checked' : ''; ?>>
                                    <strong>Danh mục Hot</strong> - Hiển thị ở phần "Các chủ đề đang thịnh hành" trên trang chủ
                                </label>
                                <small class="text-muted">Chỉ những danh mục được đánh dấu "Hot" mới xuất hiện ở phần "Các chủ đề đang thịnh hành" trên trang chủ người dùng.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_category" class="btn btn-primary">
                            <i class="fa fa-save"></i> Cập nhật danh mục
                        </button>
                        <a href="categories.php" class="btn btn-default">Hủy</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Categories List -->
            <div class="content-card">
                <div class="row">
                    <div class="col-md-8">
                        <h3><i class="fa fa-list"></i> Danh sách danh mục</h3>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> Thêm danh mục</a>
                </div>

                <!-- Hot Categories Stats -->
                <?php 
                $hot_count = 0;
                foreach ($categories as $cat) {
                    if ($cat['is_popular']) $hot_count++;
                }
                ?>
                <div class="alert alert-warning" style="margin-top: 15px;">
                    <i class="fa fa-fire"></i>
                    <strong>Thống kê:</strong> Hiện có <strong><?php echo $hot_count; ?></strong> danh mục được đánh dấu Hot 
                    (sẽ hiển thị ở trang chủ). 
                    <?php if ($hot_count == 0): ?>
                        <span class="text-danger">Chưa có danh mục nào được đánh dấu Hot!</span>
                    <?php endif; ?>
                </div>

                <!-- Search Box -->
                <div class="search-box">
                    <form method="GET" class="form-inline">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Tìm kiếm theo tên danh mục..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Tìm kiếm
                                </button>
                                <?php if (!empty($search)): ?>
                                    <a href="categories.php" class="btn btn-default">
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
                            <strong>Đã chọn <span id="selected-count">0</span> danh mục</strong>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                    onclick="return confirm('Bạn có chắc muốn xóa các danh mục đã chọn?');">
                                <i class="fa fa-trash"></i> Xóa đã chọn
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                    <!-- Add Category Form -->
                    <div class="content-card">
                        <h3><i class="fa fa-plus"></i> Thêm danh mục mới</h3>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="name">Tên danh mục *</label>
                                        <input type="text" name="name" id="name" class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="description">Mô tả</label>
                                        <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                                    </div>
                                    
                                                                         <!-- Sort order is auto-assigned based on hot status -->
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="image">Hình ảnh</label>
                                        <input type="file" name="image" id="image" class="form-control" accept="image/*">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>
                                            <input type="checkbox" name="is_popular" value="1">
                                            <strong>Danh mục Hot</strong> - Hiển thị ở phần "Các chủ đề đang thịnh hành" trên trang chủ
                                        </label>
                                        <small class="text-muted">Chỉ những danh mục được đánh dấu "Hot" mới xuất hiện ở phần "Các chủ đề đang thịnh hành" trên trang chủ người dùng.</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="add_category" class="btn btn-success">
                                    <i class="fa fa-plus"></i> Thêm danh mục
                                </button>
                                <a href="categories.php" class="btn btn-default">Hủy</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Categories Table -->
                    <?php if (empty($categories)): ?>
                        <p class="text-muted">Không có danh mục nào.</p>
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
                                            <th>Tên danh mục</th>
                                                                                         <th>Mô tả</th>
                                             <th>Trạng thái</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                            <tr>
                                                <td class="checkbox-column">
                                                    <input type="checkbox" name="selected_categories[]" 
                                                           value="<?php echo $category['id']; ?>" 
                                                           class="category-checkbox">
                                                </td>
                                                <td><?php echo $category['id']; ?></td>
                                                <td>
                                                    <?php if ($category['image']): ?>
                                                        <img src="../<?php echo $category['image']; ?>" class="category-image">
                                                    <?php else: ?>
                                                        <span class="text-muted">Không có ảnh</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($category['slug']); ?></small>
                                                </td>
                                                                                                 <td><?php echo htmlspecialchars($category['description']); ?></td>
                                                 <td>
                                                    <?php if ($category['is_popular']): ?>
                                                        <span class="badge badge-popular" style="background-color: #ff6b6b; color: white;">
                                                            <i class="fa fa-fire"></i> Hot
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $category['id']; ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="fa fa-edit"></i> Sửa
                                                    </a>
                                                    
                                                    <!-- Toggle Hot Status -->
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                                        <input type="hidden" name="toggle_hot" value="1">
                                                        <button type="submit" class="btn btn-sm <?php echo $category['is_popular'] ? 'btn-warning' : 'btn-success'; ?>" 
                                                                title="<?php echo $category['is_popular'] ? 'Bỏ đánh dấu Hot' : 'Đánh dấu Hot'; ?>">
                                                            <i class="fa fa-fire"></i> 
                                                            <?php echo $category['is_popular'] ? 'Bỏ Hot' : 'Đánh Hot'; ?>
                                                        </button>
                                                    </form>
                                                    
                                                    <form method="POST" style="display: inline;" 
                                                          onsubmit="return confirm('Bạn có chắc muốn xóa danh mục này?');">
                                                        <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                                        <button type="submit" name="delete_category" class="btn btn-sm btn-danger">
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
                $('.category-checkbox').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.category-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.category-checkbox').length;
                var checkedCheckboxes = $('.category-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.category-checkbox:checked').length;
                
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