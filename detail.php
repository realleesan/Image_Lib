<?php
session_start();
require_once 'includes/config.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header("Location: /tat-ca-san-pham");
    exit();
}

// Get product details
$product = getProductById($product_id);

if (!$product) {
    header("Location: /tat-ca-san-pham");
    exit();
}

// Get product categories
$productCategories = getProductCategories($product_id);

// Get product tags
$productTags = getProductTags($product_id);

// Get related products based on shared categories
$relatedProducts = getRelatedProducts($product_id, 4);

// Get product additional images
$productImages = getProductImages($product_id);
$productImagesCount = count($productImages);

// Set SEO data for this product
$seo_data = getSEOData('product', $product);

// Include header
include('includes/header.php');

// Render structured data for SEO
renderProductStructuredData($product);
?>

    <link rel="stylesheet" href="<?php echo asset('assets/css/detail.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset('assets/css/tags.css'); ?>">
			<script>
				// Pass materials data to JavaScript
				window.materialsData = <?php echo json_encode(getMaterialsWithPrices()); ?>;
			</script>
			<script src="<?php echo asset('assets/js/detail.js'); ?>"></script>


<div class="container">
	<div class="row">
		<div class="col-md-6">
			<div class="product-gallery">
				<div class="main-image-container">
					<div class="main-image">
						<img src="<?php echo imageUrl($product['image']); ?>" 
						     alt="<?php echo htmlspecialchars($product['title']); ?> - Tranh tường chất lượng cao"
						     id="mainProductImage"
						     width="500" height="500">
					</div>
					
					<?php if (!empty($productImages)): ?>
					<!-- Navigation arrows -->
					<button class="gallery-nav gallery-prev" onclick="changeImage(-1)">
						<i class="fa fa-chevron-left"></i>
					</button>
					<button class="gallery-nav gallery-next" onclick="changeImage(1)">
						<i class="fa fa-chevron-right"></i>
					</button>
					<?php endif; ?>
				</div>
				
				<?php if (!empty($productImages)): ?>
				<!-- Thumbnails -->
				<div class="thumbnails-container">
					<div class="thumbnail-item active" onclick="showImage(0)">
						<img src="<?php echo imageUrl($product['image']); ?>" 
						     alt="<?php echo htmlspecialchars($product['title']); ?>">
					</div>
					<?php foreach ($productImages as $index => $image): ?>
					<div class="thumbnail-item" onclick="showImage(<?php echo $index + 1; ?>)">
						<img src="<?php echo imageUrl($image['image_url']); ?>" 
						     alt="<?php echo htmlspecialchars($image['alt_text'] ?: $product['title']); ?>">
					</div>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="col-md-6">
			<div class="product-info">
				<h1><?php echo htmlspecialchars($product['title']); ?></h1>
				
				<div class="product-options">
					<h4>Chọn tùy chọn mua hàng:</h4>
					<div class="purchase-options">
						<div class="option-card selected" id="printOption" onclick="selectOption('print')" data-base-price="0">
							<div class="option-header">
								<h4>Đặt in tranh</h4>
								<span class="price" id="printPrice"><?php echo getDisplayPrice($product); ?></span>
							</div>
							<div class="option-details">
								<ul>
									<li>✓ Đặt in lựa chọn chất liệu:</li>
									<li style="margin-left: 20px;">
										<select id="materialSelect" class="form-control" style="width: 200px; display: inline-block; margin-left: 10px;" onchange="updatePrice()">
											<option value="">Chọn chất liệu...</option>
											<?php 
											$materials = getMaterialsWithPrices();
											foreach ($materials as $material): 
											?>
												<option value="<?php echo $material['id']; ?>" data-price="<?php echo $material['price_per_sqm']; ?>">
													<?php echo htmlspecialchars($material['name']); ?> - <?php echo number_format($material['price_per_sqm'], 0, ',', '.'); ?> VND/m²
												</option>
											<?php endforeach; ?>
										</select>
									</li>
									<li>✓ Kích thước tùy chỉnh</li>
									<li>✓ Giao hàng tận nơi</li>
								</ul>
							</div>
						</div>
						<div class="option-card" id="fileOption" onclick="selectOption('file')" data-base-price="<?php echo $product['original_price'] ?: 50000; ?>">
							<div class="option-header">
								<h4>Mua file gốc</h4>
								<span class="price"><?php echo formatPrice($product['original_price'] ?: 50000); ?></span>
							</div>
							<div class="option-details">
								<ul>
									<li>✓ File gốc chất lượng cao</li>
									<li>✓ Sử dụng cho mục đích cá nhân</li>
									<li>✓ Tải xuống ngay lập tức</li>
								</ul>
							</div>
						</div>
					</div>
				</div>
				
				<div class="btn-container">
					<button type="button" class="btn btn-primary" id="purchaseButton" onclick="openPurchaseModal()">Tư vấn đặt in</button>
				</div>

				<div class="product-specs">
					<h4>Thông tin sản phẩm:</h4>
					<ul>
						<li><strong>Mã sản phẩm:</strong> <?php echo htmlspecialchars($product['id']); ?></li>
						
						<!-- Product Categories -->
						<?php if (!empty($productCategories)): ?>
						<li><strong>Chủ đề:</strong> 
							<div class="category-tags-inline">
								<?php foreach ($productCategories as $category): ?>
									<a href="/danh-muc/<?php echo $category['slug']; ?>" class="category-tag-small">
										<?php echo htmlspecialchars($category['name']); ?>
									</a>
								<?php endforeach; ?>
							</div>
						</li>
						<?php endif; ?>
						
						<!-- Product Tags -->
						<?php if (!empty($productTags)): ?>
						<li><strong>Tags:</strong> 
							<div class="tag-tags-inline">
								<?php foreach ($productTags as $tag): ?>
									<a href="/tim-kiem?query=<?php echo urlencode($tag['name']); ?>" class="tag-tag-small tag-link">
										<?php echo htmlspecialchars($tag['name']); ?>
									</a>
								<?php endforeach; ?>
							</div>
						</li>
						<?php endif; ?>
						
						<!-- Product Status -->
						<?php if ($product['is_hot'] || $product['is_new']): ?>
						<li><strong>Trạng thái:</strong> 
							<?php if ($product['is_hot']): ?>
								<span class="badge badge-danger">Hot</span>
							<?php endif; ?>
							<?php if ($product['is_new']): ?>
								<span class="badge badge-success">Mới</span>
							<?php endif; ?>
						</li>
						<?php endif; ?>
						
						<li><strong>Ngày tạo:</strong> <?php echo date('d/m/Y', strtotime($product['created_at'])); ?></li>
						
						<!-- Original File -->
						<?php if (!empty($product['download_link'])): ?>
						<li><strong>File gốc:</strong> Có sẵn</li>
						<?php endif; ?>
						
						<!-- Product Description -->
						<?php if (!empty($product['description'])): ?>
						<li><strong>Mô tả:</strong> 
							<div class="product-description-wrapper">
								<div class="product-description-inline" id="productDescription">
									<?php echo nl2br(htmlspecialchars($product['description'])); ?>
								</div>
								<button type="button" class="btn-toggle-description" id="toggleDescription" onclick="toggleDescription()">
									<span class="toggle-text">Xem thêm</span>
									<i class="fa fa-chevron-down toggle-icon"></i>
								</button>
							</div>
						</li>
						<?php endif; ?>
					</ul>
				</div>
			</div>
		</div>
	</div>
</div>





<?php if (!empty($relatedProducts)): ?>
<div class="related-products mt-5">
	<h2 class="section-title">Sản phẩm liên quan</h2>
	<div class="masonry-container">
		<?php foreach ($relatedProducts as $related): ?>
			<div class="masonry-item">
				<a href="/tranh/<?php echo $related['id']; ?>">
					<img src="<?php echo imageUrl($related['image']); ?>" 
					     alt="<?php echo htmlspecialchars($related['title']); ?> - Tranh tường liên quan">
				</a>
				<h4><a href="/tranh/<?php echo $related['id']; ?>"><?php echo htmlspecialchars($related['title']); ?></a></h4>
				<p class="price"><?php echo getDisplayPrice($related); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
</div>
<?php else: ?>
<div class="related-products mt-5">
	<h2 class="section-title">Sản phẩm liên quan</h2>
	<div class="no-related-products">
		<div class="no-products-message">
			<i class="fa fa-search"></i>
			<p>Không tìm thấy sản phẩm liên quan</p>
			<small>Hiện tại chưa có sản phẩm nào khác trong cùng chủ đề này</small>
		</div>
	</div>
</div>
<?php endif; ?>

<!-- Purchase Modal -->
<div class="modal fade" id="purchaseModal" tabindex="-1" role="dialog" aria-labelledby="purchaseModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="purchaseModalLabel">Xác nhận mua hàng</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<div class="col-md-8">
						<div class="product-info-summary">
							<h6><strong>Tên sản phẩm:</strong></h6>
							<p id="modalProductTitle"><?php echo htmlspecialchars($product['title']); ?></p>
							
							<h6><strong>Mã sản phẩm:</strong></h6>
							<p><?php echo htmlspecialchars($product['id']); ?></p>
							
							<h6><strong>Loại mua:</strong></h6>
							<p id="purchaseTypeText">Đặt in tranh</p>
							
							<div id="materialInfo" style="display: none;">
								<h6><strong>Chất liệu:</strong></h6>
								<p id="selectedMaterialName"></p>
							</div>
							
							<h6><strong>Giá:</strong></h6>
							<p id="purchasePrice"></p>
							
							<h6><strong>Tổng cộng:</strong></h6>
							<p><strong id="totalPrice"></strong></p>
						</div>
					</div>
					
					<div class="col-md-4">
						<div class="copy-info-section">
							<button type="button" class="btn btn-info btn-sm" onclick="copyProductInfo()">
								<i class="fa fa-copy"></i> Copy thông tin
							</button>
							<small class="text-muted d-block mt-2">
								<i class="fa fa-info-circle"></i> Bấm copy thông tin trước khi qua Zalo/Facebook để tiện gửi hơn
							</small>
						</div>
					</div>
				</div>
				
				<div class="action-buttons">
					<div id="printButtons" style="display: none;">
						<div class="row">
							<div class="col-md-4">
								<button type="button" class="btn-call-now btn-call-now-2 btn-call-now-3" onclick="consultZalo()">
									<i class="fa"><img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/zaloicon.png?1735524264839" alt="hotline" /></i>
									<span>0946525984</span>
								</button>
							</div>
							<div class="col-md-4">
								<button type="button" class="btn-call-now btn-call-now-2" onclick="consultFacebook()">
									<i class="fa"><img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/mess-icon.png?1735524264839" alt="hotline" width="42"/></i>
									<span>Messenger</span>
								</button>
							</div>
							<div class="col-md-4">
								<button type="button" class="btn btn-success btn-block" onclick="addToCart()">
									<i class="fa fa-shopping-cart"></i> Thêm vào giỏ hàng
								</button>
							</div>
						</div>
						
						<div class="cart-button-section">
							<small class="text-muted d-block mt-2">
								<i class="fa fa-info-circle"></i> Nút "Thêm vào giỏ hàng" yêu cầu đăng nhập để mua nhiều sản phẩm hoặc kết hợp với file gốc
							</small>
						</div>
					</div>
					
												<div id="fileButtons" style="display: none;">
								<button type="button" class="btn btn-success" onclick="buyNow()">Mua ngay</button>
								<button type="button" class="btn btn-success" onclick="addToCart()">Thêm vào giỏ hàng</button>
								
								<div class="cart-button-section">
									<small class="text-muted d-block mt-2">
										<i class="fa fa-info-circle"></i> Nút "Thêm vào giỏ hàng" yêu cầu đăng nhập để mua nhiều sản phẩm hoặc kết hợp với sản phẩm đặt in
									</small>
								</div>
							</div>
				</div>
				
				<form action="/them-vao-gio" method="POST" id="purchaseForm" style="display: none;">
					<input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">
					<input type="hidden" name="purchase_type" id="purchaseType" value="print">
					<div class="form-group" id="quantityGroup" style="display: none;">
						<label for="quantity">Số lượng:</label>
						<input type="number" id="quantity" name="quantity" class="form-control" value="1" min="1" onchange="updateTotalPrice()">
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<?php include('includes/footer.php'); ?> 

<script src="<?php echo asset('assets/js/detail.js'); ?>"></script> 
