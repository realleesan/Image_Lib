<?php
// Simple .env loader function
function loadEnv($path) {
    if (!file_exists($path)) {
        die('⚠️ .env file not found! Please create .env file in the root directory.');
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments and invalid lines
        if (strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        
        // Remove quotes if present
        if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
            (substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
            $value = substr($value, 1, -1);
        }
        
        $_ENV[$key] = $value;
    }
}

// Helper function to get environment variable with default value
function env($key, $default = null) {
    return $_ENV[$key] ?? $default;
}

// Load environment variables from .env file
loadEnv(__DIR__ . '/../.env');

// Database configuration from environment variables
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'thu66548_dbnew'));
define('DB_USER', env('DB_USER', 'thu66548_dbnew'));
define('DB_PASS', env('DB_PASS', '21042005nhat'));

// Common functions
function getCategories() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPopularCategories($limit = 8) {
    global $pdo;
    $limit = (int)$limit;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE is_popular = 1 ORDER BY name ASC LIMIT {$limit}");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getFeaturedProducts($limit = 8, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE is_hot = 1 ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalFeaturedProducts() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM products WHERE is_hot = 1");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getNewProducts($limit = 8, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE is_new = 1 ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalNewProducts() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM products WHERE is_new = 1");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getAllProducts($limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $stmt = $pdo->prepare("SELECT * FROM products ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalProducts() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM products");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getProductById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getCategoryBySlug($slug) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getCategoryById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProductsByCategory($category_id, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $stmt = $pdo->prepare("
        SELECT p.* FROM products p 
        JOIN product_categories pc ON p.id = pc.product_id 
        WHERE pc.category_id = ? 
        ORDER BY p.id DESC 
        LIMIT {$limit} OFFSET {$offset}
    ");
    $stmt->execute([$category_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductCategories($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.* FROM categories c 
        JOIN product_categories pc ON c.id = pc.category_id 
        WHERE pc.product_id = ? 
        ORDER BY c.name ASC
    ");
    $stmt->execute([$product_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Tags functions
function getAllTags() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM tags ORDER BY name ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductTags($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT t.* FROM tags t 
        JOIN product_tags pt ON t.id = pt.tag_id 
        WHERE pt.product_id = ? 
        ORDER BY t.name ASC
    ");
    $stmt->execute([$product_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTagById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM tags WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getTagBySlug($slug) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM tags WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createOrGetTag($name) {
    global $pdo;
    $slug = createSlug($name);
    
    // Check if tag already exists
    $stmt = $pdo->prepare("SELECT * FROM tags WHERE slug = ?");
    $stmt->execute([$slug]);
    $existing_tag = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_tag) {
        return $existing_tag;
    }
    
    // Create new tag
    $stmt = $pdo->prepare("INSERT INTO tags (name, slug) VALUES (?, ?)");
    $stmt->execute([$name, $slug]);
    $tag_id = $pdo->lastInsertId();
    
    return getTagById($tag_id);
}

function addTagsToProduct($product_id, $tag_names) {
    global $pdo;
    
    if (empty($tag_names)) {
        return;
    }
    
    // Convert string to array if needed
    if (is_string($tag_names)) {
        $tag_names = array_filter(array_map('trim', explode(',', $tag_names)));
    }
    
    foreach ($tag_names as $tag_name) {
        $tag_name = trim($tag_name);
        if (empty($tag_name)) continue;
        
        $tag = createOrGetTag($tag_name);
        
        // Check if product-tag relationship already exists
        $stmt = $pdo->prepare("SELECT id FROM product_tags WHERE product_id = ? AND tag_id = ?");
        $stmt->execute([$product_id, $tag['id']]);
        
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO product_tags (product_id, tag_id) VALUES (?, ?)");
            $stmt->execute([$product_id, $tag['id']]);
        }
    }
}

function removeAllProductTags($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM product_tags WHERE product_id = ?");
    $stmt->execute([$product_id]);
}

function getProductsByTag($tag_id, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $stmt = $pdo->prepare("
        SELECT p.* FROM products p 
        JOIN product_tags pt ON p.id = pt.product_id 
        WHERE pt.tag_id = ? 
        ORDER BY p.id DESC 
        LIMIT {$limit} OFFSET {$offset}
    ");
    $stmt->execute([$tag_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function searchProductsByTags($query, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $searchTerm = '%' . $query . '%';
    
    // Kiểm tra xem query có phải là số (ID) không
    $isNumericQuery = is_numeric($query);
    
    if ($isNumericQuery) {
        // Nếu query là số, tìm kiếm chính xác theo ID
        $stmt = $pdo->prepare("
            SELECT DISTINCT p.* FROM products p 
            LEFT JOIN product_tags pt ON p.id = pt.product_id 
            LEFT JOIN tags t ON pt.tag_id = t.id 
            LEFT JOIN product_categories pc ON p.id = pc.product_id 
            LEFT JOIN categories c ON pc.category_id = c.id 
            WHERE p.id = ? 
               OR p.title LIKE ? 
               OR p.description LIKE ? 
               OR p.slug LIKE ? 
               OR t.name LIKE ? 
               OR c.name LIKE ? 
               OR c.slug LIKE ?
            ORDER BY p.id DESC 
            LIMIT {$limit} OFFSET {$offset}
        ");
        $stmt->execute([$query, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    } else {
        // Tìm kiếm toàn diện: title, description, slug, tags, categories
        $stmt = $pdo->prepare("
            SELECT DISTINCT p.* FROM products p 
            LEFT JOIN product_tags pt ON p.id = pt.product_id 
            LEFT JOIN tags t ON pt.tag_id = t.id 
            LEFT JOIN product_categories pc ON p.id = pc.product_id 
            LEFT JOIN categories c ON pc.category_id = c.id 
            WHERE p.title LIKE ? 
               OR p.description LIKE ? 
               OR p.slug LIKE ? 
               OR t.name LIKE ? 
               OR c.name LIKE ? 
               OR c.slug LIKE ?
            ORDER BY p.id DESC 
            LIMIT {$limit} OFFSET {$offset}
        ");
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Helper function to create slug
function createSlug($string, $existing_slug = null) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9\s-]/', '', $string);
    $string = preg_replace('/[\s-]+/', '-', $string);
    $string = trim($string, '-');
    
    // Nếu có slug hiện tại và nó khác với slug mới, giữ nguyên slug cũ
    if ($existing_slug && $existing_slug !== $string) {
        return $existing_slug;
    }
    
    return $string;
}

// Helper function to create unique slug
function createUniqueSlug($string, $exclude_id = null) {
    global $pdo;
    
    $base_slug = createSlug($string);
    $slug = $base_slug;
    $counter = 1;
    
    // Kiểm tra xem slug đã tồn tại chưa
    $sql = "SELECT id FROM products WHERE slug = ?";
    $params = [$slug];
    
    if ($exclude_id) {
        $sql .= " AND id != ?";
        $params[] = $exclude_id;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Nếu slug đã tồn tại, thêm số vào cuối
    while ($stmt->fetch()) {
        $slug = $base_slug . '-' . $counter;
        $counter++;
        
        $sql = "SELECT id FROM products WHERE slug = ?";
        $params = [$slug];
        
        if ($exclude_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }
    
    return $slug;
}

function getRelatedProducts($product_id, $limit = 4) {
    global $pdo;
    $limit = (int)$limit;
    $stmt = $pdo->prepare("
        SELECT DISTINCT p.* FROM products p 
        JOIN product_categories pc1 ON p.id = pc1.product_id 
        JOIN product_categories pc2 ON pc1.category_id = pc2.category_id 
        WHERE pc2.product_id = ? AND p.id != ? 
        ORDER BY p.id DESC 
        LIMIT {$limit}
    ");
    $stmt->execute([$product_id, $product_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function searchProducts($query, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE title LIKE ? OR description LIKE ? ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}");
    $searchTerm = '%' . $query . '%';
    $stmt->execute([$searchTerm, $searchTerm]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getOrderDetails($order_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function updateOrderReceipt($order_id, $receipt_image_url) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE orders SET payment_image = ?, status = 'pending' WHERE id = ?");
    return $stmt->execute([$receipt_image_url, $order_id]);
}

function updateOrderStatus($order_id, $status) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    return $stmt->execute([$status, $order_id]);
}

function getOrderWithDetails($order_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT o.*, p.title as product_title, p.image as product_image, p.download_link, u.name as user_name, u.email as user_email
        FROM orders o 
        JOIN products p ON o.product_id = p.id 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function sendOrderStatusEmail($order_id, $status) {
    $order = getOrderWithDetails($order_id);
    if (!$order) {
        error_log("Order #{$order_id} not found");
        return false;
    }
    
    // Check if customer email exists
    if (empty($order['customer_email'])) {
        error_log("No customer email found for order #{$order_id}. Customer data: " . json_encode([
            'customer_name' => $order['customer_name'],
            'customer_email' => $order['customer_email'],
            'user_name' => $order['user_name'] ?? 'N/A',
            'user_email' => $order['user_email'] ?? 'N/A'
        ]));
        return false;
    }
    
    $status_labels = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'paid' => 'Đã thanh toán',
        'shipping' => 'Đang vận chuyển',
        'cancelled' => 'Đã hủy'
    ];
    
    $customer_name = $order['customer_name'] ?: 'Khách hàng';
    
    $subject = "Cập nhật trạng thái đơn hàng #{$order_id}";
    $message = "Xin chào {$customer_name},\n\n";
    $message .= "Đơn hàng #{$order_id} của bạn đã được cập nhật trạng thái thành: {$status_labels[$status]}\n\n";
    
    if ($status === 'paid' && $order['type'] === 'file') {
        $message .= "Cảm ơn bạn đã thanh toán. ";
        
        if (!empty($order['download_link'])) {
            $message .= "Bạn có thể tải file gốc tại link sau:\n";
            $message .= $order['download_link'] . "\n\n";
            $message .= "Lưu ý: Link này có thời hạn sử dụng. Vui lòng tải xuống sớm nhất có thể.\n\n";
        } else {
            $message .= "Chúng tôi sẽ gửi link tải file gốc cho bạn trong thời gian sớm nhất.\n\n";
            error_log("Download link is empty for order #{$order_id}, product: {$order['product_title']}");
        }
    }
    
    $message .= "Cảm ơn bạn đã mua hàng tại Thư Viện Tranh!\n";
    $message .= "Nếu có thắc mắc, vui lòng liên hệ: thuvientranh.com@gmail.com";
    
    $result = sendEmail($order['customer_email'], $subject, $message);
    
    if (!$result) {
        error_log("Failed to send email for order #{$order_id} to {$order['customer_email']}");
    }
    
    return $result;
}

function sendEmail($to, $subject, $message) {
    require_once __DIR__ . '/../lib/src/PHPMailer.php';
    require_once __DIR__ . '/../lib/src/SMTP.php';
    require_once __DIR__ . '/../lib/src/Exception.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->SMTPDebug = 0; // Disable debug for production
        $mail->Host = env('MAIL_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth = true;
        $mail->Username = env('MAIL_USER');
        $mail->Password = env('MAIL_PASS');
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = env('MAIL_PORT', 587);
        $mail->CharSet = 'UTF-8';
        
        $mail->setFrom(env('MAIL_FROM_EMAIL', 'noreply@thuvientranh.com'), env('MAIL_FROM_NAME', 'Thư Viện Tranh'));
        $mail->addAddress($to);
        
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        return $mail->send();
    } catch (PHPMailer\PHPMailer\Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirectTo($url) {
    header("Location: $url");
    exit();
}

function formatPrice($price) {
    return number_format($price, 0, ',', '.') . ' VND';
}

function getDisplayPrice($product) {
    // Get materials that are shown in dropdown
    $materials = getMaterialsWithPrices();
    
    if (empty($materials)) {
        return '70.000 - 120.000 VND/m²';
    }
    
    // Find min and max prices from dropdown materials only
    $prices = array_column($materials, 'price_per_sqm');
    $min_price = min($prices);
    $max_price = max($prices);
    
    return number_format($min_price, 0, ',', '.') . ' - ' . number_format($max_price, 0, ',', '.') . ' VND/m²';
}

function getMaterialsWithPrices() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE price_per_sqm > 0 AND show_in_dropdown = 1 ORDER BY name ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getMaterialPriceRange() {
    $materials = getMaterialsWithPrices();
    
    if (empty($materials)) {
        return ['min' => 70000, 'max' => 120000];
    }
    
    $prices = array_column($materials, 'price_per_sqm');
    return [
        'min' => min($prices),
        'max' => max($prices)
    ];
}

function getMaterialsForHomepage() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE show_on_homepage = 1 ORDER BY name ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getMaterials() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM materials ORDER BY name ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getMaterialsWithPagination($limit = 12, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $stmt = $pdo->prepare("SELECT * FROM materials ORDER BY name ASC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalMaterials() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM materials");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getMaterialById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getMaterialBySlug($slug) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

///
function getMaterialImages($material_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM material_images WHERE material_id = ? ORDER BY sort_order ASC, id ASC");
    $stmt->execute([$material_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getVideos($limit = null, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    if ($limit) {
        $stmt = $pdo->prepare("SELECT * FROM videos ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}");
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM videos ORDER BY id DESC");
        $stmt->execute();
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getVideosForHomepage() {
    global $pdo;
    
    // CHỈ lấy video được đánh dấu hiển thị trang chủ (giống getMaterialsForHomepage)
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE show_on_homepage = 1 ORDER BY id DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalVideos() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM videos");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getCartCount() {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return 0;
    }
    
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['quantity'];
    }
    return $total;
}

function getGalleryImages() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM gallery_images ORDER BY id DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Function để xử lý đường dẫn assets
function asset($path) {
    // Loại bỏ dấu / ở đầu nếu có
    $path = ltrim($path, '/');

    // Nếu đường dẫn bắt đầu bằng http hoặc https, trả về nguyên bản
    if (strpos($path, 'https://') === 0 || strpos($path, 'https://') === 0) {
        return $path;
    }

    // Nếu đường dẫn bắt đầu bằng //, trả về nguyên bản
    if (strpos($path, '//') === 0) {
        return $path;
    }

    // Trả về đường dẫn với thư mục project
    return '/' . $path; // ✅ ĐÃ SỬA
}

// Function để xử lý đường dẫn hình ảnh từ database
function imageUrl($image_path) {
    // Nếu đường dẫn rỗng hoặc null, trả về chuỗi rỗng
    if (empty($image_path)) {
        return '';
    }

    // Nếu đường dẫn bắt đầu bằng http hoặc https, trả về nguyên bản
    if (strpos($image_path, 'https://') === 0 || strpos($image_path, 'http://') === 0) {
        return $image_path;
    }

    // Nếu đường dẫn bắt đầu bằng //, trả về nguyên bản
    if (strpos($image_path, '//') === 0) {
        return $image_path;
    }

    // Loại bỏ dấu / ở đầu nếu có
    $image_path = ltrim($image_path, '/');

    // Nếu đường dẫn bắt đầu bằng assets/, thêm / đầu
    if (strpos($image_path, 'assets/') === 0) {
        return '/' . $image_path;
    }

    // Nếu đường dẫn bắt đầu bằng uploads/, thêm / đầu
    if (strpos($image_path, 'uploads/') === 0) {
        return '/' . $image_path;
    }

    // Kiểm tra xem file có tồn tại không với đường dẫn tương đối
    if (file_exists($image_path)) {
        return '/' . $image_path;
    }

    // Kiểm tra với đường dẫn tuyệt đối
    $absolute_path = __DIR__ . '/../' . $image_path;
    if (file_exists($absolute_path)) {
        return '/' . $image_path;
    }

    // Trả về đường dẫn tuyệt đối cho assets/images
    return '/assets/images/' . $image_path;
}

// Function mới để xử lý đường dẫn ảnh một cách chính xác hơn
function getImageUrl($image_path) {
    // Nếu đường dẫn rỗng hoặc null, trả về chuỗi rỗng
    if (empty($image_path)) {
        return '';
    }

    // Nếu đường dẫn bắt đầu bằng http hoặc https, trả về nguyên bản
    if (strpos($image_path, 'https://') === 0 || strpos($image_path, 'http://') === 0) {
        return $image_path;
    }

    // Nếu đường dẫn bắt đầu bằng //, trả về nguyên bản
    if (strpos($image_path, '//') === 0) {
        return $image_path;
    }

    // Loại bỏ dấu / ở đầu nếu có
    $image_path = ltrim($image_path, '/');

    // Nếu đường dẫn bắt đầu bằng assets/, thêm / đầu
    if (strpos($image_path, 'assets/') === 0) {
        return '/' . $image_path;
    }

    // Nếu đường dẫn bắt đầu bằng uploads/, thêm / đầu
    if (strpos($image_path, 'uploads/') === 0) {
        return '/' . $image_path;
    }

    // Trả về đường dẫn tuyệt đối cho assets/images
    return '/assets/images/' . $image_path;
}

// SEO Functions
function getSEOData($page_type, $data = null) {
    $base_url = ''; // ✅ ĐÃ SỬA (bỏ '/thuvientranhweb')
    $default = [
        'title' => 'Thư Viện Tranh - Tranh tường, Decal dán tường chất lượng cao',
        'description' => 'Chuyên cung cấp tranh tường, decal dán tường, in ấn chất lượng cao. Hơn 1000+ mẫu tranh đa dạng, giao hàng toàn quốc.',
        'keywords' => 'tranh tường, decal dán tường, in tranh, tranh phong cảnh, tranh quán cafe, thư viện tranh',
        'image' => '/assets/images/logo.png', // ✅ ĐÃ SỬA
        'url' => 'https://' . $_SERVER['HTTP_HOST'] . '/' // ✅ ĐÃ SỬA
    ];

    switch($page_type) {
        case 'product':
            if (!$data) return $default;
            return [
                'title' => $data['title'] . ' - Tranh tường chất lượng cao | Thư Viện Tranh',
                'description' => !empty($data['description']) ? substr(strip_tags($data['description']), 0, 160) . '...' : 'Tranh tường ' . $data['title'] . ' chất lượng cao, in ấn sắc nét, giao hàng toàn quốc.',
                'keywords' => 'tranh tường, ' . $data['title'] . ', decal, in ấn, tranh đẹp, thư viện tranh',
                'image' => imageUrl($data['image']),
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . '/tranh/' . $data['id'] // ✅ ĐÃ SỬA
            ];

        case 'category':
            if (!$data) return $default;
            return [
                'title' => 'Tranh ' . $data['name'] . ' đẹp, chất lượng cao - Thư Viện Tranh',
                'description' => 'Bộ sưu tập tranh ' . $data['name'] . ' với nhiều mẫu mã đa dạng, chất lượng cao, in ấn sắc nét, giao hàng nhanh chóng toàn quốc.',
                'keywords' => 'tranh ' . $data['name'] . ', tranh tường ' . $data['name'] . ', decal ' . $data['name'] . ', in ấn',
                'image' => imageUrl($data['image']),
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . '/danh-muc/' . $data['slug'] // ✅ ĐÃ SỬA
            ];

        case 'collections_hot':
            return [
                'title' => 'Mẫu tranh Hot nhất - Tranh tường được yêu thích | Thư Viện Tranh',
                'description' => 'Khám phá những mẫu tranh tường hot nhất, được khách hàng yêu thích và đặt mua nhiều nhất. Chất lượng cao, giá tốt.',
                'keywords' => 'tranh hot, tranh bán chạy, tranh yêu thích, tranh tường hot nhất',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . '/san-pham-hot' // ✅ ĐÃ SỬA
            ];

        case 'collections_new':
            return [
                'title' => 'Mẫu tranh mới cập nhật - Tranh tường xu hướng | Thư Viện Tranh',
                'description' => 'Cập nhật liên tục những mẫu tranh tường mới nhất, theo xu hướng hiện đại. Nhiều chủ đề đa dạng.',
                'keywords' => 'tranh mới, tranh xu hướng, tranh cập nhật, tranh hiện đại',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . '/san-pham-moi' // ✅ ĐÃ SỬA
            ];

        case 'all_products':
            return [
                'title' => 'Tất cả sản phẩm - Kho tranh tường khổng lồ | Thư Viện Tranh',
                'description' => 'Khám phá kho tàng tranh tường khổng lồ với hơn 1000+ mẫu tranh đa dạng chủ đề. Chất lượng cao, giá cả hợp lý.',
                'keywords' => 'tất cả tranh, kho tranh, tranh tường đa dạng, many tranh',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . '/tat-ca-san-pham' // ✅ ĐÃ SỬA
            ];

        case 'categories_page':
            return [
                'title' => 'Tất cả chủ đề tranh - Danh mục tranh tường | Thư Viện Tranh',
                'description' => 'Khám phá tất cả chủ đề tranh tường: rừng rậm, thiên nhiên, grafiti, quán cafe, và nhiều chủ đề khác.',
                'keywords' => 'chủ đề tranh, danh mục tranh, phân loại tranh tường',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . '/danh-muc' // ✅ ĐÃ SỬA
            ];

        case 'hot_categories_page':
            return [
                'title' => 'Các chủ đề đang thịnh hành - Danh mục tranh tường hot | Thư Viện Tranh',
                'description' => 'Khám phá các chủ đề tranh tường đang thịnh hành, được yêu thích nhất. Nhiều mẫu tranh hot, chất lượng cao.',
                'keywords' => 'chủ đề thịnh hành, danh mục hot, tranh tường thịnh hành, chủ đề yêu thích',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . '/danh-muc-hot' // ✅ ĐÃ SỬA
            ];

        default:
            return $default;
    }
}

function renderSEOTags($seo_data) {
    echo '<title>' . htmlspecialchars($seo_data['title']) . '</title>' . "\n    ";
    echo '<meta name="description" content="' . htmlspecialchars($seo_data['description']) . '">' . "\n    ";
    echo '<meta name="keywords" content="' . htmlspecialchars($seo_data['keywords']) . '">' . "\n    ";

    // Open Graph tags for Facebook/Zalo sharing
    echo '<meta property="og:title" content="' . htmlspecialchars($seo_data['title']) . '">' . "\n    ";
    echo '<meta property="og:description" content="' . htmlspecialchars($seo_data['description']) . '">' . "\n    ";
    echo '<meta property="og:image" content="' . htmlspecialchars($seo_data['image']) . '">' . "\n    ";
    echo '<meta property="og:url" content="' . htmlspecialchars($seo_data['url']) . '">' . "\n    ";
    echo '<meta property="og:type" content="website">' . "\n    ";

    // Twitter Card
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n    ";
    echo '<meta name="twitter:title" content="' . htmlspecialchars($seo_data['title']) . '">' . "\n    ";
    echo '<meta name="twitter:description" content="' . htmlspecialchars($seo_data['description']) . '">' . "\n    ";
    echo '<meta name="twitter:image" content="' . htmlspecialchars($seo_data['image']) . '">' . "\n    ";
}

function renderProductStructuredData($product) {
    $structured_data = [
        "@context" => "https://schema.org/",
        "@type" => "Product",
        "name" => $product['title'],
        "image" => imageUrl($product['image']),
        "description" => !empty($product['description']) ? strip_tags($product['description']) : $product['title'],
        "sku" => "TLT-" . $product['id'],
        "offers" => [
            "@type" => "Offer",
            "url" => 'https://' . $_SERVER['HTTP_HOST'] . '/tranh/' . $product['id'], // ✅ ĐÃ SỬA
            "priceCurrency" => "VND",
            "price" => $product['price'],
            "availability" => "https://schema.org/InStock",
            "seller" => [
                "@type" => "Organization",
                "name" => "Thư Viện Tranh"
            ]
        ]
    ];

    echo '<script type="application/ld+json">' . "\n";
    echo json_encode($structured_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
    echo '</script>' . "\n";
}

// Additional SEO cases
function getSEODataExtended($page_type, $data = null, $extra = null) {
    $base_url = ''; // ✅ ĐÃ SỬA
    $default = getSEOData('default');

    
    switch($page_type) {
        case 'search':
            $query = $data ?? '';
            $total_results = $extra ?? 0;
            if (empty($query)) {
                return [
                    'title' => 'Tìm kiếm sản phẩm - Thư Viện Tranh',
                    'description' => 'Tìm kiếm tranh tường, decal dán tường và các sản phẩm trang trí theo từ khóa. Hơn 1000+ mẫu tranh đa dạng.',
                    'keywords' => 'tìm kiếm tranh, tìm kiếm sản phẩm, tranh tường, decal',
                    'image' => $default['image'],
                    'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/tim-kiem'
                ];
            } else {
                return [
                    'title' => "Kết quả tìm kiếm cho \"{$query}\" - Thư Viện Tranh",
                    'description' => "Tìm thấy {$total_results} sản phẩm cho từ khóa \"{$query}\". Tranh tường, decal dán tường chất lượng cao.",
                    'keywords' => $query . ', tranh tường, tìm kiếm tranh, decal',
                    'image' => $default['image'],
                    'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/tim-kiem?query=' . urlencode($query)
                ];
            }
            
        case 'materials':
            return [
                'title' => 'Chất liệu in tranh - Decal, Canvas, Bạt | Thư Viện Tranh',
                'description' => 'Khám phá các chất liệu in tranh chất lượng cao: Decal, Canvas, Bạt, Vải lụa. In tranh trên mọi chất liệu theo yêu cầu.',
                'keywords' => 'chất liệu in tranh, decal, canvas, bạt, vải lụa, in tranh',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/vat-lieu'
            ];
            
        case 'material_detail':
            if (!$data) return $default;
            return [
                'title' => "Chất liệu {$data['name']} - In tranh chất lượng cao | Thư Viện Tranh",
                'description' => "Tìm hiểu về chất liệu {$data['name']} để in tranh. Ưu điểm, đặc tính và ứng dụng trong trang trí nội thất.",
                'keywords' => $data['name'] . ', chất liệu in tranh, in tranh ' . $data['name'],
                'image' => imageUrl($data['image']),
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/vat-lieu?slug=' . $data['slug']
            ];
            
        case 'videos':
            return [
                'title' => 'Video hướng dẫn - Cách treo tranh, pha keo, thi công | Thư Viện Tranh',
                'description' => 'Xem video hướng dẫn cách treo tranh canvas, pha keo dán tường, thi công tranh tường chuyên nghiệp từ Thư Viện Tranh.',
                'keywords' => 'video hướng dẫn, treo tranh, pha keo, dán tường, thi công tranh',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/video'
            ];
            
        case 'gallery':
            return [
                'title' => 'Hình ảnh thực tế - Tranh tường, Canvas đã thi công | Thư Viện Tranh',
                'description' => 'Thư viện hình ảnh thực tế các công trình tranh tường, tranh canvas đã thi công. Xem chất lượng sản phẩm thực tế.',
                'keywords' => 'hình ảnh thực tế, tranh tường thực tế, công trình thi công, portfolio',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/thu-vien-anh'
            ];
            
        case 'contact':
            return [
                'title' => 'Liên hệ - Tư vấn tranh tường, báo giá | Thư Viện Tranh',
                'description' => 'Liên hệ Thư Viện Tranh để được tư vấn, báo giá tranh tường, decal dán tường. Hotline: 0934493670. Địa chỉ: V7- The Vesta- P. Phú Lương- TP. Hà Nội.',
                'keywords' => 'liên hệ, tư vấn tranh tường, báo giá, hotline, địa chỉ',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/lien-he'
            ];
            
        case 'error_404':
            return [
                'title' => 'Không tìm thấy trang - 404 | Thư Viện Tranh',
                'description' => 'Trang bạn tìm kiếm không tồn tại. Khám phá hơn 1000+ mẫu tranh tường đẹp tại Thư Viện Tranh.',
                'keywords' => '404, không tìm thấy, tranh tường, sản phẩm',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/404'
            ];
            
        case 'error_500':
            return [
                'title' => 'Lỗi máy chủ - 500 | Thư Viện Tranh',
                'description' => 'Website đang gặp sự cố tạm thời. Vui lòng thử lại sau. Cảm ơn bạn đã quan tâm đến Thư Viện Tranh.',
                'keywords' => '500, lỗi máy chủ, sự cố, bảo trì',
                'image' => $default['image'],
                'url' => 'https://' . $_SERVER['HTTP_HOST'] . $base_url . '/500'
            ];
            
        default:
            return $default;
    }
}

// Error logging function
function logError($message, $type = 'ERROR') {
    $log_dir = 'logs';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $url = $_SERVER['REQUEST_URI'] ?? 'unknown';
    
    $log_entry = "[{$timestamp}] [{$type}] IP: {$ip} | URL: {$url} | {$message}" . PHP_EOL;
    $log_entry .= "User-Agent: {$user_agent}" . PHP_EOL . "---" . PHP_EOL;
    
    file_put_contents($log_dir . '/error.log', $log_entry, FILE_APPEND | LOCK_EX);
}

// Activity logging function
function logActivity($message, $type = 'INFO') {
    $log_dir = 'logs';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_id = $_SESSION['user_id'] ?? 'guest';
    
    $log_entry = "[{$timestamp}] [{$type}] User: {$user_id} | IP: {$ip} | {$message}" . PHP_EOL;
    
    file_put_contents($log_dir . '/activity.log', $log_entry, FILE_APPEND | LOCK_EX);
}

// Database performance - Add indexes
function addDatabaseIndexes() {
    global $pdo;
    
    try {
        // Check if indexes already exist before adding
        $indexes = [
            "ALTER TABLE products ADD INDEX IF NOT EXISTS idx_title (title)",
            "ALTER TABLE products ADD INDEX IF NOT EXISTS idx_is_hot (is_hot)",
            "ALTER TABLE products ADD INDEX IF NOT EXISTS idx_is_new (is_new)",
            "ALTER TABLE products ADD INDEX IF NOT EXISTS idx_created_at (created_at)",
            "ALTER TABLE product_categories ADD INDEX IF NOT EXISTS idx_category (category_id)",
            "ALTER TABLE product_categories ADD INDEX IF NOT EXISTS idx_product (product_id)",
            "ALTER TABLE categories ADD INDEX IF NOT EXISTS idx_slug (slug)",
            "ALTER TABLE categories ADD INDEX IF NOT EXISTS idx_is_popular (is_popular)",
            "ALTER TABLE orders ADD INDEX IF NOT EXISTS idx_user (user_id)",
            "ALTER TABLE orders ADD INDEX IF NOT EXISTS idx_status (status)",
            "ALTER TABLE materials ADD INDEX IF NOT EXISTS idx_slug (slug)"
        ];
        
        foreach ($indexes as $sql) {
            $pdo->exec($sql);
        }
        
        logActivity("Database indexes added successfully", "SYSTEM");
    } catch (PDOException $e) {
        logError("Failed to add database indexes: " . $e->getMessage(), "DATABASE");
    }
}

// Call this function once to add indexes (comment out after first run)
// addDatabaseIndexes();

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "Database connection failed: " . $e->getMessage();
}

function getTotalRevenue() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(total_price) as total FROM orders WHERE status = 'paid'");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

function getMonthlyRevenue() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(total_price) as total FROM orders WHERE status = 'paid' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

function getWeeklyRevenue() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(total_price) as total FROM orders WHERE status = 'paid' AND created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

function getConfirmedRevenue() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(total_price) as total FROM orders WHERE status = 'confirmed'");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

function getRevenueByStatus() {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT 
            status,
            COUNT(*) as order_count,
            SUM(total_price) as total_revenue
        FROM orders 
        WHERE status IN ('paid', 'confirmed', 'shipping')
        GROUP BY status
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRevenueByMonth($year = null) {
    global $pdo;
    $year = $year ?? date('Y');
    $stmt = $pdo->prepare("
        SELECT 
            MONTH(created_at) as month,
            SUM(total_price) as total_revenue,
            COUNT(*) as order_count
        FROM orders 
        WHERE status = 'paid' AND YEAR(created_at) = ?
        GROUP BY MONTH(created_at)
        ORDER BY month ASC
    ");
    $stmt->execute([$year]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTopSellingProducts($limit = 10) {
    global $pdo;
    $limit = (int)$limit; // Ensure it's an integer for security
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.title,
            p.image,
            COUNT(o.id) as order_count,
            SUM(o.total_price) as total_revenue
        FROM orders o
        JOIN products p ON o.product_id = p.id
        WHERE o.status = 'paid'
        GROUP BY p.id, p.title, p.image
        ORDER BY total_revenue DESC
        LIMIT {$limit}
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRevenueGrowth($days = 30) {
    global $pdo;
    $days = (int)$days; // Ensure it's an integer for security
    $stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) as date,
            SUM(total_price) as daily_revenue,
            COUNT(*) as order_count
        FROM orders 
        WHERE status = 'paid' 
        AND created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL {$days} DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Product Images Functions
function getProductImages($product_id, $limit = null) {
    global $pdo;
    $sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC";
    if ($limit) {
        $sql .= " LIMIT " . (int)$limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductImagesCount($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM product_images WHERE product_id = ?");
    $stmt->execute([$product_id]);
    return $stmt->fetchColumn();
}

function addProductImage($product_id, $image_url, $alt_text = '', $sort_order = 0) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_url, alt_text, sort_order) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$product_id, $image_url, $alt_text, $sort_order]);
}

function updateProductImage($image_id, $image_url, $alt_text = '', $sort_order = 0) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE product_images SET image_url = ?, alt_text = ?, sort_order = ? WHERE id = ?");
    return $stmt->execute([$image_url, $alt_text, $sort_order, $image_id]);
}

function deleteProductImage($image_id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM product_images WHERE id = ?");
    return $stmt->execute([$image_id]);
}

function deleteAllProductImages($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
    return $stmt->execute([$product_id]);
}

// Menu management functions
function getMenuItems($position = null) {
    global $pdo;
    
    $sql = "SELECT * FROM menu_items WHERE is_active = 1";
    $params = [];
    
    if ($position) {
        $sql .= " AND position = ?";
        $params[] = $position;
    }
    
    $sql .= " ORDER BY sort_order ASC, id ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getHeaderMenuItems() {
    return getMenuItems('header');
}

function getFooterMenuItems() {
    return getMenuItems('footer');
}

function getAllMenuItems() {
    return getMenuItems();
}

function getMenuItemsByPosition($position) {
    return getMenuItems($position);
}
?> 