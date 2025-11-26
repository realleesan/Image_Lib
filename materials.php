<?php
require_once 'includes/config.php';

// Check if slug parameter exists (material detail page)
$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

if ($slug) {
    // Material detail page
    $material = getMaterialBySlug($slug);
    
    if (!$material) {
        header('Location: vat-lieu');
        exit();
    }
    
    $materialImages = getMaterialImages($material['id']);
    
    // Add custom CSS for material detail page
    echo '<link rel="stylesheet" href="' . asset('assets/css/detail.css') . '">';
} else {
    // Materials list page
    $items_per_page = 12;
    $current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($current_page - 1) * $items_per_page;
    
    // Get materials with pagination
    $materials = getMaterialsWithPagination($items_per_page, $offset);
    
    // Get total materials count
    $total_materials = getTotalMaterials();
    $total_pages = ceil($total_materials / $items_per_page);
}

// Set SEO data based on page type
if ($slug && $material) {
    $seo_data = getSEODataExtended('material_detail', $material);
} else {
    $seo_data = getSEODataExtended('materials');
}

require_once 'includes/header.php';
?>

<!-- Category List Section -->
<div class="container">
    <div class="list-cate">
        <ul>
            <?php foreach(getCategories() as $category): ?>
                <li><a href="/danh-muc/<?php echo $category['slug']; ?>"><?php echo $category['name']; ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<?php if ($slug): ?>
<!-- Material Detail Section -->
<div class="collection-page container">
    <div class="breadcrumb-nav">
        <a href="/">Trang chủ</a> &gt;
        <a href="/vat-lieu">Chất liệu</a> &gt;
        <span><?php echo htmlspecialchars($material['name']); ?></span>
    </div>
    <h1><?php echo htmlspecialchars($material['name']); ?></h1>
</div>

<section class="tzblog-wrap article-chatlieu">
    <div class="container">
        <!-- Main material image -->
        <p><img data-thumb="original" 
                data-src="<?php echo imageUrl($material['image']); ?>" 
                src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='600' height='902'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                alt="Chất liệu <?php echo htmlspecialchars($material['name']); ?> - Mẫu thực tế"
                class="lazy"
                original-height="902" 
                original-width="600" /></p>
        
        <!-- Additional material images -->
        <?php foreach($materialImages as $image): ?>
            <p><img data-thumb="original" 
                    data-src="<?php echo imageUrl($image['image_url']); ?>" 
                    src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='1000' height='1000'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                    alt="Ví dụ chất liệu <?php echo htmlspecialchars($material['name']); ?>"
                    class="lazy"
                    original-height="1000" 
                    original-width="1000" /></p>
        <?php endforeach; ?>
    </div>
</section><!--end class tzblog-wrap-->

<!-- Fancybox Gallery Script -->
<script>
    $('.article-chatlieu img').each(function(){
        var src = $(this).attr('src');
        $(this).wrap('<a data-fancybox="gallery" href="'+src+'">')
    })
</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.0.47/jquery.fancybox.min.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.0.47/jquery.fancybox.min.js"></script>

<?php else: ?>
<!-- Materials Section -->
<section class="tzblog-wrap chatlieu-page">
    <div class="container">
        <h1>Chất liệu</h1>
        <div class="row flx">
            <div id="list_blg" class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                
                <div class="row gird-margin">
                    <?php foreach($materials as $material): ?>
                        <div class="col-lg-4 col-md-4 col-sm-6 col-xs-12">
                            <article class="blog-gird-item blog-item blog-gird-item3">
                                <div class="pageblog-thumb">
                                    <a class="image" href="/vat-lieu?slug=<?php echo $material['slug']; ?>" title="<?php echo htmlspecialchars($material['name']); ?>">
                                        <img data-src="<?php echo imageUrl($material['image']); ?>" 
                                             src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='300'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                                             alt="Chất liệu <?php echo htmlspecialchars($material['name']); ?> - In tranh chất lượng cao"
                                             class="lazy"
                                             width="400" height="300" />
                                    </a>
                                    <a title="<?php echo $material['name']; ?>" href="/vat-lieu?slug=<?php echo $material['slug']; ?>" class="tzblog-view">
                                        <i class="fa fa-search"></i>
                                    </a>
                                </div>
                                <h3 class="article_name">
                                    <a href="vat-lieu?slug=<?php echo $material['slug']; ?>"><?php echo $material['name']; ?></a>
                                </h3>
                                <div class="article_des action-button-hiden" style="text-align: left;">
                                    <p><span style="line-height:1;">
                                        - Bề mặt bóng nhẵn<br />
                                        - Là chất liệu vải không dệt<br />
                                        - Không có keo sẵn<br />
                                        - Mỏng không thấm nước
                                    </span></p>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div><!--end class row-->
                
                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                    <div class="pagination-container">
                        <ul class="pagination-list">
                            <?php if ($current_page > 1): ?>
                                <li class="pagination-item">
                                    <a href="/vat-lieu?page=<?php echo ($current_page - 1); ?>" class="pagination-link">
                                        &laquo; Trước
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php 
                            // Hiển thị tối đa 7 trang để tránh quá dài
                            $start_page = max(1, $current_page - 3);
                            $end_page = min($total_pages, $current_page + 3);
                            
                            if ($start_page > 1): ?>
                                <li class="pagination-item">
                                    <a href="/vat-lieu?page=1" class="pagination-link">1</a>
                                </li>
                                <?php if ($start_page > 2): ?>
                                    <li class="pagination-item pagination-ellipsis">...</li>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                <li class="pagination-item <?php if ($i == $current_page) echo 'active'; ?>">
                                    <a href="/vat-lieu?page=<?php echo $i; ?>" class="pagination-link">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($end_page < $total_pages): ?>
                                <?php if ($end_page < $total_pages - 1): ?>
                                    <li class="pagination-item pagination-ellipsis">...</li>
                                <?php endif; ?>
                                <li class="pagination-item">
                                    <a href="/vat-lieu?page=<?php echo $total_pages; ?>" class="pagination-link">
                                        <?php echo $total_pages; ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php if ($current_page < $total_pages): ?>
                                <li class="pagination-item">
                                    <a href="/vat-lieu?page=<?php echo ($current_page + 1); ?>" class="pagination-link">
                                        Tiếp &raquo;
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div><!--end class container-->
</section><!--end class tzblog-wrap-->

<?php endif; ?>



<?php require_once 'includes/footer.php'; ?> 
