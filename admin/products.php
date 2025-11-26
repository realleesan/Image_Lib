<?php
session_start();
// Start output buffering to allow safe redirects even if included files output whitespace
ob_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

$message = '';
$error = '';

// Get message from URL parameter
if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
}

// Get error from URL parameter
if (isset($_GET['error'])) {
    $error = urldecode($_GET['error']);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_product'])) {
        $title = sanitizeInput($_POST['title']);
        $slug = createUniqueSlug($title);
        $description = sanitizeInput($_POST['description']);
        $original_price = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : 0;
        $is_hot = isset($_POST['is_hot']) ? 1 : 0;
        $is_new = isset($_POST['is_new']) ? 1 : 0;
        $download_link = sanitizeInput($_POST['download_link']);
        $category_ids = $_POST['categories'] ?? [];
        $tags_input = sanitizeInput($_POST['tags'] ?? '');
        
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/products/';
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = $slug . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = 'assets/images/products/' . $file_name;
            }
        }
        
        // Handle additional images upload
        $additional_images = [];
        if (isset($_FILES['additional_images']) && is_array($_FILES['additional_images']['name'])) {
            $upload_dir = '../assets/images/products/';
            foreach ($_FILES['additional_images']['name'] as $key => $name) {
                if ($_FILES['additional_images']['error'][$key] === UPLOAD_ERR_OK) {
                    $file_extension = pathinfo($name, PATHINFO_EXTENSION);
                    $file_name = $slug . '_additional_' . time() . '_' . $key . '.' . $file_extension;
                    $upload_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['additional_images']['tmp_name'][$key], $upload_path)) {
                        $additional_images[] = 'assets/images/products/' . $file_name;
                    }
                }
            }
        }
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO products (title, slug, description, image, original_price, is_hot, is_new, download_link) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$title, $slug, $description, $image, $original_price, $is_hot, $is_new, $download_link]);
            $product_id = $pdo->lastInsertId();
            
            // Add categories
            foreach ($category_ids as $category_id) {
                $stmt = $pdo->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
                $stmt->execute([$product_id, $category_id]);
            }
            
            // Add tags
            if (!empty($tags_input)) {
                addTagsToProduct($product_id, $tags_input);
            }
            
            // Add additional images
            foreach ($additional_images as $image_url) {
                addProductImage($product_id, $image_url, '', 0);
            }
            
            $pdo->commit();
            $message = "Thêm sản phẩm thành công!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Lỗi: " . $e->getMessage();
        }
    } elseif (isset($_POST['update_product'])) {
        $product_id = (int)$_POST['product_id'];
        $title = sanitizeInput($_POST['title']);
        $slug = createUniqueSlug($title, $product_id);
        $description = sanitizeInput($_POST['description']);
        $original_price = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : 0;
        $is_hot = isset($_POST['is_hot']) ? 1 : 0;
        $is_new = isset($_POST['is_new']) ? 1 : 0;
        $download_link = sanitizeInput($_POST['download_link']);
        $category_ids = $_POST['categories'] ?? [];
        $tags_input = sanitizeInput($_POST['tags'] ?? '');
        
        // Handle image upload
        $image = $_POST['current_image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/products/';
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = $slug . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = 'assets/images/products/' . $file_name;
            }
        }
        
        // Handle additional images upload
        $additional_images = [];
        if (isset($_FILES['additional_images']) && is_array($_FILES['additional_images']['name'])) {
            $upload_dir = '../assets/images/products/';
            foreach ($_FILES['additional_images']['name'] as $key => $name) {
                if ($_FILES['additional_images']['error'][$key] === UPLOAD_ERR_OK) {
                    $file_extension = pathinfo($name, PATHINFO_EXTENSION);
                    $file_name = $slug . '_additional_' . time() . '_' . $key . '.' . $file_extension;
                    $upload_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['additional_images']['tmp_name'][$key], $upload_path)) {
                        $additional_images[] = 'assets/images/products/' . $file_name;
                    }
                }
            }
        }
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                UPDATE products SET title = ?, slug = ?, description = ?, image = ?, 
                original_price = ?, is_hot = ?, is_new = ?, download_link = ? WHERE id = ?
            ");
            $stmt->execute([$title, $slug, $description, $image, $original_price, $is_hot, $is_new, $download_link, $product_id]);
            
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
            
            // Add additional images
            foreach ($additional_images as $image_url) {
                addProductImage($product_id, $image_url, '', 0);
            }
            
            $pdo->commit();
            $message = "Cập nhật sản phẩm thành công!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Lỗi: " . $e->getMessage();
        }
    } elseif (isset($_POST['delete_product'])) {
        $product_id = (int)$_POST['product_id'];
        
        try {
            $pdo->beginTransaction();
            
            // Delete product tags
            $stmt = $pdo->prepare("DELETE FROM product_tags WHERE product_id = ?");
            $stmt->execute([$product_id]);
            
            // Delete product categories
            $stmt = $pdo->prepare("DELETE FROM product_categories WHERE product_id = ?");
            $stmt->execute([$product_id]);
            
            // Delete product
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            
            $pdo->commit();
            $message = "Xóa sản phẩm thành công!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Lỗi: " . $e->getMessage();
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $product_ids = $_POST['selected_products'] ?? [];
        
        if (!empty($product_ids)) {
            try {
                $pdo->beginTransaction();
                
                foreach ($product_ids as $product_id) {
                    $product_id = (int)$product_id;
                    
                    // Delete product tags
                    $stmt = $pdo->prepare("DELETE FROM product_tags WHERE product_id = ?");
                    $stmt->execute([$product_id]);
                    
                    // Delete product categories
                    $stmt = $pdo->prepare("DELETE FROM product_categories WHERE product_id = ?");
                    $stmt->execute([$product_id]);
                    
                    // Delete product
                    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                    $stmt->execute([$product_id]);
                }
                
                $pdo->commit();
                $message = "Xóa " . count($product_ids) . " sản phẩm thành công!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Lỗi: " . $e->getMessage();
            }
        } else {
            $error = "Vui lòng chọn ít nhất một sản phẩm để xóa!";
        }
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : '';
$tag_filters = isset($_GET['tags']) ? $_GET['tags'] : [];
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$price_min = isset($_GET['price_min']) ? (float)$_GET['price_min'] : '';
$price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : '';

// Get products with pagination and filters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Build WHERE clause for filtering
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "p.title LIKE ?";
    $params[] = '%' . $search . '%';
}

if (!empty($category_filter)) {
    $where_conditions[] = "EXISTS (SELECT 1 FROM product_categories pc WHERE pc.product_id = p.id AND pc.category_id = ?)";
    $params[] = $category_filter;
}

if (!empty($tag_filters)) {
    $tag_placeholders = str_repeat('?,', count($tag_filters) - 1) . '?';
    $where_conditions[] = "EXISTS (SELECT 1 FROM product_tags pt WHERE pt.product_id = p.id AND pt.tag_id IN ($tag_placeholders))";
    $params = array_merge($params, $tag_filters);
}

if (!empty($status_filter)) {
    if ($status_filter === 'hot') {
        $where_conditions[] = "p.is_hot = 1";
    } elseif ($status_filter === 'new') {
        $where_conditions[] = "p.is_new = 1";
    } elseif ($status_filter === 'both') {
        $where_conditions[] = "(p.is_hot = 1 AND p.is_new = 1)";
    }
}

if (!empty($price_min)) {
    $where_conditions[] = "p.price >= ?";
    $params[] = $price_min;
}

if (!empty($price_max)) {
    $where_conditions[] = "p.price <= ?";
    $params[] = $price_max;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get filtered products
$stmt = $pdo->prepare("
    SELECT p.*, 
           GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as categories,
           GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') as tags
    FROM products p 
    LEFT JOIN product_categories pc ON p.id = pc.product_id 
    LEFT JOIN categories c ON pc.category_id = c.id 
    LEFT JOIN product_tags pt ON p.id = pt.product_id 
    LEFT JOIN tags t ON pt.tag_id = t.id 
    {$where_clause}
    GROUP BY p.id 
    ORDER BY p.id DESC 
    LIMIT {$per_page} OFFSET {$offset}
");
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination with filters
$count_params = $params;
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT p.id) as total 
    FROM products p 
    LEFT JOIN product_categories pc ON p.id = pc.product_id 
    LEFT JOIN product_tags pt ON p.id = pt.product_id 
    {$where_clause}
");
$stmt->execute($count_params);
$total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$total_pages = ceil($total_products / $per_page);

// Get categories for filter dropdown
$categories = getCategories();

// Get tags for filter dropdown
$tags = getAllTags();



// Get product for edit
$edit_product = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    $edit_product = getProductById($product_id);
    if ($edit_product) {
        $edit_product['categories'] = getProductCategories($product_id);
        $edit_product['tags'] = getProductTags($product_id);
    }
}

// Helper function createSlug is already defined in config.php
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sản phẩm - Admin</title>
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
        .product-image {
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
        .badge-hot {
            background: #dc3545;
            color: white;
        }
        .badge-new {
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
        .additional-images-info {
            margin-top: 5px;
            padding: 3px 6px;
            background: #f8f9fa;
            border-radius: 3px;
            border: 1px solid #e9ecef;
        }
        .additional-images-info small {
            color: #17a2b8;
            font-weight: 500;
        }
        .view-images-btn {
            margin-top: 3px;
            font-size: 10px;
            padding: 2px 6px;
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
        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .filter-section h4 {
            margin-top: 0;
            color: #495057;
        }
        .filter-row {
            margin-bottom: 15px;
        }
        .filter-row:last-child {
            margin-bottom: 0;
        }
        .price-range {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .price-range input {
            width: 120px;
        }
        .table th {
            background-color: #f8f9fa;
            border-top: none;
        }
        .categories-tags-cell {
            max-width: 250px;
            word-wrap: break-word;
        }
        .status-cell {
            text-align: center;
        }
        .price-cell {
            text-align: right;
        }
        .table td {
            vertical-align: top;
            padding: 8px;
        }
        .table th {
            padding: 10px 8px;
        }
        .product-image {
            max-width: 80px;
            max-height: 80px;
        }
        .badge {
            font-size: 10px;
            padding: 2px 6px;
        }
        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .filter-section h4 {
            margin-top: 0;
            color: #495057;
        }
        .filter-row {
            margin-bottom: 15px;
        }
        .filter-row:last-child {
            margin-bottom: 0;
        }
        .price-range {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .price-range input {
            width: 120px;
        }
        

    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fa fa-cube"></i> Quản lý sản phẩm</h1>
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
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <i class="fa fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <i class="fa fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($edit_product): ?>
            <!-- Edit Product Form -->
            <a href="products.php" class="back-btn"><i class="fa fa-arrow-left"></i> Quay lại danh sách</a>
            
            <div class="content-card">
                <h3><i class="fa fa-edit"></i> Chỉnh sửa sản phẩm</h3>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                    <input type="hidden" name="current_image" value="<?php echo $edit_product['image']; ?>">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="title">Tên sản phẩm *</label>
                                <input type="text" name="title" id="title" class="form-control" 
                                       value="<?php echo htmlspecialchars($edit_product['title']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Mô tả</label>
                                <textarea name="description" id="description" class="form-control" rows="4"><?php echo htmlspecialchars($edit_product['description']); ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="original_price">Giá file gốc (VND)</label>
                                                                        <input type="number" name="original_price" id="original_price" class="form-control" 
                                       value="<?php echo $edit_product['original_price']; ?>" min="0" step="1">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="download_link">Link tải xuống</label>
                                        <input type="url" name="download_link" id="download_link" class="form-control" 
                                               value="<?php echo htmlspecialchars($edit_product['download_link']); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Danh mục</label>
                                <div class="row">
                                    <?php foreach ($categories as $category): ?>
                                        <div class="col-md-4">
                                            <label>
                                                <input type="checkbox" name="categories[]" value="<?php echo $category['id']; ?>"
                                                       <?php echo in_array($category['id'], array_column($edit_product['categories'], 'id')) ? 'checked' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="tags">Tags (phân cách bằng dấu phẩy)</label>
                                <input type="text" name="tags" id="tags" class="form-control" 
                                       value="<?php echo htmlspecialchars(implode(', ', array_column($edit_product['tags'], 'name'))); ?>" 
                                       placeholder="Ví dụ: cô gái, châu phi, ảnh, tranh cô gái">
                                <small class="text-muted">Nhập các tags phân cách bằng dấu phẩy để hỗ trợ SEO tốt hơn</small>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="image">Hình ảnh</label>
                                <?php if ($edit_product['image']): ?>
                                    <img src="../<?php echo $edit_product['image']; ?>" class="product-image" style="display: block; margin-bottom: 10px;">
                                <?php endif; ?>
                                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                            </div>
                            
                            <div class="form-group">
                                <label for="additional_images">Hình ảnh bổ sung</label>
                                <input type="file" name="additional_images[]" id="additional_images" class="form-control" accept="image/*" multiple>
                                <small class="text-muted">Có thể chọn nhiều hình ảnh. Những hình ảnh này sẽ hiển thị trong phần "Hình ảnh bổ sung" trên trang chi tiết sản phẩm.</small>
                                
                                <?php 
                                $product_images = getProductImages($edit_product['id']);
                                if (!empty($product_images)): ?>
                                <div class="current-additional-images" style="margin-top: 15px;">
                                    <h5>Hình ảnh bổ sung hiện tại:</h5>
                                    <div class="row">
                                        <?php foreach ($product_images as $image): ?>
                                        <div class="col-md-3 col-sm-4 col-xs-6" style="margin-bottom: 15px;">
                                            <div class="image-item" style="position: relative; border: 1px solid #ddd; border-radius: 4px; padding: 5px;">
                                                <img src="../<?php echo $image['image_url']; ?>" style="width: 100%; height: 80px; object-fit: cover; border-radius: 2px;">
                                                <button type="button" class="btn btn-danger btn-sm" style="position: absolute; top: 2px; right: 2px; padding: 2px 6px; font-size: 10px;" 
                                                        onclick="deleteProductImage(<?php echo $image['id']; ?>)">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="is_hot" value="1" <?php echo $edit_product['is_hot'] ? 'checked' : ''; ?>>
                                    Sản phẩm hot
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="is_new" value="1" <?php echo $edit_product['is_new'] ? 'checked' : ''; ?>>
                                    Sản phẩm mới
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="update_product" class="btn btn-primary">
                            <i class="fa fa-save"></i> Cập nhật sản phẩm
                        </button>
                        <a href="products.php" class="btn btn-default">Hủy</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Products List -->
            <div class="content-card">
                <div class="row">
                    <div class="col-md-8">
                        <h3><i class="fa fa-list"></i> Danh sách sản phẩm (<?php echo $total_products; ?> sản phẩm)</h3>
                        <?php 
                        // Calculate total additional images
                        $total_additional_images = 0;
                        foreach ($products as $product) {
                            $additional_images = getProductImages($product['id']);
                            $total_additional_images += count($additional_images);
                        }
                        if ($total_additional_images > 0): ?>
                            <small class="text-muted">
                                <i class="fa fa-images"></i> Tổng cộng <?php echo $total_additional_images; ?> ảnh bổ sung
                            </small>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-default"><i class="fa fa-dashboard"></i> Dashboard</a>
                    <a href="bulk_upload.php" class="btn btn-warning"><i class="fa fa-upload"></i> Đăng ảnh hàng loạt</a>
                    <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> Thêm sản phẩm</a>
                    
                    <a href="bulk_edit_products.php" class="btn btn-info">
                        <i class="fa fa-edit"></i> Sửa hàng loạt
                    </a>
                </div>

                <!-- Filter Section -->
                <div class="filter-section">
                    <h4><i class="fa fa-filter"></i> Bộ lọc tìm kiếm</h4>
                    <form method="GET" class="form-horizontal">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="filter-row">
                                    <label class="control-label col-sm-3">Tìm kiếm:</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="search" class="form-control" 
                                               placeholder="Tìm theo tên sản phẩm..." 
                                               value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                </div>
                                
                                <div class="filter-row">
                                    <label class="control-label col-sm-3">Danh mục:</label>
                                    <div class="col-sm-9">
                                        <select name="category" class="form-control">
                                            <option value="">-- Danh mục --</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['id']; ?>" 
                                                        <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="filter-row">
                                    <label class="control-label col-sm-3">Tags:</label>
                                    <div class="col-sm-9">
                                        <div class="tags-checkbox-container" style="max-height: 150px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 4px; background: white;">
                                            <?php foreach ($tags as $tag): ?>
                                                <label style="display: block; margin-bottom: 5px;">
                                                    <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>" 
                                                           <?php echo in_array($tag['id'], $tag_filters) ? 'checked' : ''; ?>>
                                                    <?php echo htmlspecialchars($tag['name']); ?>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <small class="text-muted">Chọn nhiều tags để lọc (sản phẩm phải có ít nhất một tag được chọn)</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="filter-row">
                                    <label class="control-label col-sm-3">Trạng thái:</label>
                                    <div class="col-sm-9">
                                        <select name="status" class="form-control">
                                            <option value="">-- Trạng thái --</option>
                                            <option value="hot" <?php echo $status_filter === 'hot' ? 'selected' : ''; ?>>Hot</option>
                                            <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>New</option>
                                            <option value="both" <?php echo $status_filter === 'both' ? 'selected' : ''; ?>>Hot & New</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="filter-row">
                                    <label class="control-label col-sm-3">Khoảng giá:</label>
                                    <div class="col-sm-9">
                                        <div class="price-range">
                                                                            <input type="number" name="price_min" class="form-control"
                                       placeholder="Từ" value="<?php echo $price_min; ?>" min="0" step="1">
                                            <span>-</span>
                                                                                          <input type="number" name="price_max" class="form-control" 
                                                     placeholder="Đến" value="<?php echo $price_max; ?>" min="0" step="1">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="filter-row">
                                    <div class="col-sm-offset-3 col-sm-9">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fa fa-search"></i> Lọc
                                        </button>
                                        <a href="products.php" class="btn btn-default">
                                            <i class="fa fa-times"></i> Xóa bộ lọc
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Bulk Actions -->
                <div class="bulk-actions" id="bulk-actions">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Đã chọn <span id="selected-count">0</span> sản phẩm</strong>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" name="bulk_delete" class="btn btn-danger" form="bulk-delete-form"
                                    onclick="return confirm('Bạn có chắc muốn xóa các sản phẩm đã chọn?');">
                                <i class="fa fa-trash"></i> Xóa đã chọn
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                    <!-- Add Product Form -->
                    <div class="content-card">
                        <h3><i class="fa fa-plus"></i> Thêm sản phẩm mới</h3>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="title">Tên sản phẩm *</label>
                                        <input type="text" name="title" id="title" class="form-control" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="description">Mô tả</label>
                                        <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="original_price">Giá file gốc (VND)</label>
                                                <input type="number" name="original_price" id="original_price" class="form-control" min="0" step="1">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="download_link">Link tải xuống</label>
                                                <input type="url" name="download_link" id="download_link" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Danh mục</label>
                                        <div class="row">
                                            <?php foreach ($categories as $category): ?>
                                                <div class="col-md-4">
                                                    <label>
                                                        <input type="checkbox" name="categories[]" value="<?php echo $category['id']; ?>">
                                                        <?php echo htmlspecialchars($category['name']); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="tags">Tags (phân cách bằng dấu phẩy)</label>
                                        <input type="text" name="tags" id="tags" class="form-control" 
                                               placeholder="Ví dụ: cô gái, châu phi, ảnh, tranh cô gái">
                                        <small class="text-muted">Nhập các tags phân cách bằng dấu phẩy để hỗ trợ SEO tốt hơn</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="image">Hình ảnh *</label>
                                        <input type="file" name="image" id="image" class="form-control" accept="image/*" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="additional_images">Hình ảnh bổ sung</label>
                                        <input type="file" name="additional_images[]" id="additional_images" class="form-control" accept="image/*" multiple>
                                        <small class="text-muted">Có thể chọn nhiều hình ảnh. Những hình ảnh này sẽ hiển thị trong phần "Hình ảnh bổ sung" trên trang chi tiết sản phẩm.</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>
                                            <input type="checkbox" name="is_hot" value="1">
                                            Sản phẩm hot
                                        </label>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>
                                            <input type="checkbox" name="is_new" value="1">
                                            Sản phẩm mới
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="add_product" class="btn btn-success">
                                    <i class="fa fa-plus"></i> Thêm sản phẩm
                                </button>
                                <a href="products.php" class="btn btn-default">Hủy</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Products Table -->
                    <?php if (empty($products)): ?>
                        <p class="text-muted">Không có sản phẩm nào.</p>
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
                                        <th>Hình ảnh <small class="text-muted">(chính + bổ sung)</small></th>
                                        <th>Tên sản phẩm</th>
                                        <th>Giá file gốc</th>
                                        <th>Danh mục & Tags</th>
                                        <th>Trạng thái</th>
                                        <th>Ngày tạo</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td class="checkbox-column">
                                                <input type="checkbox" name="selected_products[]" 
                                                       value="<?php echo $product['id']; ?>" 
                                                       class="product-checkbox">
                                            </td>
                                            <td><?php echo $product['id']; ?></td>
                                            <td>
                                                <?php if ($product['image']): ?>
                                                    <img src="../<?php echo $product['image']; ?>" class="product-image">
                                                <?php else: ?>
                                                    <span class="text-muted">Không có ảnh</span>
                                                <?php endif; ?>
                                                
                                                <?php 
                                                // Get additional images count
                                                $additional_images = getProductImages($product['id']);
                                                $additional_count = count($additional_images);
                                                if ($additional_count > 0): ?>
                                                    <div class="additional-images-info">
                                                        <small>
                                                            <i class="fa fa-images"></i> 
                                                            <?php echo $additional_count; ?> ảnh bổ sung
                                                        </small>
                                                        <br>
                                                        <button type="button" class="btn btn-xs btn-info view-images-btn" 
                                                                onclick="showAdditionalImages(<?php echo $product['id']; ?>, <?php echo htmlspecialchars(json_encode($additional_images)); ?>)">
                                                            <i class="fa fa-eye"></i> Xem
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($product['title']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($product['slug']); ?></small>
                                                <?php if ($product['description']): ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 50)) . (strlen($product['description']) > 50 ? '...' : ''); ?></small>
                                                <?php endif; ?>
                                                <?php if ($product['download_link']): ?>
                                                    <br>
                                                    <a href="<?php echo htmlspecialchars($product['download_link']); ?>" target="_blank" class="btn btn-xs btn-info">
                                                        <i class="fa fa-download"></i> Link tải
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                            <td class="price-cell">
                                                <div><strong>File gốc:</strong> <?php echo formatPrice($product['original_price']); ?></div>
                                            </td>
                                            <td class="categories-tags-cell">
                                                <?php if ($product['categories']): ?>
                                                    <div><strong>Danh mục:</strong></div>
                                                    <?php 
                                                    $category_names = explode(', ', $product['categories']);
                                                    foreach (array_slice($category_names, 0, 3) as $category_name): ?>
                                                        <span class="badge badge-primary" style="background: #007bff; margin: 1px;"><?php echo htmlspecialchars(trim($category_name)); ?></span>
                                                    <?php endforeach;
                                                    if (count($category_names) > 3): ?>
                                                        <small class="text-muted">+<?php echo count($category_names) - 3; ?> nữa</small>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                
                                                <?php if ($product['tags']): ?>
                                                    <div style="margin-top: 5px;"><strong>Tags:</strong></div>
                                                    <?php 
                                                    $tag_names = explode(', ', $product['tags']);
                                                    foreach (array_slice($tag_names, 0, 4) as $tag_name): ?>
                                                        <span class="badge badge-info" style="background: #17a2b8; margin: 1px;"><?php echo htmlspecialchars(trim($tag_name)); ?></span>
                                                    <?php endforeach;
                                                    if (count($tag_names) > 4): ?>
                                                        <small class="text-muted">+<?php echo count($tag_names) - 4; ?> nữa</small>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                
                                                <?php if (!$product['categories'] && !$product['tags']): ?>
                                                    <span class="text-muted">Không có danh mục/tags</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="status-cell">
                                                <?php if ($product['is_hot']): ?>
                                                    <span class="badge badge-hot">Hot</span>
                                                <?php endif; ?>
                                                <?php if ($product['is_new']): ?>
                                                    <span class="badge badge-new">New</span>
                                                <?php endif; ?>
                                                <?php if (!$product['is_hot'] && !$product['is_new']): ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></td>
                                            <td>
                                                <a href="?action=edit&id=<?php echo $product['id']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fa fa-edit"></i> Sửa
                                                </a>
                                                <form method="POST" style="display: inline;" 
                                                      onsubmit="return confirm('Bạn có chắc muốn xóa sản phẩm này?');">
                                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                    <button type="submit" name="delete_product" class="btn btn-sm btn-danger">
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

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav>
                                <ul class="pagination">
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="<?php echo $i === $page ? 'active' : ''; ?>">
                                            <a href="?page=<?php echo $i; ?><?php 
                                                $params = $_GET;
                                                unset($params['page']);
                                                if (!empty($params)) {
                                                    echo '&' . http_build_query($params);
                                                }
                                            ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal for Additional Images -->
    <div class="modal fade" id="additionalImagesModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title">Ảnh bổ sung - Sản phẩm #<span id="modalProductId"></span></h4>
                </div>
                <div class="modal-body">
                    <div id="additionalImagesContainer" class="row">
                        <!-- Images will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>



    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Select all functionality
            $('#select-all').change(function() {
                $('.product-checkbox').prop('checked', $(this).is(':checked'));
                updateBulkActions();
            });

            // Individual checkbox functionality
            $('.product-checkbox').change(function() {
                updateBulkActions();
                
                // Update select all checkbox
                var totalCheckboxes = $('.product-checkbox').length;
                var checkedCheckboxes = $('.product-checkbox:checked').length;
                
                if (checkedCheckboxes === 0) {
                    $('#select-all').prop('indeterminate', false).prop('checked', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    $('#select-all').prop('indeterminate', false).prop('checked', true);
                } else {
                    $('#select-all').prop('indeterminate', true);
                }
            });

            function updateBulkActions() {
                var selectedCount = $('.product-checkbox:checked').length;
                
                if (selectedCount > 0) {
                    $('#bulk-actions').addClass('show');
                    $('#selected-count').text(selectedCount);
                } else {
                    $('#bulk-actions').removeClass('show');
                }
            }
        });
        
        function showAdditionalImages(productId, images) {
            $('#modalProductId').text(productId);
            const container = $('#additionalImagesContainer');
            container.empty();
            
            if (images && images.length > 0) {
                images.forEach(function(image, index) {
                    const imageHtml = `
                        <div class="col-md-4 col-sm-6" style="margin-bottom: 15px;">
                            <div class="image-item" style="border: 1px solid #ddd; border-radius: 4px; padding: 5px;">
                                <img src="../${image.image_url}" style="width: 100%; height: 150px; object-fit: cover; border-radius: 2px; cursor: pointer;" 
                                     onclick="openImageInNewTab('../${image.image_url}')" 
                                     title="Click để xem ảnh gốc">
                                <div style="margin-top: 5px; text-align: center;">
                                    <small class="text-muted">Ảnh ${index + 1}</small>
                                </div>
                            </div>
                        </div>
                    `;
                    container.append(imageHtml);
                });
            } else {
                container.html('<div class="col-12"><p class="text-muted text-center">Không có ảnh bổ sung</p></div>');
            }
            
            $('#additionalImagesModal').modal('show');
        }
        
        function openImageInNewTab(imageUrl) {
            window.open(imageUrl, '_blank');
        }
        
        function deleteProductImage(imageId) {
            if (confirm('Bạn có chắc chắn muốn xóa hình ảnh này?')) {
                fetch('delete_product_image.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'image_id=' + imageId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove the image element from DOM
                        const imageElement = document.querySelector(`[onclick="deleteProductImage(${imageId})"]`).closest('.col-md-3');
                        imageElement.remove();
                        alert('Đã xóa hình ảnh thành công!');
                    } else {
                        alert('Lỗi: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Có lỗi xảy ra khi xóa hình ảnh');
                });
            }
        }
        

    </script>
</body>
</html> 