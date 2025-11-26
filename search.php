<?php
session_start();
require_once 'includes/config.php';

// Get search query
$query = isset($_GET['query']) ? trim(htmlspecialchars($_GET['query'])) : '';

// Pagination variables
$limit = 48;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$products = [];
$total_products = 0;

if (!empty($query)) {
    $products = searchProductsByTags($query, $limit, $offset);
    
    // Get total search results including ID, tags, categories, and slugs
    $isNumericQuery = is_numeric($query);
    $searchTerm = '%' . $query . '%';
    
    if ($isNumericQuery) {
        $stmt_total = $pdo->prepare("
            SELECT COUNT(DISTINCT p.id) AS total FROM products p 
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
        ");
        $stmt_total->execute([$query, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    } else {
        $stmt_total = $pdo->prepare("
            SELECT COUNT(DISTINCT p.id) AS total FROM products p 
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
        ");
        $stmt_total->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    $total_products = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
}

$total_pages = ceil($total_products / $limit);

// Set SEO data for search page
$seo_data = getSEODataExtended('search', $query, $total_products);

include 'includes/header.php';
?>

<div class="container">
    <div class="list-cate">
        <ul>
            <?php foreach(getCategories() as $category): ?>
                <li><a href="/danh-muc/<?php echo $category['slug']; ?>"><?php echo $category['name']; ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="container collection-page search-page">	
    <h1>
        <?php if (!empty($query)): ?>
            Kết quả tìm kiếm cho: "<?php echo htmlspecialchars($query); ?>"
            <?php if ($total_products > 0): ?>
                (<?php echo $total_products; ?> kết quả)
            <?php endif; ?>
        <?php else: ?>
            Tìm kiếm sản phẩm
        <?php endif; ?>
    </h1>
    
    <?php if (!empty($query)): ?>
        <?php if (count($products) > 0): ?>
            <div class="masonry-container">
                <?php foreach($products as $product): ?>
                    <div class="masonry-item">
                        <a href="/tranh/<?php echo $product['id']; ?>">
                            <img data-src="<?php echo imageUrl($product['image']); ?>" 
                                 src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                                 alt="<?php echo htmlspecialchars($product['title']); ?> - Kết quả tìm kiếm tranh tường"
                                 class="lazy">
                        </a>
                        <h4><a href="/tranh/<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['title']); ?></a></h4>
                        <p class="price"><?php echo getDisplayPrice($product); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_pages > 1): ?>
            <div class="pagination-container">
                <ul class="pagination-list">
                    <?php if ($page > 1): ?>
                        <li class="pagination-item">
                            <a href="?query=<?php echo urlencode($query); ?>&page=<?php echo $page - 1; ?>" class="pagination-link">
                                &laquo; Trước
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php 
                    // Hiển thị tối đa 7 trang để tránh quá dài
                    $start_page = max(1, $page - 3);
                    $end_page = min($total_pages, $page + 3);
                    
                    if ($start_page > 1): ?>
                        <li class="pagination-item">
                            <a href="?query=<?php echo urlencode($query); ?>&page=1" class="pagination-link">1</a>
                        </li>
                        <?php if ($start_page > 2): ?>
                            <li class="pagination-item pagination-ellipsis">...</li>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <li class="pagination-item <?php if ($i == $page) echo 'active'; ?>">
                            <a href="?query=<?php echo urlencode($query); ?>&page=<?php echo $i; ?>" class="pagination-link">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                            <li class="pagination-item pagination-ellipsis">...</li>
                        <?php endif; ?>
                        <li class="pagination-item">
                            <a href="?query=<?php echo urlencode($query); ?>&page=<?php echo $total_pages; ?>" class="pagination-link">
                                <?php echo $total_pages; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="pagination-item">
                            <a href="?query=<?php echo urlencode($query); ?>&page=<?php echo $page + 1; ?>" class="pagination-link">
                                Tiếp &raquo;
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-results">
                <p>Không tìm thấy sản phẩm nào với từ khóa "<?php echo htmlspecialchars($query); ?>"</p>
                <p>Gợi ý:</p>
                <ul>
                    <li>Kiểm tra lại chính tả</li>
                    <li>Thử sử dụng từ khóa khác</li>
                    <li>Sử dụng từ khóa ngắn gọn hơn</li>
                    <li>Bạn có thể tìm kiếm theo ID sản phẩm (ví dụ: 123)</li>
                    <li>Tìm kiếm theo tên sản phẩm, danh mục hoặc tag</li>
                </ul>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="search-instruction">
            <p>Vui lòng nhập từ khóa để tìm kiếm sản phẩm.</p>
            <p><small>Bạn có thể tìm kiếm theo: tên sản phẩm, ID sản phẩm, danh mục, tag...</small></p>
            <form action="tim-kiem" method="get" style="margin: 20px 0;">
                <div class="input-group" style="max-width: 500px; margin: 0 auto;">
                    <input type="text" class="form-control" placeholder="Nhập từ khóa tìm kiếm hoặc ID sản phẩm..." name="query" maxlength="70" style="height: 45px;">
                    <span class="input-group-btn">
                        <button type="submit" class="btn btn-primary" style="height: 45px;"><i class="fa fa-search"></i> Tìm kiếm</button>
                    </span>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<style>
    .list-product .item h3 {
        font-size: 16px;
    }
    .no-results {
        text-align: center;
        padding: 40px;
        background: #f8f9fa;
        border-radius: 5px;
        margin: 20px 0;
    }
    .no-results ul {
        text-align: left;
        display: inline-block;
        margin-top: 15px;
    }
    .search-instruction {
        text-align: center;
        padding: 40px;
    }

</style>

<?php include 'includes/footer.php'; ?> 
