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
    if (isset($_POST['delete_contact'])) {
        $contact_id = (int)$_POST['contact_id'];
        
        $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
        if ($stmt->execute([$contact_id])) {
            $message = "Xóa tin nhắn liên hệ thành công!";
        } else {
            $error = "Lỗi khi xóa tin nhắn liên hệ.";
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $contact_ids = $_POST['selected_contacts'] ?? [];
        
        if (!empty($contact_ids)) {
            try {
                $pdo->beginTransaction();
                
                foreach ($contact_ids as $contact_id) {
                    $contact_id = (int)$contact_id;
                    
                    // Delete contact
                    $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
                    $stmt->execute([$contact_id]);
                }
                
                $pdo->commit();
                $message = "Xóa " . count($contact_ids) . " tin nhắn liên hệ thành công!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Lỗi: " . $e->getMessage();
            }
        } else {
            $error = "Vui lòng chọn ít nhất một tin nhắn để xóa!";
        }
    } elseif (isset($_POST['reply_contact'])) {
        $contact_id = (int)$_POST['contact_id'];
        $reply_message = sanitizeInput($_POST['reply_message']);
        $contact_email = $_POST['contact_email'];
        $contact_name = $_POST['contact_name'];
        
        if (empty($reply_message)) {
            $error = "Vui lòng nhập nội dung trả lời.";
        } else {
            // Send email reply using PHPMailer
            if (sendContactReply($contact_email, $contact_name, $reply_message)) {
                $message = "Đã gửi trả lời thành công!";
            } else {
                $error = "Lỗi khi gửi email trả lời.";
            }
        }
    }
}

// Get search query
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Get contacts with search
if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as user_name 
        FROM contacts c 
        LEFT JOIN users u ON c.user_id = u.id 
        WHERE c.name LIKE ? OR c.email LIKE ? OR c.subject LIKE ? OR c.message LIKE ?
        ORDER BY c.submitted_at DESC
    ");
    $search_term = '%' . $search . '%';
    $stmt->execute([$search_term, $search_term, $search_term, $search_term]);
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as user_name 
        FROM contacts c 
        LEFT JOIN users u ON c.user_id = u.id 
        ORDER BY c.submitted_at DESC
    ");
    $stmt->execute();
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get contact for reply
$reply_contact = null;
if (isset($_GET['action']) && $_GET['action'] === 'reply' && isset($_GET['id'])) {
    $contact_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
    $stmt->execute([$contact_id]);
    $reply_contact = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Function to send contact reply email
function sendContactReply($to_email, $to_name, $reply_message) {
    global $pdo;
    
    try {
        require_once '../lib/src/PHPMailer.php';
        require_once '../lib/src/SMTP.php';
        require_once '../lib/src/Exception.php';
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = env('MAIL_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth = true;
        $mail->Username = env('MAIL_USER');
        $mail->Password = env('MAIL_PASS');
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = env('MAIL_PORT', 587);
        $mail->CharSet = 'UTF-8';
        
        // Recipients
        $mail->setFrom(env('MAIL_FROM_EMAIL', 'noreply@thuvientranh.com'), env('MAIL_FROM_NAME', 'Thư Viện Tranh'));
        $mail->addAddress($to_email, $to_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Trả lời liên hệ - Thư Viện Tranh';
        $mail->Body = "
            <h2>Xin chào {$to_name},</h2>
            <p>Chúng tôi đã nhận được tin nhắn liên hệ của bạn và xin trả lời như sau:</p>
            <div style='background: #f8f9fa; padding: 15px; border-left: 4px solid #007bff; margin: 20px 0;'>
                {$reply_message}
            </div>
            <p>Cảm ơn bạn đã liên hệ với chúng tôi!</p>
            <p>Trân trọng,<br>Đội ngũ Thư Viện Tranh</p>
        ";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Helper function createSlug is already defined in config.php
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý liên hệ - Admin</title>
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
        .contact-message {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fa fa-envelope"></i> Quản lý liên hệ</h1>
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

        <?php if ($reply_contact): ?>
            <!-- Reply Contact Form -->
            <a href="contacts.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
            
            <div class="content-card">
                <h3><i class="fa fa-reply"></i> Trả lời tin nhắn liên hệ</h3>
                
                <div class="row">
                    <div class="col-md-6">
                        <h4>Thông tin người gửi</h4>
                        <p><strong>Tên:</strong> <?php echo htmlspecialchars($reply_contact['name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($reply_contact['email']); ?></p>
                        <p><strong>Tiêu đề:</strong> <?php echo htmlspecialchars($reply_contact['subject']); ?></p>
                        <p><strong>Ngày gửi:</strong> <?php echo date('d/m/Y H:i', strtotime($reply_contact['submitted_at'])); ?></p>
                        <p><strong>Nội dung:</strong></p>
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <?php echo nl2br(htmlspecialchars($reply_contact['message'])); ?>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <h4>Trả lời</h4>
                        <form method="POST">
                            <input type="hidden" name="contact_id" value="<?php echo $reply_contact['id']; ?>">
                            <input type="hidden" name="contact_email" value="<?php echo htmlspecialchars($reply_contact['email']); ?>">
                            <input type="hidden" name="contact_name" value="<?php echo htmlspecialchars($reply_contact['name']); ?>">
                            
                            <div class="form-group">
                                <label for="reply_message">Nội dung trả lời *</label>
                                <textarea name="reply_message" id="reply_message" class="form-control" rows="8" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="reply_contact" class="btn btn-primary">
                                    <i class="fa fa-send"></i> Gửi trả lời
                                </button>
                                <a href="contacts.php" class="btn btn-default">Hủy</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Contacts List -->
            <div class="content-card">
                <div class="row">
                    <div class="col-md-8">
                        <h3><i class="fa fa-list"></i> Danh sách tin nhắn liên hệ</h3>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                </div>

                <!-- Search Box -->
                <div class="search-box">
                    <form method="GET" class="form-inline">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Tìm kiếm theo tên, email, tiêu đề..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <div class="input-group-btn">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Tìm kiếm
                                </button>
                                <?php if (!empty($search)): ?>
                                    <a href="contacts.php" class="btn btn-default">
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
                            <strong>Đã chọn <span id="selected-count">0</span> tin nhắn</strong>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                    onclick="return confirm('Bạn có chắc muốn xóa các tin nhắn đã chọn?');">
                                <i class="fa fa-trash"></i> Xóa đã chọn
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Contacts Table -->
                <?php if (empty($contacts)): ?>
                    <p class="text-muted">Không có tin nhắn liên hệ nào.</p>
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
                                        <th>Người gửi</th>
                                        <th>Email</th>
                                        <th>Tiêu đề</th>
                                        <th>Nội dung</th>
                                        <th>Ngày gửi</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contacts as $contact): ?>
                                        <tr>
                                            <td class="checkbox-column">
                                                <input type="checkbox" name="selected_contacts[]" 
                                                       value="<?php echo $contact['id']; ?>" 
                                                       class="contact-checkbox">
                                            </td>
                                            <td><?php echo $contact['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($contact['name']); ?></strong>
                                                <?php if ($contact['user_name']): ?>
                                                    <br>
                                                    <small class="text-muted">Từ: <?php echo htmlspecialchars($contact['user_name']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($contact['email']); ?></td>
                                            <td><?php echo htmlspecialchars($contact['subject']); ?></td>
                                            <td>
                                                <div class="contact-message" title="<?php echo htmlspecialchars($contact['message']); ?>">
                                                    <?php echo htmlspecialchars($contact['message']); ?>
                                                </div>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($contact['submitted_at'])); ?></td>
                                            <td>
                                                <a href="?action=reply&id=<?php echo $contact['id']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fa fa-reply"></i> Trả lời
                                                </a>
                                                <form method="POST" style="display: inline;" 
                                                      onsubmit="return confirm('Bạn có chắc muốn xóa tin nhắn này?');">
                                                    <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                                    <button type="submit" name="delete_contact" class="btn btn-sm btn-danger">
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
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Select all functionality
            $('#select-all').change(function() {
                $('.contact-checkbox').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.contact-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.contact-checkbox').length;
                var checkedCheckboxes = $('.contact-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.contact-checkbox:checked').length;
                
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