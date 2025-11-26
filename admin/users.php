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
    if (isset($_POST['add_user'])) {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $role = $_POST['role'];
        
        if (empty($name) || empty($email) || empty($password)) {
            $error = "Vui lòng điền đầy đủ thông tin bắt buộc.";
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email đã tồn tại trong hệ thống.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $email, $password, $role])) {
                    $message = "Thêm người dùng thành công!";
                } else {
                    $error = "Lỗi khi thêm người dùng.";
                }
            }
        }
    } elseif (isset($_POST['update_user'])) {
        $user_id = (int)$_POST['user_id'];
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $role = $_POST['role'];
        $password = $_POST['password'];
        
        if (empty($name) || empty($email)) {
            $error = "Vui lòng điền đầy đủ thông tin bắt buộc.";
        } else {
            // Check if email already exists for other users
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                $error = "Email đã tồn tại trong hệ thống.";
            } else {
                if (!empty($password)) {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $password, $role, $user_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $role, $user_id]);
                }
                
                if ($stmt->rowCount() > 0) {
                    $message = "Cập nhật người dùng thành công!";
                } else {
                    $error = "Không có thay đổi nào được thực hiện.";
                }
            }
        }
    } elseif (isset($_POST['delete_user'])) {
        $user_id = (int)$_POST['user_id'];
        
        // Prevent admin from deleting themselves
        if ($user_id == $_SESSION['user_id']) {
            $error = "Không thể xóa tài khoản của chính mình.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                $message = "Xóa người dùng thành công!";
            } else {
                $error = "Lỗi khi xóa người dùng.";
            }
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $user_ids = $_POST['selected_users'] ?? [];
        
        if (!empty($user_ids)) {
            try {
                $pdo->beginTransaction();
                
                foreach ($user_ids as $user_id) {
                    $user_id = (int)$user_id;
                    
                    // Prevent admin from deleting themselves
                    if ($user_id == $_SESSION['user_id']) {
                        continue; // Skip current user
                    }
                    
                    // Delete user
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                }
                
                $pdo->commit();
                $message = "Xóa " . count($user_ids) . " người dùng thành công!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Lỗi: " . $e->getMessage();
            }
        } else {
            $error = "Vui lòng chọn ít nhất một người dùng để xóa!";
        }
    }
}

// Get search query
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Get users with search
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get user for edit
$edit_user = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Helper function createSlug is already defined in config.php
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý người dùng - Admin</title>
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
        .badge-admin {
            background: #dc3545;
            color: white;
        }
        .badge-user {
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
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fa fa-users"></i> Quản lý người dùng</h1>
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

        <?php if ($edit_user): ?>
            <!-- Edit User Form -->
            <a href="users.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
            
            <div class="content-card">
                <h3><i class="fa fa-edit"></i> Chỉnh sửa người dùng</h3>
                
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="name">Tên người dùng *</label>
                                <input type="text" name="name" id="name" class="form-control" 
                                       value="<?php echo htmlspecialchars($edit_user['name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($edit_user['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="password">Mật khẩu mới (để trống nếu không đổi)</label>
                                <input type="password" name="password" id="password" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="role">Vai trò</label>
                                <select name="role" id="role" class="form-control">
                                    <option value="user" <?php echo $edit_user['role'] === 'user' ? 'selected' : ''; ?>>Người dùng</option>
                                    <option value="admin" <?php echo $edit_user['role'] === 'admin' ? 'selected' : ''; ?>>Quản trị viên</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_user" class="btn btn-primary">
                            <i class="fa fa-save"></i> Cập nhật người dùng
                        </button>
                        <a href="users.php" class="btn btn-default">Hủy</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Users List -->
            <div class="content-card">
                <div class="row">
                    <div class="col-md-8">
                        <h3><i class="fa fa-list"></i> Danh sách người dùng</h3>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> Thêm người dùng</a>
                </div>

                <!-- Search Box -->
                <div class="search-box">
                    <form method="GET" class="form-inline">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Tìm kiếm theo tên hoặc email..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Tìm kiếm
                                </button>
                                <?php if (!empty($search)): ?>
                                    <a href="users.php" class="btn btn-default">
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
                            <strong>Đã chọn <span id="selected-count">0</span> người dùng</strong>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                    onclick="return confirm('Bạn có chắc muốn xóa các người dùng đã chọn?');">
                                <i class="fa fa-trash"></i> Xóa đã chọn
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                    <!-- Add User Form -->
                    <div class="content-card">
                        <h3><i class="fa fa-plus"></i> Thêm người dùng mới</h3>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">Tên người dùng *</label>
                                        <input type="text" name="name" id="name" class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="email">Email *</label>
                                        <input type="email" name="email" id="email" class="form-control" required>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="password">Mật khẩu *</label>
                                        <input type="password" name="password" id="password" class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="role">Vai trò</label>
                                        <select name="role" id="role" class="form-control">
                                            <option value="user">Người dùng</option>
                                            <option value="admin">Quản trị viên</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="add_user" class="btn btn-success">
                                    <i class="fa fa-plus"></i> Thêm người dùng
                                </button>
                                <a href="users.php" class="btn btn-default">Hủy</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Users Table -->
                    <?php if (empty($users)): ?>
                        <p class="text-muted">Không có người dùng nào.</p>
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
                                            <th>Tên người dùng</th>
                                            <th>Email</th>
                                            <th>Vai trò</th>
                                            <th>Ngày tạo</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td class="checkbox-column">
                                                    <input type="checkbox" name="selected_users[]" 
                                                           value="<?php echo $user['id']; ?>" 
                                                           class="user-checkbox"
                                                           <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                                </td>
                                                <td><?php echo $user['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                        <span class="badge badge-info">Bạn</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td>
                                                    <?php if ($user['role'] === 'admin'): ?>
                                                        <span class="badge badge-admin">Quản trị viên</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-user">Người dùng</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $user['id']; ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="fa fa-edit"></i> Sửa
                                                    </a>
                                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                        <form method="POST" style="display: inline;" 
                                                              onsubmit="return confirm('Bạn có chắc muốn xóa người dùng này?');">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                            <button type="submit" name="delete_user" class="btn btn-sm btn-danger">
                                                                <i class="fa fa-trash"></i> Xóa
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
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
                $('.user-checkbox:not(:disabled)').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.user-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.user-checkbox:not(:disabled)').length;
                var checkedCheckboxes = $('.user-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.user-checkbox:checked').length;
                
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