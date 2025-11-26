<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('../login.php');
}

// Get categories for form
$categories = getCategories();

// Get draft count
$draftCount = 0;
$draftsFile = '../uploads/drafts/products_drafts.json';
if (file_exists($draftsFile)) {
    $drafts = json_decode(file_get_contents($draftsFile), true) ?? [];
    $draftCount = count($drafts);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xử lý sản phẩm hàng loạt - Admin</title>
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="bulk_upload.css" rel="stylesheet">
</head>
<body>
    <div class="bulk-upload-container">
        <!-- Header -->
        <div class="container">
            <div class="bulk-upload-header">
                <h1><i class="fa fa-upload"></i> Xử lý sản phẩm hàng loạt</h1>
                <p>Tool chuyên dụng để thêm, sửa, xóa sản phẩm một cách hiệu quả</p>
            </div>

            <!-- Step Navigation -->
            <div class="step-navigation">
                <div class="step-item active">
                    <div class="step-label">Upload & Duyệt ảnh</div>
                </div>
                <div class="step-item">
                    <div class="step-label">Thiết lập & Đăng sản phẩm</div>
                </div>
            </div>

            <!-- Alert Container -->
            <div id="alertContainer"></div>

            <!-- Step 1: Upload Images -->
            <div class="step-content" id="step1">
                <div class="content-card">
                    <h3><i class="fa fa-cloud-upload"></i> Bước 1: Upload và duyệt ảnh</h3>
                    
                    <!-- Upload Area -->
                    <div class="upload-area" id="uploadArea">
                        <input type="file" id="fileInput" class="file-input" multiple accept="image/*">
                        <i class="fa fa-cloud-upload upload-icon"></i>
                        <div class="upload-text">Kéo thả ảnh vào đây hoặc click để chọn</div>
                        <div class="upload-hint">Hỗ trợ: JPG, PNG, GIF, WEBP (Tối đa 40 ảnh, mỗi file tối đa 10MB)</div>
                        <div class="upload-progress" style="display: none;">
                            <div class="progress-container">
                                <div class="progress-bar" style="width: 0%"></div>
                            </div>
                            <div class="progress-text">Đang upload...</div>
                        </div>
                    </div>

                    <!-- Image Grid -->
                    <div id="imageGrid" class="image-grid"></div>

                    <!-- Bulk Actions -->
                    <div class="bulk-actions">
                            <div class="bulk-actions-left">
                                <button type="button" id="selectAllImages" class="select-all-btn">
                                    <i class="fa fa-check-square-o"></i> Chọn tất cả
                                </button>
                                <button type="button" id="removeSelectedImages" class="select-all-btn" style="background: #dc3545;">
                                    <i class="fa fa-trash"></i> Xóa
                                </button>
                                <span>Đã chọn: <span id="imageCount">0/0</span></span>
                            </div>
                            <div class="bulk-actions-right">
                                <button type="button" id="backToDashboard" class="btn btn-default">
                                    <i class="fa fa-home"></i> Dashboard
                                </button>
                                <button type="button" id="backToProducts" class="btn btn-default">
                                    <i class="fa fa-list"></i> Quản lý sản phẩm
                                </button>
                                <button type="button" id="continueToStep2" class="btn btn-primary">
                                    <i class="fa fa-arrow-right"></i> Tiếp tục
                                </button>
                            </div>
                        </div>
                </div>
            </div>

            <!-- Step 2: Product Setup -->
            <div class="step-content" id="step2" style="display: none;">
                <div class="content-card">
                    <h3><i class="fa fa-cogs"></i> Bước 2: Thiết lập và đăng sản phẩm</h3>
                    
                    <!-- Bulk Settings Form -->
                    <div class="product-form">
                        <h4><i class="fa fa-sliders"></i> Thiết lập chung</h4>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="bulkTitle">Tên sản phẩm</label>
                                <input type="text" id="bulkTitle" class="form-control" placeholder="Nhập tên sản phẩm chung">
                            </div>
                            <div class="form-group">
                                <label for="bulkOriginalPrice">Giá file gốc (VND)</label>
                                <input type="number" id="bulkOriginalPrice" class="form-control" placeholder="Nhập giá file gốc chung">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="bulkDescription">Mô tả</label>
                                <textarea id="bulkDescription" class="form-control" rows="3" placeholder="Nhập mô tả chung"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="bulkTags">Tags</label>
                                <input type="text" id="bulkTags" class="form-control" placeholder="Nhập tags chung (phân cách bằng dấu phẩy)">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="bulkDownloadLink">Link tải xuống</label>
                                <input type="url" id="bulkDownloadLink" class="form-control" placeholder="Nhập link download chung">
                            </div>
                            <div class="form-group">
                                <label>Danh mục</label>
                                <div id="bulkCategories" style="max-height: 150px; overflow-y: auto;">
                                    <?php foreach ($categories as $category): ?>
                                        <label style="display: block; margin-bottom: 5px;">
                                            <input type="checkbox" value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" id="bulkIsHot">
                                    Sản phẩm hot
                                </label>
                            </div>
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" id="bulkIsNew">
                                    Sản phẩm mới
                                </label>
                            </div>
                            <div class="form-group">
                                <label for="bulkAdditionalImages">Ảnh bổ sung</label>
                                <input type="file" id="bulkAdditionalImages" class="form-control" accept="image/*" multiple>
                                <small class="text-muted">Chọn ảnh bổ sung để thêm vào tất cả sản phẩm</small>
                            </div>
                        </div>
                        
                        <button type="button" id="applyBulkSettings" class="btn btn-warning">
                            <i class="fa fa-magic"></i> Áp dụng thiết lập hàng loạt
                        </button>
                    </div>

                    <!-- Product Table -->
                    <div class="product-table">
                        <div class="bulk-actions">
                            <div class="bulk-actions-left">
                                <button type="button" id="selectAllProducts" class="select-all-btn">
                                    <i class="fa fa-check-square-o"></i> Chọn tất cả
                                </button>
                                <span>Đã chọn: <span id="productCount">0/0</span></span>
                            </div>
                            <div class="bulk-actions-right">
                                <button type="button" id="saveDraft" class="btn btn-secondary">
                                    <i class="fa fa-save"></i> Lưu bản nháp
                                </button>
                                <button type="button" id="publishNow" class="btn btn-success">
                                    <i class="fa fa-paper-plane"></i> Đăng ngay
                                </button>
                            </div>
                        </div>
                        
                        <table id="productTable">
                            <thead>
                                <tr>
                                    <th width="50"></th>
                                    <th width="80">Ảnh</th>
                                    <th>Tên sản phẩm</th>
                                    <th width="120">Giá file gốc</th>
                                    <th width="150">Danh mục</th>
                                    <th width="150">Tags</th>
                                    <th width="100">Trạng thái</th>
                                    <th width="200">Link download</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Products will be dynamically added here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Draft Management -->
            <div class="content-card">
                <h3><i class="fa fa-folder-open"></i> Quản lý bản nháp</h3>
                <div class="row">
                    <div class="col-md-6">
                        <div class="alert alert-info">
                            <strong>Bản nháp hiện tại:</strong> <span id="draftCount"><?php echo $draftCount; ?></span> sản phẩm
                            <br>
                            <small>Bản nháp có thể chứa tối đa 160 sản phẩm (4 lần x 40 sản phẩm)</small>
                        </div>
                    </div>
                    <div class="col-md-6 text-right">
                        <button type="button" id="viewDrafts" class="btn btn-info">
                            <i class="fa fa-eye"></i> Xem bản nháp
                        </button>
                        <button type="button" id="publishAllDrafts" class="btn btn-success">
                            <i class="fa fa-paper-plane"></i> Đăng tất cả bản nháp
                        </button>
                    </div>
                </div>
            </div>

            <!-- Copyright Section -->
            <div class="copyright-section">
                <p>Bản quyền tool thuộc về <span class="rgb-text"><a href="https://zalo.me/0914960029" style="text-decoration: none; color: inherit;">Misty Team</a></span></p>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script src="bulk_upload.js"></script>

    <!-- Draft Modal -->
    <div class="modal fade" id="draftModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-folder-open"></i> Quản lý bản nháp</h4>
                </div>
                <div class="modal-body">
                    <div id="draftList">
                        <!-- Drafts will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Đóng</button>
                    <button type="button" id="publishSelectedDrafts" class="btn btn-success">
                        <i class="fa fa-paper-plane"></i> Đăng sản phẩm đã chọn
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Additional JavaScript for draft management
        document.getElementById('viewDrafts').addEventListener('click', function() {
            loadDraftModal();
            $('#draftModal').modal('show');
        });

        document.getElementById('publishAllDrafts').addEventListener('click', function() {
            if (confirm('Bạn có chắc muốn đăng tất cả bản nháp?')) {
                publishAllDrafts();
            }
        });

        async function loadDraftModal() {
            try {
                const response = await fetch('upload_handler.php?action=get_drafts');
                const result = await response.json();
                
                if (result.success) {
                    renderDraftList(result.drafts);
                } else {
                    alert('Lỗi khi tải bản nháp: ' + result.message);
                }
            } catch (error) {
                alert('Có lỗi xảy ra khi tải bản nháp');
            }
        }

        function renderDraftList(drafts) {
            const draftList = document.getElementById('draftList');
            
            if (drafts.length === 0) {
                draftList.innerHTML = '<p class="text-muted">Không có bản nháp nào.</p>';
                return;
            }
            
            let html = '<div class="table-responsive"><table class="table table-striped">';
            html += '<thead><tr><th><input type="checkbox" id="selectAllDrafts"></th><th>Ảnh</th><th>Tên sản phẩm</th><th>Giá</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead><tbody>';
            
            drafts.forEach(draft => {
                html += `
                    <tr>
                        <td><input type="checkbox" class="draft-checkbox" value="${draft.draft_id}"></td>
                        <td><img src="${draft.image}" style="width: 50px; height: 50px; object-fit: cover;"></td>
                        <td>${draft.title || 'Chưa có tên'}</td>
                        <td>70.000 - 120.000 VND/m²</td>
                        <td>${draft.created_at}</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteDraft('${draft.draft_id}')">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            
            html += '</tbody></table></div>';
            draftList.innerHTML = html;
            
            // Bind select all checkbox
            document.getElementById('selectAllDrafts').addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.draft-checkbox');
                checkboxes.forEach(cb => cb.checked = this.checked);
            });
        }

        async function publishAllDrafts() {
            try {
                const response = await fetch('upload_handler.php?action=get_drafts');
                const result = await response.json();
                
                if (result.success && result.drafts.length > 0) {
                    const draftIds = result.drafts.map(d => d.draft_id);
                    
                    const formData = new FormData();
                    formData.append('action', 'publish_drafts');
                    formData.append('draft_ids', JSON.stringify(draftIds));
                    
                    const publishResponse = await fetch('upload_handler.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const publishResult = await publishResponse.json();
                    
                    if (publishResult.success) {
                        alert(`Đã đăng thành công ${publishResult.count} sản phẩm từ bản nháp`);
                        location.reload();
                    } else {
                        alert('Lỗi khi đăng bản nháp: ' + publishResult.message);
                    }
                } else {
                    alert('Không có bản nháp để đăng');
                }
            } catch (error) {
                alert('Có lỗi xảy ra khi đăng bản nháp');
            }
        }

        async function deleteDraft(draftId) {
            if (confirm('Bạn có chắc muốn xóa bản nháp này?')) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'delete_draft');
                    formData.append('draft_id', draftId);
                    
                    const response = await fetch('upload_handler.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        loadDraftModal(); // Reload the modal
                        // Update draft count
                        const currentCount = parseInt(document.getElementById('draftCount').textContent);
                        document.getElementById('draftCount').textContent = currentCount - 1;
                    } else {
                        alert('Lỗi khi xóa bản nháp: ' + result.message);
                    }
                } catch (error) {
                    alert('Có lỗi xảy ra khi xóa bản nháp');
                }
            }
        }

        document.getElementById('publishSelectedDrafts').addEventListener('click', function() {
            const selectedDrafts = Array.from(document.querySelectorAll('.draft-checkbox:checked'))
                .map(cb => cb.value);
            
            if (selectedDrafts.length === 0) {
                alert('Vui lòng chọn ít nhất 1 bản nháp để đăng');
                return;
            }
            
            if (confirm(`Bạn có chắc muốn đăng ${selectedDrafts.length} bản nháp đã chọn?`)) {
                publishSelectedDrafts(selectedDrafts);
            }
        });

        async function publishSelectedDrafts(draftIds) {
            try {
                const formData = new FormData();
                formData.append('action', 'publish_drafts');
                formData.append('draft_ids', JSON.stringify(draftIds));
                
                const response = await fetch('upload_handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert(`Đã đăng thành công ${result.count} sản phẩm từ bản nháp`);
                    $('#draftModal').modal('hide');
                    location.reload();
                } else {
                    alert('Lỗi khi đăng bản nháp: ' + result.message);
                }
            } catch (error) {
                alert('Có lỗi xảy ra khi đăng bản nháp');
            }
        }

        function formatPrice(price) {
            return new Intl.NumberFormat('vi-VN', {
                style: 'currency',
                currency: 'VND'
            }).format(price);
        }
    </script>
</body>
</html> 