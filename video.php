<?php
require_once 'includes/config.php';

// Pagination settings
$videos_per_page = 12;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $videos_per_page;

// Fetch videos from database with pagination
$videos = getVideos($videos_per_page, $offset);
$total_videos = getTotalVideos();
$total_pages = ceil($total_videos / $videos_per_page);

// Set SEO data for videos page
$seo_data = getSEODataExtended('videos');

require_once 'includes/header.php';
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
<div class="container collection-page video-page">
    <h1>Video</h1>
    
    <div class="list-video">
        <?php if (empty($videos)): ?>
            <div class="text-center" style="padding: 3rem 0;">
                <i class="fa fa-video-camera" style="font-size: 4rem; color: #ccc; margin-bottom: 1rem;"></i>
                <h3 style="color: #666; margin-bottom: 1rem;">Chưa có video nào</h3>
                <p style="color: #999;">Chúng tôi sẽ cập nhật video mới sớm nhất.</p>
            </div>
        <?php else: ?>
            <div class="video-masonry-container">
                <?php foreach($videos as $video): ?>
                    <div class="video-masonry-item">
                        <div class="image">
                            <a href="<?php echo $video['youtube_url']; ?>">
                                <img data-src="<?php echo imageUrl($video['image']); ?>" 
                                     src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='225'%3E%3Crect width='100%25' height='100%25' fill='%23f0f0f0'/%3E%3C/svg%3E"
                                     alt="Video hướng dẫn: <?php echo htmlspecialchars($video['title']); ?>"
                                     class="lazy"
                                     width="400" height="225"/>
                            </a>
                            <div class="video-container"></div>
                        </div>
                        <div class="info">
                            <h3><a href="<?php echo $video['youtube_url']; ?>" target="_blank"><?php echo htmlspecialchars($video['title']); ?></a></h3>
                            <p class="view">
                                <?php if (!empty($video['views'])): ?>
                                    <span><?php echo htmlspecialchars($video['views']); ?></span>
                                <?php endif; ?>
                                
                                <?php if (!empty($video['upload_time'])): ?>
                                    <span>• <?php echo htmlspecialchars($video['upload_time']); ?></span>
                                <?php endif; ?>
                            </p>
                            <p class="user">
                                <i class="fa fa-user"></i>
                                <span><?php echo htmlspecialchars($video['user']); ?></span>
                            </p>
                            <p class="content"><?php echo htmlspecialchars($video['content']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Pagination -->
    <?php if (!empty($videos) && $total_pages > 1): ?>
    <div class="pagination-container">
        <ul class="pagination-list">
            <?php if ($current_page > 1): ?>
                <li class="pagination-item">
                    <a href="?page=<?php echo $current_page - 1; ?>" class="pagination-link">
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
                    <a href="?page=1" class="pagination-link">1</a>
                </li>
                <?php if ($start_page > 2): ?>
                    <li class="pagination-item pagination-ellipsis">...</li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="pagination-item <?php if ($i == $current_page) echo 'active'; ?>">
                    <a href="?page=<?php echo $i; ?>" class="pagination-link">
                        <?php echo $i; ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                    <li class="pagination-item pagination-ellipsis">...</li>
                <?php endif; ?>
                <li class="pagination-item">
                    <a href="?page=<?php echo $total_pages; ?>" class="pagination-link">
                        <?php echo $total_pages; ?>
                    </a>
                </li>
            <?php endif; ?>
            
            <?php if ($current_page < $total_pages): ?>
                <li class="pagination-item">
                    <a href="?page=<?php echo $current_page + 1; ?>" class="pagination-link">
                        Tiếp &raquo;
                    </a>
                </li>
            <?php endif; ?>
        </ul>
        <p class="text-muted" style="margin-top: 1rem;">
            Hiển thị <?php echo count($videos); ?> trong tổng số <?php echo $total_videos; ?> video
        </p>
    </div>
    <?php endif; ?>
</div>



<?php require_once 'includes/footer.php'; ?> 
