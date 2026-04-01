# 🕐 Cronjob Setup Guide - Hướng Dẫn Thiết Lập Cronjob

## 📋 Tổng Quan

Hệ thống cronjob cho phép các generator chạy tự động trên hosting mà không cần can thiệp thủ công.

## 📁 Files Cronjob Đã Tạo

### 🔧 **Core Files:**
- **`cron_generator.php`** - Wrapper chính cho tất cả generators
- **`cron_manager.php`** - Quản lý và theo dõi cronjobs

### 🎯 **Individual Cron Files:**
- **`cron_all_features.php`** - Chạy generate_all_features.php
- **`cron_hybrid_features.php`** - Chạy generate_hybrid_features.php
- **`cron_lbp_features.php`** - Chạy generate_lbp_features.php
- **`cron_product_hashes.php`** - Chạy generate_product_hashes.php
- **`cron_template_features.php`** - Chạy generate_template_features.php
- **`cron_ocr_features.php`** - Chạy generate_ocr_features.php

## 🚀 Cách Sử Dụng

### **1. Kiểm Tra Trạng Thái:**

```bash
# Xem trạng thái tất cả generators
php cron_manager.php status

# Xem tiến độ hiện tại
php cron_manager.php check-progress
```

### **2. Chạy Manual (Test):**

```bash
# Chạy generator cụ thể
php cron_manager.php run all_features
php cron_manager.php run hybrid
php cron_manager.php run lbp

# Chạy tất cả generators
php cron_manager.php run-all

# Chạy từ ID cụ thể
php cron_manager.php run all_features 1000
```

### **3. Chạy Individual Scripts:**

```bash
# Chạy trực tiếp từng script
php cron_all_features.php
php cron_hybrid_features.php
php cron_lbp_features.php
php cron_product_hashes.php
php cron_template_features.php
php cron_ocr_features.php

# Với start ID cụ thể
php cron_all_features.php 1500
```

## ⏰ Thiết Lập Crontab

### **Bước 1: Mở Crontab Editor**

```bash
crontab -e
```

### **Bước 2: Thêm Cronjob Entries**

**🔥 Khuyến nghị - Chạy hàng ngày:**

```bash
# Chạy all features generator mỗi ngày lúc 2:00 AM
0 2 * * * cd /path/to/your/project && php cron_all_features.php

# Kiểm tra trạng thái mỗi ngày lúc 9:00 AM  
0 9 * * * cd /path/to/your/project && php cron_manager.php status
```

**⚡ Tối ưu - Chạy từng generator riêng:**

```bash
# Chạy pHash trước (nhanh nhất) - 1:00 AM
0 1 * * * cd /path/to/your/project && php cron_product_hashes.php

# Chạy hybrid features - 1:30 AM
30 1 * * * cd /path/to/your/project && php cron_hybrid_features.php

# Chạy LBP features - 3:00 AM (chậm hơn)
0 3 * * * cd /path/to/your/project && php cron_lbp_features.php

# Chạy template features - 4:00 AM
0 4 * * * cd /path/to/your/project && php cron_template_features.php

# Chạy OCR features - 5:00 AM (nếu cần)
0 5 * * * cd /path/to/your/project && php cron_ocr_features.php
```

**🔄 Chạy tuần - Full processing:**

```bash
# Chạy tất cả generators mỗi Chủ nhật lúc 1:00 AM
0 1 * * 0 cd /path/to/your/project && php cron_manager.php run-all

# Clean logs mỗi tuần
0 0 * * 0 cd /path/to/your/project && php cron_manager.php clean-logs
```

### **Bước 3: Thay Đổi Path**

**⚠️ Quan trọng:** Thay `/path/to/your/project` bằng đường dẫn thực tế:

```bash
# Ví dụ:
cd /home/username/public_html/thuvientranhweb && php cron_all_features.php
cd /var/www/html/thuvientranhweb && php cron_all_features.php
```

**Tìm đường dẫn hiện tại:**

```bash
pwd
# Hoặc
php cron_manager.php setup-cron
```

## 🏠 Thiết Lập Trên Hosting

### **Shared Hosting (cPanel):**

1. **Truy cập Cron Jobs trong cPanel**
2. **Thêm New Cron Job:**
   - **Minute:** 0
   - **Hour:** 2  
   - **Day:** *
   - **Month:** *
   - **Weekday:** *
   - **Command:** `cd /home/username/public_html/project && php cron_all_features.php`

### **VPS/Dedicated Server:**

```bash
# Mở crontab
sudo crontab -e

# Thêm entries như trên
0 2 * * * cd /var/www/html/project && php cron_all_features.php
```

### **Hosting Panel Khác:**

- **DirectAdmin:** Cronjobs section
- **Plesk:** Scheduled Tasks
- **WHM:** Cron Jobs

## 📊 Monitoring & Logs

### **Xem Logs:**

```bash
# Xem log chính
tail -f logs/cron_generator.log

# Xem log manager
tail -f logs/cron_manager.log

# Xem log gần đây
php cron_manager.php check-progress
```

### **Log Files Location:**

```
logs/
├── cron_generator.log    # Log từ các generator
├── cron_manager.log      # Log từ manager
└── [date]_*.log         # Archived logs
```

### **Log Format:**

```
[2024-12-26 14:30:15] [INFO] Starting cron generator: all_features from ID: 1
[2024-12-26 14:30:20] [INFO] Batch processed: 500
[2024-12-26 14:30:20] [INFO] Total remaining products: 1500
[2024-12-26 14:30:25] [INFO] ✅ Generator all_features completed successfully!
```

## 🔧 Troubleshooting

### **Vấn Đề Thường Gặp:**

**1. Cronjob không chạy:**
```bash
# Kiểm tra crontab
crontab -l

# Kiểm tra cron service
sudo service cron status

# Kiểm tra log hệ thống
sudo tail -f /var/log/cron
```

**2. Path không đúng:**
```bash
# Test path
cd /your/project/path && pwd && php -v
```

**3. Permission denied:**
```bash
# Set permissions
chmod +x cron_*.php
chmod 755 logs/
```

**4. Memory/Time limit:**
```bash
# Kiểm tra PHP CLI settings
php -i | grep memory_limit
php -i | grep max_execution_time
```

### **Debug Mode:**

```bash
# Chạy với output đầy đủ
php cron_all_features.php 2>&1 | tee debug.log

# Kiểm tra exit codes
echo $?
```

## ⚙️ Cấu Hình Nâng Cao

### **Environment Variables:**

```bash
# Trong crontab, thêm environment
PATH=/usr/local/bin:/usr/bin:/bin
MAILTO=your-email@domain.com

0 2 * * * cd /path/to/project && php cron_all_features.php
```

### **Email Notifications:**

```bash
# Gửi email khi hoàn thành
0 2 * * * cd /path/to/project && php cron_all_features.php && echo "Generator completed" | mail -s "Cron Job Done" your-email@domain.com
```

### **Resource Limits:**

```bash
# Giới hạn CPU và memory
0 2 * * * cd /path/to/project && nice -n 10 php -d memory_limit=512M cron_all_features.php
```

## 📈 Performance Tips

### **Tối Ưu Thời Gian Chạy:**

1. **Chạy vào giờ thấp tải:** 1-5 AM
2. **Phân tán generators:** Chạy từng loại riêng biệt
3. **Monitor resources:** Theo dõi CPU/Memory usage
4. **Batch size:** Đã tối ưu ở 500 sản phẩm/batch

### **Ước Tính Thời Gian:**

- **1000 sản phẩm pHash:** ~10-15 phút
- **1000 sản phẩm Hybrid:** ~20-30 phút  
- **1000 sản phẩm LBP:** ~30-45 phút
- **1000 sản phẩm Template:** ~20-30 phút
- **1000 sản phẩm OCR:** ~45-60 phút

## 🎯 Khuyến Nghị Setup

### **Cho Website Nhỏ (<1000 sản phẩm):**

```bash
# Chạy all-in-one hàng ngày
0 2 * * * cd /path/to/project && php cron_all_features.php
```

### **Cho Website Trung Bình (1000-5000 sản phẩm):**

```bash
# Chạy từng generator riêng
0 1 * * * cd /path/to/project && php cron_product_hashes.php
30 1 * * * cd /path/to/project && php cron_hybrid_features.php  
0 3 * * * cd /path/to/project && php cron_lbp_features.php
```

### **Cho Website Lớn (>5000 sản phẩm):**

```bash
# Chạy tuần hoặc khi cần
0 1 * * 0 cd /path/to/project && php cron_manager.php run-all
```

## 🎉 Kết Luận

Với hệ thống cronjob này, bạn có thể:

✅ **Tự động hóa hoàn toàn** việc tạo image features
✅ **Theo dõi tiến độ** qua logs và status
✅ **Tối ưu performance** với batch processing
✅ **Dễ dàng troubleshoot** với error handling
✅ **Flexible scheduling** theo nhu cầu

**Happy Automating! 🤖**