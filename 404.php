<?php
session_start();
require_once 'includes/config.php';

// Set SEO data for 404 page
$seo_data = getSEODataExtended('error_404');

require_once 'includes/header.php';
?>

<div class="container" style="min-height: 400px; padding: 50px 0;">
    <div class="row">
        <div class="col-md-12 text-center">
            <h1 style="font-size: 120px; color: #e74c3c; margin-bottom: 20px;">404</h1>
            <h2 style="color: #34495e; margin-bottom: 30px;">Không tìm thấy trang</h2>
            <p style="font-size: 18px; color: #7f8c8d; margin-bottom: 40px;">
                Trang bạn đang tìm kiếm không tồn tại hoặc đã bị di chuyển.
            </p>
            <!-- Search Box -->
            <div class="row" style="margin-bottom: 30px;">
                <div class="col-md-6 col-md-offset-3">
                    <form action="/tim-kiem" method="get">
                        <div class="input-group">
                            <input type="text" class="form-control" placeholder="Tìm kiếm sản phẩm..." name="query" style="height: 45px;">
                            <span class="input-group-btn">
                                <button type="submit" class="btn btn-primary" style="height: 45px;"><i class="fa fa-search"></i></button>
                            </span>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="row">
                <div class="col-md-4 col-md-offset-4">
                    <a href="/" class="btn btn-primary btn-lg btn-block" style="margin-bottom: 15px;">
                        <i class="fa fa-home"></i> Về trang chủ
                    </a>
                    <a href="/tat-ca-san-pham" class="btn btn-default btn-lg btn-block" style="margin-bottom: 15px;">
                        <i class="fa fa-search"></i> Xem tất cả sản phẩm
                    </a>
                    <a href="/danh-muc" class="btn btn-info btn-lg btn-block">
                        <i class="fa fa-list"></i> Danh mục sản phẩm
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 