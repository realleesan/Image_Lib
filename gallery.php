<?php
session_start();
require_once 'includes/config.php';

// Lấy danh sách hình ảnh gallery
$gallery_images = getGalleryImages();

// Set SEO data for gallery page
$seo_data = getSEODataExtended('gallery');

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

<!-- Page Title -->
<div class="collection-page container">
    <h1>Hình ảnh thực tế</h1>
</div>

<!-- Gallery Section -->
<section class="tzblog-wrap article-chatlieu">
    <div class="container">
        <?php if (!empty($gallery_images)): ?>
            <?php foreach ($gallery_images as $image): ?>
                <p>
                    <img data-thumb="1024x1024" 
                         data-src="<?php echo imageUrl($image['image_url']); ?>" 
                         src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='960' height='720'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                         alt="<?php echo htmlspecialchars(isset($image['title']) ? $image['title'] : 'Hình ảnh thực tế tranh tường - Thư Viện Tranh'); ?>"
                         title="<?php echo htmlspecialchars(isset($image['title']) ? $image['title'] : 'Hình ảnh thực tế tranh tường'); ?>"
                         class="lazy"
                         original-height="720" 
                         original-width="960" />
                </p>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center" style="padding: 50px;">
                <h3>Chưa có hình ảnh nào</h3>
                <p>Hình ảnh sẽ được cập nhật sớm nhất.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Fancybox CSS and JS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.0.47/jquery.fancybox.min.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.0.47/jquery.fancybox.min.js"></script>

<script>
    $(document).ready(function() {
        // Wrap images with fancybox links (exactly like original)
        $('.article-chatlieu img').each(function(){
            var src = $(this).attr('src');
            $(this).wrap('<a data-fancybox="gallery" href="'+src+'">')
        });
    });
</script>

<?php include 'includes/footer.php'; ?> 
