# 🚀 Generator Usage Guide - Hướng Dẫn Sử Dụng Các Tool Generator

## 📋 Tổng Quan

Tất cả các file generator đã được cập nhật để hoạt động theo cùng một cơ chế thống nhất:

### ✅ **Các File Generator Đã Cập Nhật:**

1. **`generate_all_features.php`** - Tạo tất cả features (pHash + Color + Edge + LBP)
2. **`generate_hybrid_features.php`** - Tạo Color Histogram & Edge Features  
3. **`generate_lbp_features.php`** - Tạo LBP (Local Binary Pattern) Features
4. **`generate_product_hashes.php`** - Tạo pHash cho tất cả sản phẩm
5. **`generate_template_features.php`** - Tạo Template Features
6. **`generate_ocr_features.php`** - Tạo OCR Features

## ⚙️ Cơ Chế Hoạt Động Thống Nhất

### 🎯 **Batch Processing:**
- **Batch Size:** Cố định 500 sản phẩm mỗi lần
- **Không thể thay đổi:** Batch size được hard-code để đảm bảo ổn định
- **Memory Management:** Tự động dọn dẹp memory mỗi 25 sản phẩm

### 🧠 **Smart Processing:**
- **Skip Logic:** Chỉ xử lý sản phẩm thiếu features
- **Safety Check:** Double-check trước khi xử lý
- **Clear Messages:** Hiển thị "already exists, skipping" khi bỏ qua

### 🔄 **Auto-Continue:**
- **Tự động chuyển batch:** Sau 2 giây tự động load batch tiếp theo
- **Manual Control:** Button để continue ngay lập tức
- **Smart Stop:** Dừng khi không còn sản phẩm nào cần xử lý

### 🎨 **UI Improvements:**
- **Configuration Panel:** Hiển thị cấu hình rõ ràng ở đầu trang
- **Progress Indicator:** Hiển thị tiến độ batch và overall
- **Completion Messages:** Thông báo hoàn thành đẹp mắt
- **Error Handling:** Xử lý lỗi tốt hơn với thông báo rõ ràng

## 🤖 Cronjob Support - Chạy Tự Động

### ✅ **Cronjob Files Đã Tạo:**

**Core Management:**
- **`cron_generator.php`** - Wrapper chính cho tất cả generators
- **`cron_manager.php`** - Quản lý và theo dõi cronjobs

**Individual Cron Scripts:**
- **`cron_all_features.php`** - Auto-run generate_all_features.php
- **`cron_hybrid_features.php`** - Auto-run generate_hybrid_features.php
- **`cron_lbp_features.php`** - Auto-run generate_lbp_features.php
- **`cron_product_hashes.php`** - Auto-run generate_product_hashes.php
- **`cron_template_features.php`** - Auto-run generate_template_features.php
- **`cron_ocr_features.php`** - Auto-run generate_ocr_features.php

### 🕐 **Quick Cronjob Setup:**

```bash
# Thêm vào crontab (crontab -e):
# Chạy all features mỗi ngày lúc 2 AM
0 2 * * * cd /path/to/your/project && php cron_all_features.php

# Kiểm tra trạng thái mỗi ngày lúc 9 AM
0 9 * * * cd /path/to/your/project && php cron_manager.php status
```

### 📊 **Cronjob Management:**

```bash
# Kiểm tra trạng thái
php cron_manager.php status

# Chạy manual test
php cron_manager.php run all_features

# Chạy tất cả generators
php cron_manager.php run-all

# Xem hướng dẫn setup crontab
php cron_manager.php setup-cron
```

**📖 Chi tiết:** Xem `CRONJOB_SETUP_GUIDE.md` để biết hướng dẫn đầy đủ.

## 🚀 Cách Sử Dụng

### **Bắt Đầu Xử Lý (Tất cả đều giống nhau):**

```bash
# Chạy từ đầu
http://yoursite.com/generate_all_features.php
http://yoursite.com/generate_hybrid_features.php  
http://yoursite.com/generate_lbp_features.php
http://yoursite.com/generate_product_hashes.php
http://yoursite.com/generate_template_features.php
http://yoursite.com/generate_ocr_features.php
```

### **Chạy Từ ID Cụ Thể:**

```bash
# Bắt đầu từ sản phẩm ID 1000
http://yoursite.com/generate_all_features.php?start_id=1000
http://yoursite.com/generate_hybrid_features.php?start_id=1000
# ... tương tự cho các file khác
```

### **Chạy Mode Cụ Thể (chỉ generate_all_features.php):**

```bash
# Chỉ tạo pHash
http://yoursite.com/generate_all_features.php?mode=phash

# Chỉ tạo basic features (color + edge)
http://yoursite.com/generate_all_features.php?mode=features

# Chỉ tạo LBP features
http://yoursite.com/generate_all_features.php?mode=lbp

# Tạo tất cả (mặc định)
http://yoursite.com/generate_all_features.php?mode=auto
```

## 📊 Quy Trình Xử Lý

### **Bước 1: Kiểm Tra Requirements**
- Kiểm tra tables và columns cần thiết
- Báo lỗi nếu thiếu dependencies

### **Bước 2: Setup Batch**
- Lấy 500 sản phẩm cần xử lý từ start_id
- Hiển thị số lượng sản phẩm trong batch

### **Bước 3: Xử Lý Batch**
- Xử lý từng sản phẩm với progress indicator
- Skip những sản phẩm đã có features
- Error handling cho từng sản phẩm

### **Bước 4: Batch Summary**
- Hiển thị kết quả batch hiện tại
- Kiểm tra còn bao nhiêu sản phẩm cần xử lý

### **Bước 5: Auto-Continue hoặc Complete**
- Nếu còn: Tự động chuyển sang batch tiếp theo
- Nếu hết: Hiển thị thông báo hoàn thành

## 🎯 Khuyến Nghị Sử Dụng

### **Thứ Tự Chạy Được Khuyến Nghị:**

1. **`generate_product_hashes.php`** - Tạo pHash trước (nhanh nhất)
2. **`generate_hybrid_features.php`** - Tạo Color & Edge features
3. **`generate_lbp_features.php`** - Tạo LBP features (chậm hơn)
4. **`generate_template_features.php`** - Tạo Template features (nếu cần)
5. **`generate_ocr_features.php`** - Tạo OCR features (nếu cần, yêu cầu Tesseract)

### **Hoặc Chạy All-in-One:**

- **`generate_all_features.php`** - Tạo tất cả cùng lúc (pHash + Color + Edge + LBP)

## ⚡ Performance Tips

### **Tối Ưu Hiệu Suất:**
- **Chạy từng loại:** Chạy riêng từng generator thay vì all-in-one
- **Thời gian thấp tải:** Chạy vào lúc ít traffic
- **Monitor resources:** Theo dõi CPU và memory usage
- **Backup trước:** Backup database trước khi chạy

### **Ước Tính Thời Gian:**
- **pHash:** ~0.5-1 giây/sản phẩm
- **Color + Edge:** ~1-2 giây/sản phẩm  
- **LBP:** ~2-3 giây/sản phẩm
- **Template:** ~1-2 giây/sản phẩm
- **OCR:** ~3-5 giây/sản phẩm (nếu có text)

## 🔧 Troubleshooting

### **Vấn Đề Thường Gặp:**

**1. Script dừng giữa chừng:**
- Kiểm tra memory limit và execution time
- Chạy lại từ ID cuối cùng đã xử lý

**2. Lỗi "Table not found":**
- Chạy các script setup trước (add_*_table.php, add_*_column.php)

**3. Lỗi "Image not found":**
- Kiểm tra đường dẫn ảnh trong database
- Đảm bảo file ảnh tồn tại trên server

**4. OCR không hoạt động:**
- Cài đặt Tesseract OCR trên server
- Kiểm tra PHP extension cho OCR

### **Khôi Phục Khi Có Lỗi:**

```bash
# Chạy lại từ ID cụ thể
http://yoursite.com/generate_all_features.php?start_id=1500

# Cleanup corrupted data
http://yoursite.com/generate_all_features.php?cleanup=1
```

## 📈 Monitoring & Verification

### **Kiểm Tra Kết Quả:**
- Mỗi script có phần "Database Statistics" 
- Hiển thị số lượng records đã tạo
- Ước tính dung lượng database

### **Test Functionality:**
- Tất cả script đều có link "Test Search" ở cuối
- Truy cập `/tim-kiem-anh` để test tìm kiếm
- Kiểm tra accuracy và performance

## 🎉 Kết Luận

Với hệ thống generator mới này, bạn có thể:

✅ **Xử lý hàng nghìn sản phẩm** một cách ổn định
✅ **Tự động tiếp tục** khi bị gián đoạn  
✅ **Theo dõi tiến độ** real-time
✅ **Tối ưu performance** với batch processing
✅ **Dễ dàng troubleshoot** với error handling tốt

**Happy Processing! 🚀**