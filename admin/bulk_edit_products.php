<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

$message = '';
$error = '';

// Get search parameter
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Handle bulk update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_update'])) {
    try {
        $pdo->beginTransaction();
        
        $updated_count = 0;
        
        foreach ($_POST['groups'] as $group_id => $group_data) {
            $title = sanitizeInput($group_data['title']);
            $description = sanitizeInput($group_data['description']);
            $original_price = !empty($group_data['original_price']) ? (float)$group_data['original_price'] : 0;
            $is_hot = isset($group_data['is_hot']) ? 1 : 0;
            $is_new = isset($group_data['is_new']) ? 1 : 0;
            $download_link = sanitizeInput($group_data['download_link']);
            $category_ids = $group_data['categories'] ?? [];
            $tags_input = sanitizeInput($group_data['tags'] ?? '');
            $product_ids = $group_data['product_ids'] ?? [];
            
            if (empty($product_ids)) continue;
            
            // Update each product in the group
            foreach ($product_ids as $product_id) {
                $product_id = (int)$product_id;
                
                // Create new slug if title changed
                $slug = createUniqueSlug($title, $product_id);
                
                // Update product basic info
                $stmt = $pdo->prepare("
                    UPDATE products SET title = ?, slug = ?, description = ?, original_price = ?, 
                    is_hot = ?, is_new = ?, download_link = ? WHERE id = ?
                ");
                $stmt->execute([$title, $slug, $description, $original_price, $is_hot, $is_new, $download_link, $product_id]);
                
                // Update categories
                $stmt = $pdo->prepare("DELETE FROM product_categories WHERE product_id = ?");
                $stmt->execute([$product_id]);
                
                foreach ($category_ids as $category_id) {
                    $stmt = $pdo->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
                    $stmt->execute([$product_id, $category_id]);
                }
                
                // Update tags
                removeAllProductTags($product_id);
                if (!empty($tags_input)) {
                    addTagsToProduct($product_id, $tags_input);
                }
                
                $updated_count++;
            }
        }
        
        $pdo->commit();
        $message = "Cập nhật thành công {$updated_count} sản phẩm!";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Lỗi: " . $e->getMessage();
    }
}

// Get duplicate product groups with pagination
function getDuplicateProductGroups($search = '', $page = 1, $per_page = 10) {
    global $pdo;
    
    $where_clause = '';
    $params = [];
    
    if (!empty($search)) {
        // Split search terms by spaces and create multiple LIKE conditions
        $search_terms = array_filter(array_map('trim', explode(' ', $search)));
        $like_conditions = [];
        
        foreach ($search_terms as $term) {
            $like_conditions[] = "p.title LIKE ?";
            $params[] = "%{$term}%";
        }
        
        if (!empty($like_conditions)) {
            $where_clause = "WHERE " . implode(' AND ', $like_conditions);
        }
    }
    
    // Get total count for pagination
    $count_sql = "
        SELECT COUNT(*) as total
        FROM (
            SELECT p.title
            FROM products p
            {$where_clause}
            GROUP BY p.title
            HAVING COUNT(*) > 1
        ) as duplicates
    ";
    
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_groups = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Calculate offset
    $offset = ($page - 1) * $per_page;
    
    // Get groups with pagination
    $sql = "
        SELECT 
            p.title,
            COUNT(*) as product_count,
            GROUP_CONCAT(p.id) as product_ids
        FROM products p
        {$where_clause}
        GROUP BY p.title
        HAVING COUNT(*) > 1
        ORDER BY COUNT(*) DESC, p.title ASC
        LIMIT {$per_page} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'groups' => $groups,
        'total_groups' => $total_groups,
        'total_pages' => ceil($total_groups / $per_page),
        'current_page' => $page
    ];
}

// Get page parameter
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page); // Ensure page is at least 1

$duplicate_data = getDuplicateProductGroups($search, $page, 10);
$duplicate_groups = $duplicate_data['groups'];

// Get all categories and tags for form
$categories = getCategories();
$tags = getAllTags();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa hàng loạt sản phẩm - Admin</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link rel="stylesheet" href="bulk_edit.css">
</head>
<body>
    <!-- Header -->
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h1>Sửa hàng loạt sản phẩm</h1>
                </div>
                <div class="col-md-6 text-right">
                    <a href="products.php" class="btn btn-default">Quay lại</a>
                    <a href="dashboard.php" class="btn btn-primary">Dashboard</a>
                    <a href="../logout.php" class="btn btn-danger">Đăng xuất</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fa fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-title">
                <h2><i class="fa fa-edit"></i> Sửa hàng loạt - Sản phẩm trùng tên</h2>
            </div>

            <!-- Info Box -->
            <div class="info-box">
                <p><strong>Tính năng này cho phép sửa hàng loạt các sản phẩm có tên trùng nhau.</strong></p>
                <p><em>Lưu ý: Không thể thay đổi ảnh chính, chỉ có thể thêm ảnh bổ sung.</em></p>
            </div>

            <!-- Search Section -->
            <div class="search-section">
                <div class="search-box">
                    <i class="fa fa-search"></i>
                    <label>Tìm kiếm nhóm:</label>
                    <form method="GET" class="search-form">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Nhập tên sản phẩm để tìm kiếm nhóm..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                    </form>
                </div>
            </div>

                         <?php if (!empty($duplicate_groups)): ?>
                 <!-- Pagination Info -->
                 <div class="pagination-info">
                     <p>Hiển thị <?php echo count($duplicate_groups); ?> nhóm (trang <?php echo $duplicate_data['current_page']; ?> / <?php echo $duplicate_data['total_pages']; ?>)</p>
                 </div>

                 <?php foreach ($duplicate_groups as $index => $group): ?>
                     <?php 
                     $product_ids = explode(',', $group['product_ids']);
                     $product_count = count($product_ids);
                     
                     // Lấy thông tin sản phẩm đầu tiên làm mẫu
                     $first_product = getProductById($product_ids[0]);
                     $default_title = $first_product['title'] ?? '';
                     $default_description = $first_product['description'] ?? '';
                     $default_price = $first_product['original_price'] ?? 0;
                     $default_hot = $first_product['is_hot'] ?? 0;
                     $default_new = $first_product['is_new'] ?? 0;
                     $default_download = $first_product['download_link'] ?? '';
                     
                     // Lấy categories và tags cho sản phẩm đầu tiên
                     $group_categories = [];
                     $group_tags = [];
                     if ($first_product) {
                         $product_categories = getProductCategories($first_product['id']);
                         $group_categories = array_column($product_categories, 'id');
                         
                         $product_tags = getProductTags($first_product['id']);
                         $group_tags = array_column($product_tags, 'name');
                     }
                     ?>

                     <!-- Product Group Header -->
                     <div class="group-header">
                         <h3>Nhóm <?php echo $index + 1; ?>: "<?php echo htmlspecialchars($default_title); ?>" <?php echo $product_count; ?> sản phẩm</h3>
                     </div>

                     <div class="row">
                         <!-- Left Panel - Editing Form -->
                         <div class="col-md-8">
                             <form id="bulk-edit-form-<?php echo $index; ?>" method="POST" class="bulk-edit-form">
                                 <input type="hidden" name="bulk_update" value="1">
                                 
                                 <!-- Product Name -->
                                 <div class="form-group">
                                     <label>Tên sản phẩm mới (để trống để giữ nguyên)</label>
                                     <input type="text" name="groups[<?php echo $index; ?>][title]" class="form-control" 
                                            value="<?php echo htmlspecialchars($default_title); ?>">
                                     <small class="current-info">Hiện tại: <?php echo htmlspecialchars($default_title); ?></small>
                                 </div>

                                 <!-- Description -->
                                 <div class="form-group">
                                     <label>Mô tả mới (để trống để giữ nguyên)</label>
                                     <textarea name="groups[<?php echo $index; ?>][description]" class="form-control" rows="4"><?php echo htmlspecialchars($default_description); ?></textarea>
                                     <small class="current-info">Mô tả hiện tại sẽ được thay thế</small>
                                 </div>

                                 <!-- Price -->
                                 <div class="form-group">
                                     <label>Giá file gốc mới (VND)</label>
                                     <input type="number" name="groups[<?php echo $index; ?>][original_price]" class="form-control" 
                                            value="<?php echo htmlspecialchars($default_price); ?>" min="0" step="1">
                                     <small class="current-info">Giá hiện tại: <?php echo number_format($default_price); ?> VND</small>
                                 </div>

                                 <!-- Download Link -->
                                 <div class="form-group">
                                     <label>Link tải xuống mới</label>
                                     <input type="url" name="groups[<?php echo $index; ?>][download_link]" class="form-control" 
                                            value="<?php echo htmlspecialchars($default_download); ?>" 
                                            placeholder="Để trống để giữ nguyên">
                                     <small class="current-info">Link hiện tại: <?php echo $default_download ? $default_download : 'Không có'; ?></small>
                                 </div>

                                 <!-- Categories -->
                                 <div class="form-group">
                                     <label>Danh mục mới</label>
                                     <div class="categories-grid">
                                         <?php foreach ($categories as $category): ?>
                                             <label class="category-item">
                                                 <input type="checkbox" name="groups[<?php echo $index; ?>][categories][]" 
                                                        value="<?php echo $category['id']; ?>"
                                                        <?php echo in_array($category['id'], $group_categories) ? 'checked' : ''; ?>>
                                                 <?php echo htmlspecialchars($category['name']); ?>
                                             </label>
                                         <?php endforeach; ?>
                                     </div>
                                 </div>

                                 <!-- Tags -->
                                 <div class="form-group">
                                     <label>Tags mới (cách nhau bởi dấu phẩy)</label>
                                     <input type="text" name="groups[<?php echo $index; ?>][tags]" class="form-control" 
                                            value="<?php echo htmlspecialchars(implode(', ', $group_tags)); ?>" 
                                            placeholder="Nhập tags, cách nhau bởi dấu phẩy">
                                     <small class="current-info">Tags hiện tại: <?php echo !empty($group_tags) ? implode(', ', $group_tags) : 'Không có'; ?></small>
                                 </div>

                                 <!-- Status -->
                                 <div class="form-group">
                                     <label>Trạng thái</label>
                                     <div class="checkbox">
                                         <label>
                                             <input type="checkbox" name="groups[<?php echo $index; ?>][is_hot]" value="1" <?php echo $default_hot ? 'checked' : ''; ?>>
                                             Sản phẩm hot
                                         </label>
                                     </div>
                                     <div class="checkbox">
                                         <label>
                                             <input type="checkbox" name="groups[<?php echo $index; ?>][is_new]" value="1" <?php echo $default_new ? 'checked' : ''; ?>>
                                             Sản phẩm mới
                                         </label>
                                     </div>
                                 </div>

                                 <!-- Hidden product IDs -->
                                 <?php foreach ($product_ids as $product_id): ?>
                                     <input type="hidden" name="groups[<?php echo $index; ?>][product_ids][]" value="<?php echo $product_id; ?>">
                                 <?php endforeach; ?>

                                 <!-- Submit Button -->
                                 <div class="form-group">
                                     <button type="submit" class="btn btn-success btn-lg">
                                         <i class="fa fa-save"></i> Cập nhật nhóm này
                                     </button>
                                 </div>
                             </form>
                         </div>

                         <!-- Right Panel - Product List -->
                         <div class="col-md-4">
                             <div class="products-panel">
                                 <h4>Danh sách sản phẩm trong nhóm:</h4>
                                 <div class="products-list">
                                     <?php 
                                     // Hiển thị tối đa 20 sản phẩm đầu tiên
                                     $display_products = array_slice($product_ids, 0, 20);
                                     foreach ($display_products as $product_id): 
                                         $product = getProductById($product_id);
                                         if (!$product) continue;
                                     ?>
                                         <div class="product-card">
                                             <div class="product-id">ID: <?php echo $product['id']; ?></div>
                                             <div class="product-price">Giá: <?php echo number_format($product['original_price']); ?> VND</div>
                                             <div class="product-date">Ngày tạo: <?php echo date('d/m/Y', strtotime($product['created_at'] ?? 'now')); ?></div>
                                         </div>
                                     <?php endforeach; ?>
                                     
                                     <?php if ($product_count > 20): ?>
                                         <div class="product-card">
                                             <div class="product-more">... và <?php echo ($product_count - 20); ?> sản phẩm khác</div>
                                         </div>
                                     <?php endif; ?>
                                 </div>
                             </div>
                         </div>
                     </div>

                     <!-- Separator between groups -->
                     <?php if ($index < count($duplicate_groups) - 1): ?>
                         <hr class="group-separator">
                     <?php endif; ?>

                 <?php endforeach; ?>

                 <!-- Pagination -->
                 <?php if ($duplicate_data['total_pages'] > 1): ?>
                     <div class="pagination-section">
                         <nav>
                             <ul class="pagination">
                                 <?php if ($duplicate_data['current_page'] > 1): ?>
                                     <li>
                                         <a href="?search=<?php echo urlencode($search); ?>&page=<?php echo $duplicate_data['current_page'] - 1; ?>">
                                             <i class="fa fa-chevron-left"></i> Trước
                                         </a>
                                     </li>
                                 <?php endif; ?>
                                 
                                 <?php for ($i = 1; $i <= $duplicate_data['total_pages']; $i++): ?>
                                     <li class="<?php echo $i == $duplicate_data['current_page'] ? 'active' : ''; ?>">
                                         <a href="?search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                     </li>
                                 <?php endfor; ?>
                                 
                                 <?php if ($duplicate_data['current_page'] < $duplicate_data['total_pages']): ?>
                                     <li>
                                         <a href="?search=<?php echo urlencode($search); ?>&page=<?php echo $duplicate_data['current_page'] + 1; ?>">
                                             Sau <i class="fa fa-chevron-right"></i>
                                         </a>
                                     </li>
                                 <?php endif; ?>
                             </ul>
                         </nav>
                     </div>
                 <?php endif; ?>

            <?php else: ?>
                <div class="no-results">
                    <i class="fa fa-info-circle"></i>
                    <?php if (!empty($search)): ?>
                        Không tìm thấy nhóm sản phẩm trùng tên nào với từ khóa "<?php echo htmlspecialchars($search); ?>"
                    <?php else: ?>
                        Không có nhóm sản phẩm trùng tên nào
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script src="bulk_edit.js"></script>
</body>
</html>
