# 🔍 Hướng Dẫn Cài Đặt Tính Năng Tìm Kiếm Ảnh

## 📋 Tổng Quan
Tính năng tìm kiếm sản phẩm bằng hình ảnh sử dụng thuật toán Perceptual Hashing để tìm ra các sản phẩm có ảnh tương đồng với ảnh người dùng tải lên.

## 🚀 Các Bước Cài Đặt

### Bước 1: Tạo Bảng Database
```bash
# Chạy script tạo bảng (chỉ chạy 1 lần)
php add_image_hash_table.php
```
Hoặc truy cập: `https://yourdomain.com/add_image_hash_table.php`

### Bước 2: Tạo Hash Cho Ảnh Hiện Có
```bash
# Chạy script tạo hash cho tất cả sản phẩm
php generate_product_hashes.php
```
Hoặc truy cập: `https://yourdomain.com/generate_product_hashes.php`

**Lưu ý:** Script này sẽ mất 3-10 phút tùy thuộc vào số lượng sản phẩm.

### Bước 3: Kiểm Tra Cài Đặt
- Truy cập: `https://yourdomain.com/tim-kiem-anh`
- Upload một ảnh test và kiểm tra kết quả

## 📁 Cấu Trúc File Đã Tạo

```
📦 Tính năng tìm kiếm ảnh
├── 📄 add_image_hash_table.php          # Script tạo bảng DB
├── 📄 generate_product_hashes.php       # Script tạo hash
├── 📄 image-search.php                  # Trang tìm kiếm
├── 📁 api/
│   └── 📄 image-search-handler.php      # API xử lý tìm kiếm
├── 📁 includes/
│   └── 📄 image-hash.php                # Class xử lý hash
├── 📁 assets/css/
│   └── 📄 image-search.css              # CSS riêng
└── 📁 uploads/temp/search/              # Thư mục tạm
```

## 🔧 Cấu Hình Tùy Chọn

### Điều Chỉnh Độ Nhạy Tìm Kiếm
Trong file `api/image-search-handler.php`:
```php
// Thay đổi maxDistance (1-30):
// - 1-5: Rất nghiêm ngặt (chỉ ảnh gần giống)
// - 6-15: Vừa phải (khuyến nghị)
// - 16-30: Lỏng lẻo (nhiều kết quả)
$maxDistance = 15;
```

### Giới Hạn Số Kết Quả
```php
// Số kết quả tối đa trả về (1-50)
$limit = 20;
```

### Bật Log Tìm Kiếm (Tùy chọn)
Trong `includes/config.php`, thêm:
```php
define('LOG_IMAGE_SEARCHES', true);
```

## 📊 Hiệu Suất & Tối Ưu

### Yêu Cầu Hệ Thống
- ✅ PHP 7.4+ với GD extension
- ✅ MySQL/MariaDB
- ✅ 512MB RAM trở lên
- ✅ Dung lượng: ~10MB cho 1000 sản phẩm

### Thời Gian Xử Lý
- **Upload & Search**: 3-7 giây
- **Generate hash**: ~0.5 giây/ảnh
- **Database query**: <1 giây

### Tối Ưu Performance
1. **Index Database**: Đã tự động tạo index cho `hash_value`
2. **Cleanup**: Script tự động xóa file tạm sau 1 giờ
3. **Memory**: Script giới hạn memory và có garbage collection

## 🔍 Cách Sử Dụng

### Cho Người Dùng
1. Truy cập `/tim-kiem-anh`
2. Kéo thả hoặc chọn ảnh (JPG, PNG, GIF, WEBP)
3. Nhấn "Tìm Kiếm Ngay"
4. Xem kết quả với % tương đồng

### Cho Admin
- **Thêm sản phẩm mới**: Hash sẽ được tạo tự động khi upload ảnh
- **Cập nhật hash**: Chạy lại `generate_product_hashes.php`
- **Xem thống kê**: Script có báo cáo chi tiết

## 🐛 Xử Lý Lỗi Thường Gặp

### Lỗi "GD extension not found"
```bash
# Cài đặt GD extension
sudo apt-get install php-gd  # Ubuntu/Debian
# Hoặc uncomment trong php.ini:
extension=gd
```

### Lỗi "File upload failed"
- Kiểm tra quyền thư mục `uploads/temp/search/` (755)
- Tăng `upload_max_filesize` trong php.ini
- Tăng `post_max_size` trong php.ini

### Lỗi "Hash generation failed"
- Kiểm tra file ảnh có bị lỗi không
- Đảm bảo đường dẫn ảnh chính xác
- Kiểm tra memory limit PHP

### Không có kết quả tìm kiếm
- Chạy lại `generate_product_hashes.php`
- Kiểm tra bảng `product_image_hashes` có dữ liệu
- Thử tăng `maxDistance` lên 20-25

## 📈 Nâng Cấp Tương Lai

### Phase 2 (Tùy chọn)
- [ ] Tìm kiếm theo màu sắc chủ đạo
- [ ] Tìm kiếm theo kích thước/tỷ lệ
- [ ] Machine Learning classification

### Phase 3 (Tùy chọn)
- [ ] API REST cho mobile app
- [ ] Batch processing cho hàng nghìn ảnh
- [ ] Advanced analytics

## 🔒 Bảo Mật

### Đã Implement
- ✅ Validate file type & size
- ✅ Sanitize input
- ✅ Rate limiting (cleanup temp files)
- ✅ Error handling

### Khuyến Nghị
- Thêm CAPTCHA nếu có abuse
- Monitor server resources
- Backup database thường xuyên

## 📞 Hỗ Trợ

### Logs & Debug
- **Image search logs**: `logs/image_search.log`
- **Error logs**: `logs/activity.log`
- **PHP errors**: Check server error logs

### Performance Monitoring
```sql
-- Kiểm tra số lượng hash
SELECT hash_type, COUNT(*) FROM product_image_hashes GROUP BY hash_type;

-- Kiểm tra sản phẩm chưa có hash
SELECT p.id, p.title FROM products p 
LEFT JOIN product_image_hashes h ON p.id = h.product_id 
WHERE h.id IS NULL AND p.image IS NOT NULL;
```

---

## ✅ Checklist Hoàn Thành

- [x] Tạo bảng database
- [x] Upload class ImageHash
- [x] Tạo trang tìm kiếm
- [x] API handler
- [x] Script pre-processing
- [x] CSS styling
- [x] JavaScript functionality
- [x] Error handling
- [x] Performance optimization
- [x] Documentation

**🎉 Tính năng đã sẵn sàng sử dụng!**
