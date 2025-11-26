<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/header.php';

// Fetch data from database - giới hạn số lượng theo yêu cầu
$trendingCategories = getPopularCategories(10); // Giới hạn 10 mục cho chủ đề thịnh hành
$hotProducts = getFeaturedProducts(20); // Giới hạn 20 mục cho mẫu hot nhất
$newProducts = getNewProducts(20); // Giới hạn 20 mục cho mẫu mới cập nhật
$materials = getMaterialsForHomepage();
$videos = getVideosForHomepage(); // Lấy video được chọn hiển thị trên trang chủ

// Set SEO data for homepage
$seo_data = getSEOData('default');
?>

<!-- Category List Section -->
<div class="list-cate">
    <div class="title">
        <a href="tat-ca-san-pham">KHO DỮ LIỆU LỚN CHO FILE TRANH - IN VÀ VẬN CHUYỂN CUNG CẤP TRÊN TOÀN QUỐC</a>
    </div>
    <ul>
        <?php 
        $categories = getCategories();
        $categoryCount = 0;
        foreach($categories as $category): 
            if ($categoryCount >= 36) break; // Giới hạn tối đa 36 mục danh mục
        ?>
            <li><a href="danh-muc/<?php echo $category['slug']; ?>"><?php echo $category['name']; ?></a></li>
        <?php 
            $categoryCount++;
        endforeach; 
        ?>
    </ul>
    <a href="/danh-muc" class="more more-2">Xem tất cả các chủ đề</a>
</div>

<!-- Trending Categories -->
<div class="list-product list-product-1">
    <div class="title">
        <a href="danh-muc">Các chủ đề đang thịnh hành</a>
    </div>
    <div class="row">
        <?php foreach($trendingCategories as $category): ?>
            <div class="col-sm-3 col-xs-6">
                <div class="item">
                    <a href="danh-muc/<?php echo $category['slug']; ?>">
                        <img data-src="<?php echo imageUrl($category['image']); ?>" 
                             src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='200'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                             alt="Tranh <?php echo htmlspecialchars($category['name']); ?> - Chủ đề đang thịnh hành"
                             class="lazy"
                             width="300" height="200">
                    </a>
                    <h3>
                        <a href="danh-muc/<?php echo $category['slug']; ?>"><?php echo htmlspecialchars($category['name']); ?></a>
                    </h3>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <a href="/danh-muc-hot" class="more">Xem tất cả</a>
</div>

<!-- Hot Products -->
<div class="list-product list-product-2">
    <div class="title">
        <a href="tat-ca-san-pham?state=hot">Mẫu Hot Nhất</a>
    </div>
    <div class="masonry-container">
        <?php foreach($hotProducts as $product): ?>
            <div class="masonry-item">
                <a href="/tranh/<?php echo $product['id']; ?>">
                    <img data-src="<?php echo imageUrl($product['image']); ?>" 
                         src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                         alt="<?php echo htmlspecialchars($product['title']); ?> - Tranh tường hot nhất"
                         class="lazy">
                </a>
                <h4><a href="/tranh/<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['title']); ?></a></h4>
                <p class="price"><?php echo getDisplayPrice($product); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
    <a href="tat-ca-san-pham?state=hot" class="more more-2">Xem tất cả mẫu hot nhất</a>
</div>

<!-- New Products -->
<div class="list-product list-product-3">
    <div class="title">
        <a href="tat-ca-san-pham?state=new">Mẫu mới cập nhật</a>
    </div>
    <div class="masonry-container">
        <?php foreach($newProducts as $product): ?>
            <div class="masonry-item">
                <a href="tranh/<?php echo $product['id']; ?>">
                    <img data-src="<?php echo imageUrl($product['image']); ?>" 
                         src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                         alt="<?php echo htmlspecialchars($product['title']); ?> - Tranh tường mới cập nhật"
                         class="lazy">
                </a>
                <h3>
                    <a href="tranh/<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['title']); ?></a>
                </h3>
                <p class="price"><?php echo getDisplayPrice($product); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
    <a href="tat-ca-san-pham?state=new" class="more more-2">Xem tất cả mẫu mới cập nhật</a>
</div>

<!-- Materials Section -->
<div class="list-blog">
    <div class="title">
        <a href="vat-lieu">IN TRÊN TẤT CẢ CÁC CHẤT LIỆU</a>
    </div>
    <div class="row">
        <?php 
        $materialCount = 0;
        foreach($materials as $material): 
            if ($materialCount >= 6) break; // Giới hạn tối đa 6 mục chất liệu
        ?>
            <div class="col-sm-4">
                <div class="item">
                    <a href="/vat-lieu?slug=<?php echo $material['slug']; ?>">
                        <img data-src="<?php echo imageUrl($material['image']); ?>" 
                             src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='300'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                             alt="Vật liệu in <?php echo htmlspecialchars($material['name']); ?> - Chất lượng cao"
                             class="lazy"
                             width="400" height="300">
                    </a>
                    <h3>
                        <a href="/vat-lieu?slug=<?php echo $material['slug']; ?>"><?php echo htmlspecialchars($material['name']); ?></a>
                    </h3>
                </div>
            </div>
        <?php 
            $materialCount++;
        endforeach; 
        ?>
    </div>
</div>

<!-- Video Section -->
<div class="list-video">
    <div class="title">
        <a href="/video">VIDEO</a>
    </div>
    <div class="video-masonry-container">
        <?php foreach($videos as $video): ?>
            <div class="video-masonry-item">
                <div class="image">
                    <a href="<?php echo $video['youtube_url']; ?>">
                        <img data-src="<?php echo imageUrl($video['image']); ?>" 
                             src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='225'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                             alt="Video hướng dẫn: <?php echo htmlspecialchars($video['title']); ?>"
                             class="lazy"
                             width="400" height="225">
                    </a>
                    <div class="video-container"></div>
                </div>
                <div class="info">
                    <h3><a href="<?php echo $video['youtube_url']; ?>" target="_blank"><?php echo $video['title']; ?></a></h3>
                    <p class="view">
                        <span><?php echo $video['views']; ?></span>
                        <?php if (!empty($video['upload_time'])): ?>
                            <span>• <?php echo $video['upload_time']; ?></span>
                        <?php endif; ?>
                    </p>
                    <p class="user">
                        <i class="fa fa-user"></i>
                        <span><?php echo $video['user']; ?></span>
                    </p>
                    <p class="content"><?php echo $video['content']; ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <script>
        $('.video-masonry-item .image a').click(function(){
            var video = $(this).attr('href');
            $(this).parents('.video-masonry-item').find('.video-container').addClass('active').html("<iframe width='100%' height='100%' src='"+video+"?rel=&autoplay=1' allow='autoplay; encrypted-media' frameborder='0' allowfullscreen></iframe>")
            return false
        })
    </script>
</div>

</div> <!-- End container -->

<?php require_once 'includes/footer.php'; ?> 
