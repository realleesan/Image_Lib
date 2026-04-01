<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

// Death Protection System Integration (Optional)
// Uncomment the line below to enable death protection system
require_once 'death_integration.php';

// Function to determine current page
function getCurrentPage() {
    $current_page = basename($_SERVER['PHP_SELF']);
    $request_uri = $_SERVER['REQUEST_URI'];
    
    // Remove query string
    $request_uri = strtok($request_uri, '?');
    
    // Đặc biệt xử lý cho URL danh mục cụ thể trước
    if (preg_match('/^\/danh-muc\/[a-z0-9-]+/', $request_uri)) {
        return '/danh-muc';
    }
    
    // Map pages to menu URLs
    $page_mapping = [
        'index.php' => '/',
        'category-hot.php' => '/san-pham-hot',
        'category.php' => '/danh-muc',
        'collections.php' => '/tat-ca-san-pham', // Sửa từ products.php thành collections.php
        'gallery.php' => '/thu-vien-anh',
        'contact.php' => '/lien-he',
        'materials.php' => '/vat-lieu',
        'video.php' => '/video',
        'account.php' => '/tai-khoan',
        'login.php' => '/dang-nhap',
        'register.php' => '/dang-ky',
        'collections.php' => '/bo-suu-tap'
    ];
    
    // Check if current page matches any mapping
    if (isset($page_mapping[$current_page])) {
        // Đặc biệt xử lý cho collections.php với query parameters
        if ($current_page === 'collections.php') {
            $query_string = $_SERVER['QUERY_STRING'] ?? '';
            if (strpos($query_string, 'state=hot') !== false) {
                return '/san-pham-hot';
            } elseif (strpos($query_string, 'state=new') !== false) {
                return '/tat-ca-san-pham'; // hoặc có thể tạo URL riêng cho sản phẩm mới
            } else {
                // Kiểm tra xem có phải là trang danh mục cụ thể không
                if (isset($_GET['slug'])) {
                    return '/danh-muc';
                }
                return '/tat-ca-san-pham';
            }
        }
        return $page_mapping[$current_page];
    }
    
    // Danh sách tất cả các URL có thể có trong menu (từ admin settings)
    $all_menu_urls = [
        '/san-pham-hot',
        '/danh-muc',
        '/tat-ca-san-pham',
        '/thu-vien-anh',
        '/lien-he',
        '/vat-lieu',
        '/bo-suu-tap',
        '/video',
        '/tai-khoan',
        '/dang-nhap',
        '/dang-ky',
        'https://zalo.me/0946525984'
    ];
    
    // Check if request URI matches any menu URL
    foreach ($all_menu_urls as $url) {
        if (strpos($request_uri, $url) === 0) {
            return $url;
        }
    }
    
    // Xử lý URL tùy chỉnh từ database
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT url FROM menu_items WHERE is_active = 1");
        $stmt->execute();
        $custom_urls = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($custom_urls as $custom_url) {
            if (strpos($request_uri, $custom_url) === 0) {
                return $custom_url;
            }
        }
    } catch (Exception $e) {
        // Nếu có lỗi database, bỏ qua
    }
    
    return null;
}

// Add performance and security headers (MUST be before any HTML output)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <?php
    // Dynamic SEO tags
    global $seo_data;
    if (!isset($seo_data)) {
        $seo_data = getSEOData('default');
    }
    renderSEOTags($seo_data);
    ?>
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="<?php echo 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">
    
    <!-- Favicon -->
    <link rel="icon" href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/favicon.png?1735524264839" type="image/x-icon" />
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Signika+Negative:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- fonts --> 
    <script src="https://code.jquery.com/jquery-1.11.1.min.js" integrity="sha256-VAvG3sHdS5LqTT+5A/aeq/bZGa/Uj04xKxY8KM/w9EE=" crossorigin="anonymous"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.1.1/js/bootstrap.min.js" type="text/javascript"></script>
    <script src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/jquery-2.2.3.min.js?1735524264839" type="text/javascript"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-parallax/1.1.3/jquery-parallax-min.js" type="text/javascript"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/owl-carousel/1.3.3/owl.carousel.min.js" type="text/javascript"></script>
    <script src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/resize.js?1735524264839" type="text/javascript"></script>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.isotope/1.5.25/jquery.isotope.min.js" type="text/javascript"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flexslider/2.2.0/jquery.flexslider-min.js" type="text/javascript"></script>
    <script src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/modernizr-2.8.3.min.js?1735524264839" type="text/javascript"></script>
    <!-- Styles -->
    <link href='https://fonts.googleapis.com/css?family=Roboto:400,300,300italic,400italic,500,500italic,700,700italic,900,900italic&subset=latin,vietnamese,latin-ext' rel='stylesheet' type='text/css'>
    <link href='https://fonts.googleapis.com/css?family=Roboto+Slab:400,300,700&subset=latin,vietnamese,latin-ext' rel='stylesheet' type='text/css'>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.5.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" integrity="sha384-BVYiiSIFeK1dGmJRAkycuHAHRg32OmUcww7on3RYdg4Va+PmSTsz/K68vbdEjh4u" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css" rel="stylesheet" type="text/css" media="all" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/owl-carousel/1.3.3/owl.carousel.min.css" rel="stylesheet" type="text/css" media="all" />
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/jgrowl.css?1735524264839" rel="stylesheet" type="text/css" media="all" />
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/multi-columns-row.css?1735524264839" rel="stylesheet" type="text/css" media="all" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/owl-carousel/1.3.3/owl.theme.min.css" rel="stylesheet" type="text/css" media="all" />
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/base.scss.css?1735524264839" rel="stylesheet" type="text/css" media="all" />        
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/style.scss.css?1735524264839" rel="stylesheet" type="text/css" media="all" />        
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/update.scss.css?1735524264839" rel="stylesheet" type="text/css" media="all" />        
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/module.scss.css?1735524264839" rel="stylesheet" type="text/css" media="all" />
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/responsive.scss.css?1735524264839" rel="stylesheet" type="text/css" media="all" />
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/settings.css?1735524264839" rel="stylesheet" type="text/css" media="all" />
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/main_styles.css?1735524264839" rel="stylesheet" type="text/css" media="all" />
    <link href="/assets/css/pagination.css" rel="stylesheet" type="text/css" media="all" />
    <link href="/assets/css/masonry.css" rel="stylesheet" type="text/css" media="all" />
    <!-- Header hook for plugins ================================================== -->    <script>
    var Bizweb = Bizweb || {};
    Bizweb.store = 'thuvientranh.mysapo.net';
    Bizweb.id = 478795;
    Bizweb.theme = {"id":902634,"name":"Mendover - Mới","role":"main"};
    Bizweb.template = 'index';
    if(!Bizweb.fbEventId)  Bizweb.fbEventId = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
    var r = Math.random() * 16 | 0, v = c == 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });     
</script>
<script>
    (function () {
        function asyncLoad() {
            var urls = [];
            for (var i = 0; i < urls.length; i++) {
                var s = document.createElement('script');
                s.type = 'text/javascript';
                s.async = true;
                s.src = urls[i];
                var x = document.getElementsByTagName('script')[0];
                x.parentNode.insertBefore(s, x);
            }
        };
        window.attachEvent ? window.attachEvent('onload', asyncLoad) : window.addEventListener('load', asyncLoad, false);
    })();
</script>


<script>
    window.BizwebAnalytics = window.BizwebAnalytics || {};
    window.BizwebAnalytics.meta = window.BizwebAnalytics.meta || {};
    window.BizwebAnalytics.meta.currency = 'VND';
    window.BizwebAnalytics.tracking_url = '/s';

    var meta = {};
    
    
    for (var attr in meta) {
    window.BizwebAnalytics.meta[attr] = meta[attr];
    }
</script>












    <!--[if lt IE 9]>
<script src="https://html5shim.googlecode.com/svn/trunk/html5.js"></script>
<script src="https://css3-mediaqueries-js.googlecode.com/svn/trunk/css3-mediaqueries.js"></script>
<![endif]-->   
    <!--[if lt IE 9]>
<script src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/respond.min.js?1735524264839" type="text/javascript"></script>
<![endif]-->
    <!-- Bizweb javascript customer -->
    
    

    <!-- Bizweb conter for header -->
    <script>
    var Bizweb = Bizweb || {};
    Bizweb.store = 'thuvientranh.mysapo.net';
    Bizweb.id = 478795;
    Bizweb.theme = {"id":902634,"name":"Mendover - Mới","role":"main"};
    Bizweb.template = 'index';
    if(!Bizweb.fbEventId)  Bizweb.fbEventId = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
    var r = Math.random() * 16 | 0, v = c == 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });     
</script>
<script>
    (function () {
        function asyncLoad() {
            var urls = [];
            for (var i = 0; i < urls.length; i++) {
                var s = document.createElement('script');
                s.type = 'text/javascript';
                s.async = true;
                s.src = urls[i];
                var x = document.getElementsByTagName('script')[0];
                x.parentNode.insertBefore(s, x);
            }
        };
        window.attachEvent ? window.attachEvent('onload', asyncLoad) : window.addEventListener('load', asyncLoad, false);
    })();
</script>


<script>
    window.BizwebAnalytics = window.BizwebAnalytics || {};
    window.BizwebAnalytics.meta = window.BizwebAnalytics.meta || {};
    window.BizwebAnalytics.meta.currency = 'VND';
    window.BizwebAnalytics.tracking_url = '/s';

    var meta = {};
    
    
    for (var attr in meta) {
    window.BizwebAnalytics.meta[attr] = meta[attr];
    }
</script>












    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/cf-stylesheet.css?1735524264839" rel="stylesheet" type="text/css" media="all" />
    <script>var ProductReviewsAppUtil=ProductReviewsAppUtil || {};</script>
    <link href="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/appbulk-available-notice.css?1735524264839" rel="stylesheet" type="text/css" media="all" />
    <link href="<?php echo asset('assets/css/dropdown-fix.css'); ?>" rel="stylesheet" type="text/css" media="all" />
    <link href="<?php echo asset('assets/css/user-icon.css'); ?>" rel="stylesheet" type="text/css" media="all" />
    
    <!-- Fancybox for image gallery -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.js"></script>
    
    <!-- Death Protection System (Optional) -->
    <!-- Uncomment the line below to enable death protection system -->
    <script src="<?php echo asset('assets/js/death-protection.js'); ?>"></script> 
    

    

    
    <!-- Lazy Loading & Image Optimization -->
    <style>
    img.lazy {
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    img.lazy.loaded {
        opacity: 1;
    }
    /* Improve image loading */
    img {
        max-width: 100%;
        height: auto;
    }
    
    /* Active menu item styling */
    .head-page .book a.active {
        color: #007bff !important;
        font-weight: 600;
    }
    
    .head-page .book a:hover {
        color: #007bff !important;
        text-decoration: none;
    }
    
    /* Responsive active menu styling */
    @media (max-width: 768px) {
        .head-page .book a.active {
            color: #007bff !important;
            font-weight: 600;
            background-color: rgba(0, 123, 255, 0.1);
            border-radius: 4px;
            padding: 5px 10px;
        }
    }
    
    /* Image search icon styling */
    .image-search-icon {
        display: inline-block;
        transition: color 0.3s ease;
    }
    
    .image-search-icon:hover {
        color: #007bff !important;
    }
    
    .image-search-icon i {
        font-size: 18px; /* Tăng kích thước icon từ 16px lên 18px */
    }
    
    /* Image Search Button Styling */
    .image-search-button-container {
        margin-top: 15px;
        text-align: left;
    }
    
    .image-search-button {
        display: inline-block;
        padding: 10px 20px;
        background-color: #ffffff;
        color: #000000;
        text-decoration: none;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        font-weight: 400;
        transition: all 0.3s ease;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .image-search-button:hover {
        background-color: #f8f9fa;
        border-color: #007bff;
        color: #007bff;
        text-decoration: none;
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }
    
    .image-search-button:active {
        transform: translateY(1px);
        box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    </style>
    
    <script>
    // Lazy Loading Implementation
    document.addEventListener("DOMContentLoaded", function() {
        var lazyImages = [].slice.call(document.querySelectorAll("img[data-src]"));

        if ("IntersectionObserver" in window) {
            let lazyImageObserver = new IntersectionObserver(function(entries, observer) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        let lazyImage = entry.target;
                        lazyImage.src = lazyImage.dataset.src;
                        lazyImage.classList.remove("lazy");
                        lazyImage.classList.add("loaded");
                        lazyImageObserver.unobserve(lazyImage);
                    }
                });
            });

            lazyImages.forEach(function(lazyImage) {
                lazyImageObserver.observe(lazyImage);
            });
        } else {
            // Fallback for older browsers
            lazyImages.forEach(function(lazyImage) {
                lazyImage.src = lazyImage.dataset.src;
                lazyImage.classList.remove("lazy");
            });
        }
    });
    </script>
</head>
<body>
    <!-- Facebook Pixel Code -->
<script>
  !function(f,b,e,v,n,t,s)
  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
  n.queue=[];t=b.createElement(e);t.async=!0;
  t.src=v;s=b.getElementsByTagName(e)[0];
  s.parentNode.insertBefore(t,s)}(window, document,'script',
  'https://connect.facebook.net/en_US/fbevents.js');
  fbq('init', '1225908894282320');
  fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
  src="https://www.facebook.com/tr?id=1225908894282320&ev=PageView&noscript=1"
/></noscript>
<!-- End Facebook Pixel Code -->
    <h1 class="hidden">Thư Viện Tranh</h1>
    
    <?php
    // Kiểm tra xem có phải trang index không
    $current_page = basename($_SERVER['PHP_SELF']);
    $is_index_page = ($current_page === 'index.php');
    $current_page_url = getCurrentPage();
    ?>
    
    <?php if (!$is_index_page): ?>
    <!-- Header Navigation for non-index pages -->
    <div class="head-page" bis_skin_checked="1">
        <div class="container" bis_skin_checked="1">
            <div class="title" bis_skin_checked="1">
                <div class="title-page" bis_skin_checked="1">
                    <a href="/">
                        <img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/logo.png?1735524264839" alt="Thư Viện Tranh">
                    </a>
                </div>
            </div>
            <p class="book">
                <?php 
                $header_menu_items = getHeaderMenuItems();
                foreach ($header_menu_items as $item): 
                    $is_active = ($current_page_url && $item['url'] === $current_page_url);
                ?>
                    <a href="<?php echo $item['url']; ?>" <?php echo $is_active ? 'class="active"' : ''; ?>><?php echo htmlspecialchars($item['name']); ?></a>
                <?php endforeach; ?>
            </p>
            <form action="/tim-kiem" method="get" class="form-collection">
                <div class="show_search" bis_skin_checked="1">
                    <a href="/tim-kiem-anh" class="image-search-icon" title="Tìm kiếm bằng hình ảnh">
                        <i class="fa fa-image" style="margin-right: 10px; color: #666; cursor: pointer;"></i>
                    </a>
                    <input type="text" placeholder="Tìm kiếm..." name="query" maxlength="70">
                    <i class="fa fa-search" style="margin-right: 10px; color: #666;"></i>
                </div>
                <div class="user-icon-container">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <div class="dropdown">
                                <a href="#" class="dropdown-toggle" data-toggle="dropdown" title="Tài khoản">
                                    <i class="fa fa-user"></i>
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a href="/tai-khoan">Tài khoản</a></li>
                                    <li><a href="/admin/dashboard.php">Dashboard (Admin)</a></li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <a href="/tai-khoan" title="Tài khoản">
                                <i class="fa fa-user"></i>
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="/dang-nhap" title="Tài khoản">
                            <i class="fa fa-user"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="container">
        <!-- Search Form Section for index page -->
        <?php if ($is_index_page): ?>
        <div class="search-form">
            <div class="title">
                <a href="/">
                    <img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/logo.png?1735524264839" alt="Thư Viện Tranh">
                </a>
            </div>
            <form action="/tim-kiem" method="get">
                <div class="show_search">
                    <a href="/tim-kiem-anh" class="image-search-icon" title="Tìm kiếm bằng hình ảnh">
                        <i class="fa fa-image" style="margin-right: 10px; color: #666; cursor: pointer;"></i>
                    </a>
                    <input type="text" placeholder="Tìm kiếm..." name="query" maxlength="70">
                    <i class="fa fa-search" style="margin-right: 10px; color: #666;"></i>
                </div>
                <div class="user-icon-container">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <div class="dropdown">
                                <a href="#" class="dropdown-toggle" data-toggle="dropdown" title="Tài khoản">
                                    <i class="fa fa-user"></i>
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a href="/tai-khoan">Tài khoản</a></li>
                                    <li><a href="/admin/dashboard.php">Dashboard (Admin)</a></li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <a href="/tai-khoan" title="Tài khoản">
                                <i class="fa fa-user"></i>
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="/dang-nhap" title="Tài khoản">
                            <i class="fa fa-user"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
            <!-- Image Search Button -->
            <div class="image-search-button-container">
                <a href="/tim-kiem-anh" class="image-search-button">
                    Tìm kiếm sản phẩm bằng hình ảnh
                </a>
            </div>
        </div> 
        <?php endif; ?> 