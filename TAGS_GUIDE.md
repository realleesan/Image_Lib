# Hướng dẫn sử dụng tính năng Tags

## Tổng quan
Tính năng Tags đã được thêm vào hệ thống để hỗ trợ SEO tốt hơn cho sản phẩm. Tags là các nhãn tự do được gán cho sản phẩm để mô tả đặc tính, chủ đề, hoặc từ khóa liên quan.

## Cài đặt cơ sở dữ liệu

### 1. Tạo bảng tags và product_tags
Chạy SQL sau trong phpMyAdmin hoặc MySQL client:

```sql
-- Tạo bảng tags
CREATE TABLE IF NOT EXISTS `tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo bảng product_tags (quan hệ nhiều-nhiều giữa products và tags)
CREATE TABLE IF NOT EXISTS `product_tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_tag_unique` (`product_id`, `tag_id`),
  KEY `product_id` (`product_id`),
  KEY `tag_id` (`tag_id`),
  CONSTRAINT `product_tags_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## Sử dụng trong Admin

### 1. Quản lý Tags
- Truy cập: `/admin/tags.php`
- Thêm, sửa, xóa tags
- Xem số lượng sản phẩm sử dụng mỗi tag

### 2. Thêm Tags cho Sản phẩm
- Truy cập: `/admin/products.php`
- Khi thêm/sửa sản phẩm, nhập tags vào trường "Tags"
- Format: phân cách bằng dấu phẩy (ví dụ: `cô gái, châu phi, ảnh, tranh cô gái`)

### 3. Ví dụ Tags cho sản phẩm
- **Sản phẩm: Ảnh cô gái châu phi**
  - Tags: `cô gái, châu phi, ảnh, tranh cô gái, người đẹp, châu lục đen`
- **Sản phẩm: Tranh phong cảnh thiên nhiên**
  - Tags: `phong cảnh, thiên nhiên, rừng, núi, sông, hồ, cây cối`
- **Sản phẩm: Tranh graffiti đường phố**
  - Tags: `graffiti, đường phố, nghệ thuật, sơn, tường, hiphop`

## Hiển thị cho Khách hàng

### 1. Trang chi tiết sản phẩm
- Tags được hiển thị trong phần thông tin sản phẩm
- Style: badge màu xanh với font nhỏ

### 2. Tìm kiếm nâng cao
- Tìm kiếm sẽ bao gồm cả tags
- Kết quả tìm kiếm sẽ hiển thị sản phẩm có tag khớp

## Lợi ích SEO

### 1. Từ khóa phong phú
- Tags giúp tạo thêm từ khóa cho sản phẩm
- Hỗ trợ tìm kiếm nội bộ tốt hơn

### 2. Phân loại linh hoạt
- Không bị giới hạn bởi danh mục cố định
- Có thể gán nhiều tags cho một sản phẩm

### 3. Tìm kiếm thông minh
- Khách hàng có thể tìm kiếm theo nhiều từ khóa khác nhau
- Kết quả tìm kiếm chính xác hơn

## Các hàm PHP đã thêm

### 1. Quản lý Tags
- `getAllTags()` - Lấy tất cả tags
- `getProductTags($product_id)` - Lấy tags của sản phẩm
- `getTagById($id)` - Lấy tag theo ID
- `getTagBySlug($slug)` - Lấy tag theo slug

### 2. Thao tác Tags
- `createOrGetTag($name)` - Tạo hoặc lấy tag
- `addTagsToProduct($product_id, $tag_names)` - Thêm tags cho sản phẩm
- `removeAllProductTags($product_id)` - Xóa tất cả tags của sản phẩm

### 3. Tìm kiếm
- `getProductsByTag($tag_id)` - Lấy sản phẩm theo tag
- `searchProductsByTags($query)` - Tìm kiếm sản phẩm bao gồm tags

## Lưu ý quan trọng

1. **Tạo tags tự động**: Khi nhập tags trong form sản phẩm, hệ thống sẽ tự động tạo tags mới nếu chưa tồn tại
2. **Tránh trùng lặp**: Hệ thống sẽ tự động kiểm tra và tránh tạo tags trùng lặp
3. **Xóa an toàn**: Khi xóa sản phẩm, tất cả tags liên quan sẽ được xóa tự động
4. **Performance**: Tags được index để tìm kiếm nhanh

## Troubleshooting

### 1. Tags không hiển thị
- Kiểm tra bảng `tags` và `product_tags` đã được tạo
- Kiểm tra dữ liệu trong bảng `product_tags`

### 2. Tìm kiếm không hoạt động
- Kiểm tra hàm `searchProductsByTags()` trong `config.php`
- Kiểm tra quyền truy cập database

### 3. Lỗi khi thêm tags
- Kiểm tra hàm `createSlug()` có tồn tại
- Kiểm tra quyền ghi vào database 