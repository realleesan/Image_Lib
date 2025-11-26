<?php
session_start();
require_once 'includes/config.php';

// Log the 500 error
logError("500 error occurred on " . $_SERVER['REQUEST_URI'], "ERROR");

// Set SEO data for 500 page
$seo_data = getSEODataExtended('error_500');

require_once 'includes/header.php';
?>

<div class="container" style="min-height: 400px; padding: 50px 0;">
    <div class="row">
        <div class="col-md-12 text-center">
            <h1 style="font-size: 120px; color: #e74c3c; margin-bottom: 20px;">500</h1>
            <h2 style="color: #34495e; margin-bottom: 30px;">Lỗi máy chủ</h2>
            <p style="font-size: 18px; color: #7f8c8d; margin-bottom: 40px;">
                Đã xảy ra lỗi nội bộ máy chủ. Vui lòng thử lại sau.
            </p>
            <div class="row">
                <div class="col-md-4 col-md-offset-4">
                    <a href="/" class="btn btn-primary btn-lg btn-block" style="margin-bottom: 15px;">
                        <i class="fa fa-home"></i> Về trang chủ
                    </a>
                    <a href="javascript:history.back()" class="btn btn-default btn-lg btn-block">
                        <i class="fa fa-arrow-left"></i> Quay lại
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 