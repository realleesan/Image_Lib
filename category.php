<?php
session_start();
require_once 'includes/config.php';
include('includes/header.php');

// Show all categories with pagination - hiển thị 50 chủ đề (5 cột 10 hàng)
$limit = 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get total number of categories for pagination
$stmt_total = $pdo->prepare("SELECT COUNT(*) AS total FROM categories");
$stmt_total->execute();
$total_categories = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];

// Get categories for current page
$stmt = $pdo->prepare("SELECT * FROM categories ORDER BY sort_order ASC, name ASC LIMIT {$limit} OFFSET {$offset}");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_pages = ceil($total_categories / $limit);

// Set SEO data for categories page
$seo_data = getSEOData('categories_page');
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

<div class="container collection-page">	
    <h1>Tất Cả Các Chủ Đề</h1>
    
    <div class="row multi-columns-row list-product">
        <?php foreach($categories as $category): ?>
			<div class="col-md-3 col-sm-4 col-xs-6" style="margin-bottom: 20px;">
				<a href="/danh-muc/<?php echo $category['slug']; ?>">
					<div class="item category-card">
						<img data-src="<?php echo imageUrl($category['image']); ?>" 
						     src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='200'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
						     alt="Chủ đề tranh <?php echo htmlspecialchars($category['name']); ?> - Thư viện tranh"
						     class="lazy"
						     width="300" height="200">
						<h4><a href="/danh-muc/<?php echo $category['slug']; ?>"><?php echo htmlspecialchars($category['name']); ?></a></h4>
					</div>
				</a>
			</div>
		<?php endforeach; ?>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination-container">
        <ul class="pagination-list">
            <?php if ($page > 1): ?>
                <li class="pagination-item">
                    <a href="<?php echo $page > 2 ? 'page-' . ($page - 1) : ''; ?>" class="pagination-link">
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
                    <a href="" class="pagination-link">1</a>
                </li>
                <?php if ($start_page > 2): ?>
                    <li class="pagination-item pagination-ellipsis">...</li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="pagination-item <?php if ($i == $page) echo 'active'; ?>">
                    <a href="<?php echo $i > 1 ? 'page-' . $i : ''; ?>" class="pagination-link">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                    <li class="pagination-item pagination-ellipsis">...</li>
                <?php endif; ?>
                <li class="pagination-item">
                    <a href="page-<?php echo $total_pages; ?>" class="pagination-link">
                        <?php echo $total_pages; ?>
                    </a>
                </li>
            <?php endif; ?>
            
            <?php if ($page < $total_pages): ?>
                <li class="pagination-item">
                    <a href="page-<?php echo $page + 1; ?>" class="pagination-link">
                        Tiếp &raquo;
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>

<style>
    .list-product .item h3 {
        font-size: 16px;
    }
    

</style>

<?php include 'includes/footer.php'; ?> 
