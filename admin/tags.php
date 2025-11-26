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
    if (isset($_POST['add_tag'])) {
        $name = sanitizeInput($_POST['name']);
        $slug = createSlug($name);
        $description = sanitizeInput($_POST['description']);
        
        $stmt = $pdo->prepare("INSERT INTO tags (name, slug, description) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $slug, $description])) {
            $message = "Thêm tag thành công!";
        } else {
            $error = "Lỗi khi thêm tag.";
        }
    } elseif (isset($_POST['update_tag'])) {
        $tag_id = (int)$_POST['tag_id'];
        $name = sanitizeInput($_POST['name']);
        $slug = createSlug($name);
        $description = sanitizeInput($_POST['description']);
        
        $stmt = $pdo->prepare("UPDATE tags SET name = ?, slug = ?, description = ? WHERE id = ?");
        if ($stmt->execute([$name, $slug, $description, $tag_id])) {
            $message = "Cập nhật tag thành công!";
        } else {
            $error = "Lỗi khi cập nhật tag.";
        }
    } elseif (isset($_POST['delete_tag'])) {
        $tag_id = (int)$_POST['tag_id'];
        
        $stmt = $pdo->prepare("DELETE FROM tags WHERE id = ?");
        if ($stmt->execute([$tag_id])) {
            $message = "Xóa tag thành công!";
        } else {
            $error = "Lỗi khi xóa tag.";
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $tag_ids = $_POST['selected_tags'] ?? [];
        
        if (!empty($tag_ids)) {
            try {
                $pdo->beginTransaction();
                
                foreach ($tag_ids as $tag_id) {
                    $tag_id = (int)$tag_id;
                    
                    // Delete tag
                    $stmt = $pdo->prepare("DELETE FROM tags WHERE id = ?");
                    $stmt->execute([$tag_id]);
                }
                
                $pdo->commit();
                $message = "Xóa " . count($tag_ids) . " tag thành công!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Lỗi: " . $e->getMessage();
            }
        } else {
            $error = "Vui lòng chọn ít nhất một tag để xóa!";
        }
    }
}

// Get search query
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Get tags with search
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM tags WHERE name LIKE ? ORDER BY name ASC");
    $stmt->execute(['%' . $search . '%']);
    $tags = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM tags ORDER BY name ASC");
    $stmt->execute();
    $tags = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get tag for edit
$edit_tag = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $tag_id = (int)$_GET['id'];
    $edit_tag = getTagById($tag_id);
}

// Get product count for each tag
function getProductCountByTag($tag_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM product_tags WHERE tag_id = ?");
    $stmt->execute([$tag_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tags - Admin</title>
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
                    <h1><i class="fa fa-tags"></i> Quản lý tags</h1>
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

        <?php if ($edit_tag): ?>
            <!-- Edit Tag Form -->
            <a href="tags.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
            
            <div class="content-card">
                <h3><i class="fa fa-edit"></i> Chỉnh sửa tag</h3>
                
                <form method="POST">
                    <input type="hidden" name="tag_id" value="<?php echo $edit_tag['id']; ?>">
                    
                    <div class="form-group">
                        <label for="name">Tên tag *</label>
                        <input type="text" name="name" id="name" class="form-control" 
                               value="<?php echo htmlspecialchars($edit_tag['name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Mô tả</label>
                        <textarea name="description" id="description" class="form-control" rows="4"><?php echo htmlspecialchars($edit_tag['description']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_tag" class="btn btn-primary">
                            <i class="fa fa-save"></i> Cập nhật tag
                        </button>
                        <a href="tags.php" class="btn btn-default">Hủy</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Tags List -->
            <div class="content-card">
                <div class="row">
                    <div class="col-md-8">
                        <h3><i class="fa fa-list"></i> Danh sách tags</h3>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> Thêm tag</a>
                </div>

                <!-- Search Box -->
                <div class="search-box">
                    <form method="GET" class="form-inline">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Tìm kiếm theo tên tag..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Tìm kiếm
                                </button>
                                <?php if (!empty($search)): ?>
                                    <a href="tags.php" class="btn btn-default">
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
                            <strong>Đã chọn <span id="selected-count">0</span> tag</strong>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                    onclick="return confirm('Bạn có chắc muốn xóa các tag đã chọn?');">
                                <i class="fa fa-trash"></i> Xóa đã chọn
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                    <!-- Add Tag Form -->
                    <div class="content-card">
                        <h3><i class="fa fa-plus"></i> Thêm tag mới</h3>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label for="name">Tên tag *</label>
                                <input type="text" name="name" id="name" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Mô tả</label>
                                <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="add_tag" class="btn btn-success">
                                    <i class="fa fa-plus"></i> Thêm tag
                                </button>
                                <a href="tags.php" class="btn btn-default">Hủy</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Tags Table -->
                    <?php if (empty($tags)): ?>
                        <p class="text-muted">Không có tag nào.</p>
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
                                            <th>Tên tag</th>
                                            <th>Slug</th>
                                            <th>Mô tả</th>
                                            <th>Số sản phẩm</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tags as $tag): ?>
                                            <tr>
                                                <td class="checkbox-column">
                                                    <input type="checkbox" name="selected_tags[]" 
                                                           value="<?php echo $tag['id']; ?>" 
                                                           class="tag-checkbox">
                                                </td>
                                                <td><?php echo $tag['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($tag['name']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($tag['slug']); ?></td>
                                                <td><?php echo htmlspecialchars($tag['description']); ?></td>
                                                <td>
                                                    <span class="badge badge-info"><?php echo getProductCountByTag($tag['id']); ?></span>
                                                </td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $tag['id']; ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="fa fa-edit"></i> Sửa
                                                    </a>
                                                    <form method="POST" style="display: inline;" 
                                                          onsubmit="return confirm('Bạn có chắc muốn xóa tag này?');">
                                                        <input type="hidden" name="tag_id" value="<?php echo $tag['id']; ?>">
                                                        <button type="submit" name="delete_tag" class="btn btn-sm btn-danger">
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
                $('.tag-checkbox').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.tag-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.tag-checkbox').length;
                var checkedCheckboxes = $('.tag-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.tag-checkbox:checked').length;
                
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