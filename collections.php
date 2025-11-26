<?php
session_start();
require_once 'includes/config.php';

// Get parameters from URL
$slug = isset($_GET['slug']) ? htmlspecialchars($_GET['slug']) : '';
$state = isset($_GET['state']) ? htmlspecialchars($_GET['state']) : '';

// Pagination variables - hiển thị 48 ảnh (4 cột 12 hàng)
$limit = 48;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;



// Determine title and products based on parameters
$title = "Tất cả sản phẩm";
$products = [];
$total_products = 0;

if (!empty($slug)) {
    // Show products by category
    $category = getCategoryBySlug($slug);
    if ($category) {
        $products = getProductsByCategory($category['id'], $limit, $offset);
        
        // Get total products for this category
        $stmt_total = $pdo->prepare("
            SELECT COUNT(DISTINCT p.id) AS total 
            FROM products p 
            JOIN product_categories pc ON p.id = pc.product_id 
            WHERE pc.category_id = ?
        ");
        $stmt_total->execute([$category['id']]);
        $total_products = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
        
        $title = "Chủ đề: " . $category['name'];
    } else {
        // Category not found, redirect to all products
        header("Location: ./tat-ca-san-pham");
        exit();
    }
} elseif (!empty($state)) {
    // Show products by state (hot or new)
    if ($state === 'hot') {
        $products = getFeaturedProducts($limit, $offset);
        $total_products = getTotalFeaturedProducts();
        $title = "Mẫu Hot Nhất";
    } elseif ($state === 'new') {
        $products = getNewProducts($limit, $offset);
        $total_products = getTotalNewProducts();
        $title = "Mẫu Mới Cập Nhật";
    } else {
        // Invalid state, redirect to all products
        header("Location: ./tat-ca-san-pham");
        exit();
    }
} else {
    // Show all products
    $products = getAllProducts($limit, $offset);
    $total_products = getTotalProducts();
    $title = "Tất Cả Sản Phẩm";
}

// Set SEO data based on page type
if (!empty($slug) && isset($category)) {
    $seo_data = getSEOData('category', $category);
} elseif (!empty($state)) {
    if ($state === 'hot') {
        $seo_data = getSEOData('collections_hot');
    } elseif ($state === 'new') {
        $seo_data = getSEOData('collections_new');
    }
} else {
    $seo_data = getSEOData('all_products');
}

// Include header after all redirect logic is done
include 'includes/header.php';

$total_pages = ceil($total_products / $limit);

// Build pagination URL
$pagination_url = '';
if (!empty($slug)) {
    $pagination_url = '/danh-muc/' . urlencode($slug);
} elseif (!empty($state)) {
    if ($state === 'hot') {
        $pagination_url = '/san-pham-hot';
    } elseif ($state === 'new') {
        $pagination_url = '/san-pham-moi';
    }
} else {
    $pagination_url = '/tat-ca-san-pham';
}
?>

<div class="container collection-page">	
	<h1><?php echo $title; ?></h1>
	
	<?php if (!empty($slug) && isset($category) && !empty(trim($category['description']))): ?>
	<div class="category-description">
		<p><?php echo nl2br(htmlspecialchars(trim($category['description']))); ?></p>
	</div>
	<?php endif; ?>
	

	
	<?php if (!empty($products)): ?>
	<div class="masonry-container">
		<?php foreach($products as $product): ?>
			<div class="masonry-item">
				<a href="/tranh/<?php echo $product['id']; ?>">
					<img data-src="<?php echo imageUrl($product['image']); ?>" 
					     src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
					     alt="<?php echo htmlspecialchars($product['title']); ?> - Tranh tường chất lượng cao"
					     class="lazy">
				</a>
				<h4><a href="/tranh/<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['title']); ?></a></h4>
				<p class="price"><?php echo getDisplayPrice($product); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
	<?php else: ?>
	<div class="no-products-section">
		<div class="no-products-message">
			<i class="fa fa-search"></i>
			<p>Không tìm thấy sản phẩm nào</p>
			<small>Hiện tại chưa có sản phẩm nào trong chủ đề này</small>
		</div>
	</div>
	<?php endif; ?>
	
	<?php if ($total_pages > 1): ?>
	<div class="pagination-container">
		<ul class="pagination-list">
			<?php if ($page > 1): ?>
				<li class="pagination-item">
					<a href="<?php echo $pagination_url; ?><?php echo $page > 2 ? '/page-' . ($page - 1) : ''; ?>" class="pagination-link">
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
					<a href="<?php echo $pagination_url; ?>" class="pagination-link">1</a>
				</li>
				<?php if ($start_page > 2): ?>
					<li class="pagination-item pagination-ellipsis">...</li>
				<?php endif; ?>
			<?php endif; ?>
			
			<?php for ($i = $start_page; $i <= $end_page; $i++): ?>
				<li class="pagination-item <?php if ($i == $page) echo 'active'; ?>">
					<a href="<?php echo $pagination_url; ?><?php echo $i > 1 ? '/page-' . $i : ''; ?>" class="pagination-link">
						<?php echo $i; ?>
					</a>
				</li>
			<?php endfor; ?>
			
			<?php if ($end_page < $total_pages): ?>
				<?php if ($end_page < $total_pages - 1): ?>
					<li class="pagination-item pagination-ellipsis">...</li>
				<?php endif; ?>
				<li class="pagination-item">
					<a href="<?php echo $pagination_url; ?>/page-<?php echo $total_pages; ?>" class="pagination-link">
						<?php echo $total_pages; ?>
					</a>
				</li>
			<?php endif; ?>
			
			<?php if ($page < $total_pages): ?>
				<li class="pagination-item">
					<a href="<?php echo $pagination_url; ?>/page-<?php echo $page + 1; ?>" class="pagination-link">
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
	.list-cate ul li a.active {
		color: #007bff;
		font-weight: bold;
	}
	
	/* Category Description - Override all other styles */
	.category-description {
		margin: 5px 0 40px 0 !important;
		padding: 15px !important;
		background: #f8f9fa !important;
		border-left: 4px solid #007bff !important;
		border-radius: 5px !important;
		box-shadow: 0 2px 4px rgba(0,0,0,0.1) !important;
		position: relative !important;
		z-index: 999 !important;
	}
	
	.category-description p {
		margin: 0 !important;
		line-height: 1.6 !important;
		color: #555 !important;
		font-size: 14px !important;
	}
	
	/* Ensure spacing with masonry container */
	.masonry-container {
		margin-top: 20px !important;
	}
	
	/* No products message */
	.no-products-section {
		text-align: center;
		padding: 60px 20px;
		background-color: #f8f9fa;
		border-radius: 8px;
		border: 2px dashed #dee2e6;
		margin: 40px 0;
	}
	
	.no-products-message {
		color: #6c757d;
	}
	
	.no-products-message i {
		font-size: 4em;
		color: #adb5bd;
		margin-bottom: 20px;
		display: block;
	}
	
	.no-products-message p {
		font-size: 1.4em;
		font-weight: 600;
		margin-bottom: 10px;
		color: #495057;
	}
	
	.no-products-message small {
		color: #6c757d;
		font-style: italic;
		font-size: 1em;
	}
	
	/* Mobile responsive */
	@media (max-width: 768px) {
		.category-description {
			margin: 5px 0 30px 0 !important;
			padding: 12px !important;
		}
		
		.category-description p {
			font-size: 13px !important;
		}
	}
	
	@media (max-width: 576px) {
		.category-description {
			margin: 3px 0 25px 0 !important;
			padding: 10px !important;
		}
		
		.category-description p {
			font-size: 12px !important;
		}
	}
</style>

<?php include 'includes/footer.php'; ?> 
