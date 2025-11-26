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
    if (isset($_POST['add_gallery_image'])) {
        $title = sanitizeInput($_POST['title']);
        $description = sanitizeInput($_POST['description']);
        $sort_order = (int)$_POST['sort_order'];
        
        // Handle image upload
        $image_url = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/gallery/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = uniqid() . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_url = 'uploads/gallery/' . $file_name;
            } else {
                $error = "Lỗi khi tải lên file.";
            }
        } else {
            $error = "Vui lòng chọn file ảnh.";
        }
        
        if (empty($error)) {
            $stmt = $pdo->prepare("INSERT INTO gallery_images (title, image_url, description, sort_order) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$title, $image_url, $description, $sort_order])) {
                $message = "Thêm hình ảnh thành công!";
            } else {
                $error = "Lỗi khi thêm hình ảnh.";
            }
        }
    } elseif (isset($_POST['update_gallery_image'])) {
        $image_id = (int)$_POST['image_id'];
        $title = sanitizeInput($_POST['title']);
        $description = sanitizeInput($_POST['description']);
        $sort_order = (int)$_POST['sort_order'];
        
        // Handle image upload
        $image_url = $_POST['current_image_url'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/gallery/';
            $file_name = uniqid() . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_url = 'uploads/gallery/' . $file_name;
            } else {
                $error = "Lỗi khi tải lên file.";
            }
        }
        
        if (empty($error)) {
            $stmt = $pdo->prepare("UPDATE gallery_images SET title = ?, image_url = ?, description = ?, sort_order = ? WHERE id = ?");
            if ($stmt->execute([$title, $image_url, $description, $sort_order, $image_id])) {
                $message = "Cập nhật hình ảnh thành công!";
            } else {
                $error = "Lỗi khi cập nhật hình ảnh.";
            }
        }
    } elseif (isset($_POST['delete_gallery_image'])) {
        $image_id = (int)$_POST['image_id'];
        
        $stmt = $pdo->prepare("DELETE FROM gallery_images WHERE id = ?");
        if ($stmt->execute([$image_id])) {
            $message = "Xóa hình ảnh thành công!";
        } else {
            $error = "Lỗi khi xóa hình ảnh.";
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $image_ids = $_POST['selected_images'] ?? [];
        
        if (!empty($image_ids)) {
            try {
                $pdo->beginTransaction();
                
                foreach ($image_ids as $image_id) {
                    $image_id = (int)$image_id;
                    
                    // Delete gallery image
                    $stmt = $pdo->prepare("DELETE FROM gallery_images WHERE id = ?");
                    $stmt->execute([$image_id]);
                }
                
                $pdo->commit();
                $message = "Xóa " . count($image_ids) . " hình ảnh thành công!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Lỗi: " . $e->getMessage();
            }
        } else {
            $error = "Vui lòng chọn ít nhất một hình ảnh để xóa!";
        }
    }
}

// Get search query
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Get gallery images with search
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM gallery_images WHERE title LIKE ? OR description LIKE ? ORDER BY sort_order ASC, id DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $gallery_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM gallery_images ORDER BY sort_order ASC, id DESC");
    $stmt->execute();
    $gallery_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get image for edit
$edit_image = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $image_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM gallery_images WHERE id = ?");
    $stmt->execute([$image_id]);
    $edit_image = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Helper function createSlug is already defined in config.php
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý gallery - Admin</title>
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
        .gallery-image {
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
                    <h1><i class="fa fa-image"></i> Quản lý gallery</h1>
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

        <?php if ($edit_image): ?>
            <!-- Edit Image Form -->
            <a href="gallery.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
            
            <div class="content-card">
                <h3><i class="fa fa-edit"></i> Chỉnh sửa hình ảnh</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="image_id" value="<?php echo $edit_image['id']; ?>">
                    <input type="hidden" name="current_image_url" value="<?php echo $edit_image['image_url']; ?>">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="title">Tiêu đề *</label>
                                <input type="text" name="title" id="title" class="form-control" 
                                       value="<?php echo htmlspecialchars($edit_image['title']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Mô tả</label>
                                <textarea name="description" id="description" class="form-control" rows="4"><?php echo htmlspecialchars($edit_image['description']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="sort_order">Thứ tự sắp xếp</label>
                                <input type="number" name="sort_order" id="sort_order" class="form-control" 
                                       value="<?php echo $edit_image['sort_order']; ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="image">Hình ảnh</label>
                                <?php if ($edit_image['image_url']): ?>
                                    <img src="../<?php echo $edit_image['image_url']; ?>" class="gallery-image" style="display: block; margin-bottom: 10px;">
                                <?php endif; ?>
                                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_gallery_image" class="btn btn-primary">
                            <i class="fa fa-save"></i> Cập nhật hình ảnh
                        </button>
                        <a href="gallery.php" class="btn btn-default">Hủy</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Gallery List -->
            <div class="content-card">
                <div class="row">
                    <div class="col-md-8">
                        <h3><i class="fa fa-list"></i> Danh sách hình ảnh gallery</h3>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> Thêm hình ảnh</a>
                </div>

                <!-- Search Box -->
                <div class="search-box">
                    <form method="GET" class="form-inline">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Tìm kiếm theo tiêu đề hoặc mô tả..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Tìm kiếm
                                </button>
                                <?php if (!empty($search)): ?>
                                    <a href="gallery.php" class="btn btn-default">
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
                            <strong>Đã chọn <span id="selected-count">0</span> hình ảnh</strong>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                    onclick="return confirm('Bạn có chắc muốn xóa các hình ảnh đã chọn?');">
                                <i class="fa fa-trash"></i> Xóa đã chọn
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                    <!-- Add Image Form -->
                    <div class="content-card">
                        <h3><i class="fa fa-plus"></i> Thêm hình ảnh mới</h3>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="title">Tiêu đề *</label>
                                        <input type="text" name="title" id="title" class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="description">Mô tả</label>
                                        <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="sort_order">Thứ tự sắp xếp</label>
                                        <input type="number" name="sort_order" id="sort_order" class="form-control" value="0">
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="image">Hình ảnh *</label>
                                        <input type="file" name="image" id="image" class="form-control" accept="image/*" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="add_gallery_image" class="btn btn-success">
                                    <i class="fa fa-plus"></i> Thêm hình ảnh
                                </button>
                                <a href="gallery.php" class="btn btn-default">Hủy</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Gallery Table -->
                    <?php if (empty($gallery_images)): ?>
                        <p class="text-muted">Không có hình ảnh nào.</p>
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
                                            <th>Tiêu đề</th>
                                            <th>Mô tả</th>
                                            <th>Thứ tự</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($gallery_images as $image): ?>
                                            <tr>
                                                <td class="checkbox-column">
                                                    <input type="checkbox" name="selected_images[]" 
                                                           value="<?php echo $image['id']; ?>" 
                                                           class="image-checkbox">
                                                </td>
                                                <td><?php echo $image['id']; ?></td>
                                                <td>
                                                    <?php if ($image['image_url']): ?>
                                                        <img src="../<?php echo $image['image_url']; ?>" class="gallery-image">
                                                    <?php else: ?>
                                                        <span class="text-muted">Không có ảnh</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($image['title']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($image['description']); ?></td>
                                                <td><?php echo $image['sort_order']; ?></td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $image['id']; ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="fa fa-edit"></i> Sửa
                                                    </a>
                                                    <form method="POST" style="display: inline;" 
                                                          onsubmit="return confirm('Bạn có chắc muốn xóa hình ảnh này?');">
                                                        <input type="hidden" name="image_id" value="<?php echo $image['id']; ?>">
                                                        <button type="submit" name="delete_gallery_image" class="btn btn-sm btn-danger">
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
                $('.image-checkbox').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.image-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.image-checkbox').length;
                var checkedCheckboxes = $('.image-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.image-checkbox:checked').length;
                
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