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
    if (isset($_POST['add_video'])) {
        $title = sanitizeInput($_POST['title']);
        $youtube_url = sanitizeInput($_POST['youtube_url']);
        $views = sanitizeInput($_POST['views']);
        $upload_time = sanitizeInput($_POST['upload_time']);
        $user = sanitizeInput($_POST['user']);
        $content = sanitizeInput($_POST['content']);
        
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/videos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = 'assets/images/videos/' . $file_name;
            }
        }
        
        $show_on_homepage = isset($_POST['show_on_homepage']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO videos (title, youtube_url, image, views, upload_time, `user`, content, show_on_homepage) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $youtube_url, $image, $views, $upload_time, $user, $content, $show_on_homepage])) {
            $message = "Thêm video thành công!";
        } else {
            $error = "Lỗi khi thêm video.";
        }
    } elseif (isset($_POST['update_video'])) {
        $video_id = (int)$_POST['video_id'];
        $title = sanitizeInput($_POST['title']);
        $youtube_url = sanitizeInput($_POST['youtube_url']);
        $views = sanitizeInput($_POST['views']);
        $upload_time = sanitizeInput($_POST['upload_time']);
        $user = sanitizeInput($_POST['user']);
        $content = sanitizeInput($_POST['content']);
        
        // Handle image upload
        $image = $_POST['current_image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/videos/';
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = 'assets/images/videos/' . $file_name;
            }
        }
        
        $show_on_homepage = isset($_POST['show_on_homepage']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE videos SET title = ?, youtube_url = ?, image = ?, views = ?, upload_time = ?, `user` = ?, content = ?, show_on_homepage = ? WHERE id = ?");
        if ($stmt->execute([$title, $youtube_url, $image, $views, $upload_time, $user, $content, $show_on_homepage, $video_id])) {
            $message = "Cập nhật video thành công!";
        } else {
            $error = "Lỗi khi cập nhật video.";
        }
    } elseif (isset($_POST['delete_video'])) {
        $video_id = (int)$_POST['video_id'];
        
        $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
        if ($stmt->execute([$video_id])) {
            $message = "Xóa video thành công!";
        } else {
            $error = "Lỗi khi xóa video.";
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $video_ids = $_POST['selected_videos'] ?? [];
        
        if (!empty($video_ids)) {
            try {
                $pdo->beginTransaction();
                
                foreach ($video_ids as $video_id) {
                    $video_id = (int)$video_id;
                    
                    // Delete video
                    $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
                    $stmt->execute([$video_id]);
                }
                
                $pdo->commit();
                $message = "Xóa " . count($video_ids) . " video thành công!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Lỗi: " . $e->getMessage();
            }
        } else {
            $error = "Vui lòng chọn ít nhất một video để xóa!";
        }
    }
}

// Get search query
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Get videos with search
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE title LIKE ? OR `user` LIKE ? ORDER BY id DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("SELECT * FROM videos ORDER BY id DESC");
    $stmt->execute();
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get video for edit
$edit_video = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $video_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    $edit_video = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Helper function createSlug is already defined in config.php
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý video - Admin</title>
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
        .video-image {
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
                    <h1><i class="fa fa-video-camera"></i> Quản lý video</h1>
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

        <?php if ($edit_video): ?>
            <!-- Edit Video Form -->
            <a href="videos.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
            
            <div class="content-card">
                <h3><i class="fa fa-edit"></i> Chỉnh sửa video</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="video_id" value="<?php echo $edit_video['id']; ?>">
                    <input type="hidden" name="current_image" value="<?php echo $edit_video['image']; ?>">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="title">Tiêu đề video *</label>
                                <input type="text" name="title" id="title" class="form-control" 
                                       value="<?php echo htmlspecialchars($edit_video['title']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="youtube_url">URL YouTube</label>
                                <input type="url" name="youtube_url" id="youtube_url" class="form-control" 
                                       value="<?php echo htmlspecialchars($edit_video['youtube_url']); ?>">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="views">Lượt xem</label>
                                        <input type="number" name="views" id="views" class="form-control" 
                                               value="<?php echo $edit_video['views']; ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="upload_time">Thời gian đăng</label>
                                        <input type="text" name="upload_time" id="upload_time" class="form-control" 
                                               value="<?php echo htmlspecialchars($edit_video['upload_time']); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="user">Người đăng</label>
                                        <input type="text" name="user" id="user" class="form-control" 
                                               value="<?php echo htmlspecialchars($edit_video['user']); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="content">Nội dung</label>
                                <textarea name="content" id="content" class="form-control" rows="4"><?php echo htmlspecialchars($edit_video['content']); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="image">Hình ảnh</label>
                                <?php if ($edit_video['image']): ?>
                                    <img src="../<?php echo $edit_video['image']; ?>" class="video-image" style="display: block; margin-bottom: 10px;">
                                <?php endif; ?>
                                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="show_on_homepage" value="1" <?php echo (isset($edit_video['show_on_homepage']) && $edit_video['show_on_homepage']) ? 'checked' : ''; ?>>
                                    <strong>Hiển thị trên trang chủ</strong>
                                </label>
                                <small class="text-muted">Video sẽ được hiển thị trên trang chủ.</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_video" class="btn btn-primary">
                            <i class="fa fa-save"></i> Cập nhật video
                        </button>
                        <a href="videos.php" class="btn btn-default">Hủy</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Videos List -->
            <div class="content-card">
                <div class="row">
                    <div class="col-md-8">
                        <h3><i class="fa fa-list"></i> Danh sách video</h3>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> Thêm video</a>
                </div>

                <!-- Search Box -->
                <div class="search-box">
                    <form method="GET" class="form-inline">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Tìm kiếm theo tiêu đề hoặc người đăng..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Tìm kiếm
                                </button>
                                <?php if (!empty($search)): ?>
                                    <a href="videos.php" class="btn btn-default">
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
                            <strong>Đã chọn <span id="selected-count">0</span> video</strong>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                    onclick="return confirm('Bạn có chắc muốn xóa các video đã chọn?');">
                                <i class="fa fa-trash"></i> Xóa đã chọn
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                    <!-- Add Video Form -->
                    <div class="content-card">
                        <h3><i class="fa fa-plus"></i> Thêm video mới</h3>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="title">Tiêu đề video *</label>
                                        <input type="text" name="title" id="title" class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="youtube_url">URL YouTube</label>
                                        <input type="url" name="youtube_url" id="youtube_url" class="form-control">
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="views">Lượt xem</label>
                                                <input type="number" name="views" id="views" class="form-control" value="0">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="upload_time">Thời gian đăng</label>
                                                <input type="text" name="upload_time" id="upload_time" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="user">Người đăng</label>
                                                <input type="text" name="user" id="user" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="content">Nội dung</label>
                                        <textarea name="content" id="content" class="form-control" rows="4"></textarea>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="image">Hình ảnh</label>
                                        <input type="file" name="image" id="image" class="form-control" accept="image/*">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>
                                            <input type="checkbox" name="show_on_homepage" value="1">
                                            <strong>Hiển thị trên trang chủ</strong>
                                        </label>
                                        <small class="text-muted">Video sẽ được hiển thị trên trang chủ.</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="add_video" class="btn btn-success">
                                    <i class="fa fa-plus"></i> Thêm video
                                </button>
                                <a href="videos.php" class="btn btn-default">Hủy</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Videos Table -->
                    <?php if (empty($videos)): ?>
                        <p class="text-muted">Không có video nào.</p>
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
                                            <th>Người đăng</th>
                                            <th>Lượt xem</th>
                                            <th>Thời gian đăng</th>
                                            <th>Trang chủ</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($videos as $video): ?>
                                            <tr>
                                                <td class="checkbox-column">
                                                    <input type="checkbox" name="selected_videos[]" 
                                                           value="<?php echo $video['id']; ?>" 
                                                           class="video-checkbox">
                                                </td>
                                                <td><?php echo $video['id']; ?></td>
                                                <td>
                                                    <?php if ($video['image']): ?>
                                                        <img src="../<?php echo $video['image']; ?>" class="video-image">
                                                    <?php else: ?>
                                                        <span class="text-muted">Không có ảnh</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($video['title']); ?></strong>
                                                    <?php if ($video['youtube_url']): ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <a href="<?php echo htmlspecialchars($video['youtube_url']); ?>" target="_blank">
                                                                <i class="fa fa-youtube"></i> Xem trên YouTube
                                                            </a>
                                                        </small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($video['user']); ?></td>
                                                <td><?php echo number_format($video['views']); ?></td>
                                                <td><?php echo htmlspecialchars($video['upload_time']); ?></td>
                                                <td style="text-align: center;">
                                                    <?php if (isset($video['show_on_homepage']) && $video['show_on_homepage']): ?>
                                                        <span class="badge" style="background: #28a745; color: white;">
                                                            <i class="fa fa-check"></i> Có
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $video['id']; ?>" 
                                                       class="btn btn-sm btn-primary">
                                                        <i class="fa fa-edit"></i> Sửa
                                                    </a>
                                                    <form method="POST" style="display: inline;" 
                                                          onsubmit="return confirm('Bạn có chắc muốn xóa video này?');">
                                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                                        <button type="submit" name="delete_video" class="btn btn-sm btn-danger">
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
                $('.video-checkbox').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.video-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.video-checkbox').length;
                var checkedCheckboxes = $('.video-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.video-checkbox:checked').length;
                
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