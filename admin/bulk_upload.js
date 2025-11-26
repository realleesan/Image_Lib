// Bulk Upload Tool JavaScript

class BulkUploadTool {
    constructor() {
        this.currentStep = 1;
        this.uploadedImages = [];
        this.selectedImages = [];
        this.products = [];
        this.maxImages = 40;
        this.maxDraftProducts = 160;
        
        this.init();
    }

    init() {
        this.bindEvents();
        this.updateStepNavigation();
        this.loadDraftProducts();
        this.handleBeforeUnload();
    }

    bindEvents() {
        // File input change
        document.getElementById('fileInput').addEventListener('change', (e) => {
            this.handleFileSelect(e.target.files);
        });

        // Drag and drop events
        const uploadArea = document.getElementById('uploadArea');
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            this.handleFileSelect(files);
        });

        // Click upload area (but not on file input itself)
        uploadArea.addEventListener('click', (e) => {
            if (e.target.classList.contains('file-input') || e.target.closest('.file-input')) {
                return; // Don't trigger if clicking on the file input
            }
            document.getElementById('fileInput').click();
        });

        // Step navigation
        document.querySelectorAll('.step-item').forEach((item, index) => {
            item.addEventListener('click', () => {
                if (index + 1 <= this.currentStep) {
                    this.goToStep(index + 1);
                }
            });
        });

        // Bulk actions
        document.getElementById('selectAllImages').addEventListener('click', () => {
            this.toggleSelectAllImages();
        });

        document.getElementById('removeSelectedImages').addEventListener('click', () => {
            this.removeSelectedImages();
        });

        document.getElementById('selectAllProducts').addEventListener('click', () => {
            this.toggleSelectAllProducts();
        });

        // Action buttons
        document.getElementById('continueToStep2').addEventListener('click', () => {
            this.continueToStep2();
        });

        document.getElementById('applyBulkSettings').addEventListener('click', () => {
            this.applyBulkSettings();
        });

        document.getElementById('publishNow').addEventListener('click', () => {
            this.publishProducts();
        });

        document.getElementById('saveDraft').addEventListener('click', () => {
            this.saveDraft();
        });

        // Navigation buttons
        document.getElementById('backToDashboard').addEventListener('click', () => {
            this.navigateBack('dashboard');
        });

        document.getElementById('backToProducts').addEventListener('click', () => {
            this.navigateBack('products');
        });

        // Remove images and image checkboxes
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('image-remove') || e.target.closest('.image-remove')) {
                const imageItem = e.target.closest('.image-item');
                if (imageItem) {
                    const imageId = imageItem.dataset.id;
                    console.log('Removing image:', imageId);
                    this.removeImage(imageId);
                }
            }
            
            if (e.target.classList.contains('image-checkbox') || e.target.closest('.image-checkbox')) {
                const imageItem = e.target.closest('.image-item');
                if (imageItem) {
                    const imageId = imageItem.dataset.id;
                    console.log('Toggling image selection:', imageId);
                    this.toggleImageSelection(imageId);
                }
            }
        });

        // Prevent event bubbling for product checkboxes
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('product-checkbox')) {
                e.stopPropagation();
            }
        });

        // Product checkboxes - use event delegation for dynamically created elements
        document.addEventListener('change', (e) => {
            if (e.target.classList.contains('product-checkbox')) {
                console.log('Product checkbox changed:', e.target.checked);
                // Let the default checkbox behavior work, just update count
                setTimeout(() => this.updateProductCount(), 0);
            }
        });



        // Form inputs
        document.addEventListener('input', (e) => {
            if (e.target.classList.contains('form-control')) {
                this.updateProductPreview();
            }
        });
    }

    async handleFileSelect(files) {
        const imageFiles = Array.from(files).filter(file => 
            file.type.startsWith('image/')
        );

        if (imageFiles.length === 0) {
            this.showAlert('Vui lòng chọn file ảnh hợp lệ', 'warning');
            return;
        }

        if (this.uploadedImages.length + imageFiles.length > this.maxImages) {
            this.showAlert(`Chỉ có thể upload tối đa ${this.maxImages} ảnh`, 'warning');
            return;
        }

        // Show upload progress
        const uploadProgress = document.querySelector('.upload-progress');
        const progressBar = document.querySelector('.progress-bar');
        const progressText = document.querySelector('.progress-text');
        
        uploadProgress.style.display = 'block';
        progressBar.style.width = '0%';
        progressText.textContent = 'Đang upload...';

        try {
            const formData = new FormData();
            imageFiles.forEach(file => {
                formData.append('images[]', file);
            });

            const response = await fetch('upload_handler.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                // Add uploaded images to the list
                result.files.forEach((file, index) => {
                    // Use a more unique ID generation to avoid conflicts
                    const imageId = Date.now() + Math.random() * 1000 + index;
                    this.uploadedImages.push({
                        id: imageId,
                        file: file,
                        url: '../' + file.path,
                        name: file.original_name,
                        size: file.size
                    });
                });

                this.renderImageGrid();
                this.showAlert(`Đã upload thành công ${result.count} ảnh`, 'success');
            } else {
                this.showAlert('Lỗi upload: ' + result.message, 'danger');
            }
        } catch (error) {
            this.showAlert('Có lỗi xảy ra khi upload ảnh', 'danger');
        } finally {
            uploadProgress.style.display = 'none';
        }
    }

    renderImageGrid() {
        const imageGrid = document.getElementById('imageGrid');
        imageGrid.innerHTML = '';

        this.uploadedImages.forEach(image => {
            const imageItem = document.createElement('div');
            imageItem.className = 'image-item fade-in';
            imageItem.dataset.id = image.id;
            
            // Check if this image is selected - convert to numbers for comparison
            const numericImageId = Number(image.id);
            const isSelected = this.selectedImages.some(id => Number(id) === numericImageId);
            const checkboxClass = isSelected ? 'image-checkbox checked' : 'image-checkbox';
            
            imageItem.innerHTML = `
                <img src="${image.url}" alt="${image.name}" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjVGNUY1Ii8+CjxwYXRoIGQ9Ik0xMDAgNjBDMTEwLjQ1NyA2MCAxMTkgNjguNTQzIDEyMCA3OVYxMjFDMTE5IDEzMS40NTcgMTEwLjQ1NyAxNDAgMTAwIDE0MEM4OS41NDMgMTQwIDgxIDEzMS40NTcgODAgMTIxVjc5QzgxIDY4LjU0MyA4OS41NDMgNjAgMTAwIDYwWiIgZmlsbD0iI0NDQ0NDQyIvPgo8L3N2Zz4K'">
                <div class="image-overlay">
                    <div class="${checkboxClass}" title="Chọn ảnh" style="cursor: pointer;"></div>
                    <div class="image-remove" title="Xóa ảnh" style="cursor: pointer;">
                        <i class="fa fa-times"></i>
                    </div>
                </div>
            `;
            
            imageGrid.appendChild(imageItem);
        });

        this.updateImageCount();
        
        // Update select all button text
        const selectAllBtn = document.getElementById('selectAllImages');
        if (this.selectedImages.length === this.uploadedImages.length && this.uploadedImages.length > 0) {
            selectAllBtn.textContent = 'Bỏ chọn tất cả';
        } else {
            selectAllBtn.textContent = 'Chọn tất cả';
        }
    }

    async removeImage(imageId) {
        // Find the image to be deleted
        const imageToDelete = this.uploadedImages.find(img => img.id == imageId);
        
        // Remove from arrays
        this.uploadedImages = this.uploadedImages.filter(img => img.id != imageId);
        this.selectedImages = this.selectedImages.filter(id => id != imageId);
        
        // Delete file from server
        if (imageToDelete) {
            try {
                const formData = new FormData();
                formData.append('action', 'delete_images');
                formData.append('image_paths', JSON.stringify([imageToDelete.file.path]));
                
                const response = await fetch('upload_handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    console.log('Deleted file from server:', imageToDelete.file.path);
                } else {
                    console.error('Failed to delete file from server:', result.message);
                }
            } catch (error) {
                console.error('Error deleting file from server:', error);
            }
        }
        
        this.renderImageGrid();
        this.showAlert('Đã xóa ảnh', 'success');
    }

    toggleImageSelection(imageId) {
        const imageItem = document.querySelector(`[data-id="${imageId}"]`);
        if (!imageItem) return;
        
        const checkbox = imageItem.querySelector('.image-checkbox');
        // Convert to number for consistent comparison
        const numericImageId = Number(imageId);
        const isSelected = this.selectedImages.some(id => Number(id) === numericImageId);
        
        if (isSelected) {
            this.selectedImages = this.selectedImages.filter(id => Number(id) !== numericImageId);
            checkbox.classList.remove('checked');
        } else {
            this.selectedImages.push(numericImageId);
            checkbox.classList.add('checked');
        }
        
        this.updateImageCount();
        
        // Update select all button text
        const selectAllBtn = document.getElementById('selectAllImages');
        if (this.selectedImages.length === this.uploadedImages.length && this.uploadedImages.length > 0) {
            selectAllBtn.textContent = 'Bỏ chọn tất cả';
        } else {
            selectAllBtn.textContent = 'Chọn tất cả';
        }
    }

    toggleSelectAllImages() {
        const selectAllBtn = document.getElementById('selectAllImages');
        const isAllSelected = this.selectedImages.length === this.uploadedImages.length;
        
        if (isAllSelected) {
            this.selectedImages = [];
            document.querySelectorAll('.image-checkbox').forEach(cb => cb.classList.remove('checked'));
            selectAllBtn.textContent = 'Chọn tất cả';
        } else {
            // Convert to numbers for consistency
            this.selectedImages = this.uploadedImages.map(img => Number(img.id));
            document.querySelectorAll('.image-checkbox').forEach(cb => cb.classList.add('checked'));
            selectAllBtn.textContent = 'Bỏ chọn tất cả';
        }
        
        this.updateImageCount();
    }

    async removeSelectedImages() {
        if (this.selectedImages.length === 0) {
            this.showAlert('Vui lòng chọn ít nhất 1 ảnh để xóa', 'warning');
            return;
        }

        const selectedCount = this.selectedImages.length;
        if (confirm(`Bạn có chắc chắn muốn xóa ${selectedCount} ảnh đã chọn?`)) {
            // Debug: Log the arrays before filtering
            console.log('Before deletion:');
            console.log('selectedImages:', this.selectedImages);
            console.log('uploadedImages IDs:', this.uploadedImages.map(img => img.id));
            
            // Get the images to be deleted
            const selectedIds = this.selectedImages.map(id => Number(id));
            const imagesToDelete = this.uploadedImages.filter(img => selectedIds.includes(Number(img.id)));
            
            // Remove selected images from the array
            this.uploadedImages = this.uploadedImages.filter(img => !selectedIds.includes(Number(img.id)));
            
            // Delete files from server
            if (imagesToDelete.length > 0) {
                try {
                    const imagePaths = imagesToDelete.map(img => img.file.path);
                    const formData = new FormData();
                    formData.append('action', 'delete_images');
                    formData.append('image_paths', JSON.stringify(imagePaths));
                    
                    const response = await fetch('upload_handler.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        console.log(`Deleted ${result.deleted_count} files from server`);
                        if (result.errors && result.errors.length > 0) {
                            console.warn('Some files could not be deleted:', result.errors);
                        }
                    } else {
                        console.error('Failed to delete files from server:', result.message);
                    }
                } catch (error) {
                    console.error('Error deleting files from server:', error);
                }
            }
            
            // Debug: Log the result
            console.log('After deletion:');
            console.log('Remaining uploadedImages:', this.uploadedImages.length);
            
            this.selectedImages = [];
            this.renderImageGrid();
            this.showAlert(`Đã xóa ${selectedCount} ảnh đã chọn`, 'success');
        }
    }

    updateImageCount() {
        const countElement = document.getElementById('imageCount');
        if (countElement) {
            countElement.textContent = `${this.selectedImages.length}/${this.uploadedImages.length}`;
        }
    }

    continueToStep2() {
        if (this.selectedImages.length === 0) {
            this.showAlert('Vui lòng chọn ít nhất 1 ảnh để tiếp tục', 'warning');
            return;
        }

        console.log('Debug: continueToStep2 - selectedImages:', this.selectedImages);
        console.log('Debug: continueToStep2 - uploadedImages count:', this.uploadedImages.length);

        this.currentStep = 2;
        this.updateStepNavigation();
        this.showStep(2);
        this.initializeProducts();
    }

    initializeProducts() {
        const additionalImagesInput = document.getElementById('bulkAdditionalImages');
        const additionalImages = additionalImagesInput ? additionalImagesInput.files : [];
        
        console.log('Debug: selectedImages:', this.selectedImages);
        console.log('Debug: uploadedImages:', this.uploadedImages);
        
        this.products = this.selectedImages.map((imageId, index) => {
            // Convert imageId to number for consistent comparison
            const numericImageId = Number(imageId);
            const image = this.uploadedImages.find(img => Number(img.id) === numericImageId);
            
            console.log('Debug: Looking for imageId:', numericImageId, 'Found:', image);
            
            if (!image) {
                console.error('Image not found for ID:', numericImageId);
                return null;
            }
            
            return {
                id: imageId,
                image: image.url, // Use image.url for display (has ../ prefix)
                imagePath: image.file.path, // Use file.path for database (relative path)
                title: '',
                description: '',
                original_price: '',
                download_link: '',
                categories: [],
                tags: '',
                is_hot: false,
                is_new: false,
                isMainImage: true,
                additionalImages: []
            };
        }).filter(product => product !== null); // Remove any null products

        // Add additional images to all products if provided
        if (additionalImages.length > 0) {
            this.products.forEach(product => {
                product.additionalImages = Array.from(additionalImages).map(file => file.name);
            });
        }

        console.log('Debug: Final products:', this.products);
        this.renderProductTable();
    }

    renderProductTable() {
        const tableBody = document.querySelector('#productTable tbody');
        tableBody.innerHTML = '';

        console.log('Debug: renderProductTable - products count:', this.products.length);
        console.log('Debug: renderProductTable - products:', this.products);

        this.products.forEach(product => {
            console.log('Debug: Rendering product:', product);
            
            const row = document.createElement('tr');
            row.dataset.id = product.id;
            row.className = 'fade-in';
            
            row.innerHTML = `
                <td>
                    <input type="checkbox" class="product-checkbox" style="cursor: pointer;">
                </td>
                <td>
                    <img src="${product.image}" class="product-image-small" alt="Product">
                </td>
                <td>
                    <input type="text" class="form-control" placeholder="Tên sản phẩm" 
                           value="${product.title}" data-field="title">
                </td>
                <td>
                    <input type="number" class="form-control" placeholder="Giá file gốc" 
                           value="${product.original_price || ''}" data-field="original_price">
                </td>
                <td>
                    <select class="form-control" data-field="categories" multiple>
                        <option value="1">Background</option>
                        <option value="2">Cô gái</option>
                        <option value="3">Châu Phi</option>
                        <option value="4">Đường phố</option>
                        <option value="5">Grafiti</option>
                        <option value="6">Hiphop</option>
                        <option value="7">Hoa lá</option>
                        <option value="8">Nhật Bản</option>
                        <option value="9">Quán ăn</option>
                        <option value="10">Rừng rậm</option>
                        <option value="11">Thiên nhiên</option>
                        <option value="12">Thổ dân</option>
                        <option value="13">Trà sữa</option>
                        <option value="14">Trừu tượng</option>
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control" placeholder="Tags" 
                           value="${product.tags}" data-field="tags">
                </td>
                <td>
                    <label>
                        <input type="checkbox" ${product.is_hot ? 'checked' : ''} data-field="is_hot">
                        Hot
                    </label>
                    <br>
                    <label>
                        <input type="checkbox" ${product.is_new ? 'checked' : ''} data-field="is_new">
                        New
                    </label>
                </td>
                <td>
                    <input type="url" class="form-control" placeholder="Link download" 
                           value="${product.download_link}" data-field="download_link">
                </td>
            `;
            
            tableBody.appendChild(row);
        });

        this.updateProductCount();
    }

    applyBulkSettings() {
        const bulkSettings = {
            title: document.getElementById('bulkTitle').value,
            description: document.getElementById('bulkDescription').value,
            original_price: document.getElementById('bulkOriginalPrice').value,
            tags: document.getElementById('bulkTags').value,
            download_link: document.getElementById('bulkDownloadLink').value,
            is_hot: document.getElementById('bulkIsHot').checked,
            is_new: document.getElementById('bulkIsNew').checked,
            categories: Array.from(document.querySelectorAll('#bulkCategories input:checked')).map(cb => cb.value)
        };

        this.products.forEach(product => {
            if (bulkSettings.title) product.title = bulkSettings.title;
            if (bulkSettings.description) product.description = bulkSettings.description;
            if (bulkSettings.original_price) product.original_price = bulkSettings.original_price;
            if (bulkSettings.tags) product.tags = bulkSettings.tags;
            if (bulkSettings.download_link) product.download_link = bulkSettings.download_link;
            product.is_hot = bulkSettings.is_hot;
            product.is_new = bulkSettings.is_new;
            product.categories = bulkSettings.categories;
        });

        this.renderProductTable();
        this.showAlert('Đã áp dụng cài đặt hàng loạt', 'success');
    }

    updateProductPreview() {
        // Update product data from form inputs
        document.querySelectorAll('#productTable input').forEach(input => {
            const row = input.closest('tr');
            const productId = row.dataset.id;
            const field = input.dataset.field;
            const product = this.products.find(p => p.id == productId);
            
            if (product && field) {
                if (input.type === 'checkbox') {
                    product[field] = input.checked;
                } else {
                    product[field] = input.value;
                }
            }
        });
    }



    toggleSelectAllProducts() {
        const selectAllBtn = document.getElementById('selectAllProducts');
        const checkboxes = document.querySelectorAll('.product-checkbox');
        const isAllSelected = Array.from(checkboxes).every(cb => cb.checked);
        
        checkboxes.forEach(cb => {
            cb.checked = !isAllSelected;
        });
        
        selectAllBtn.textContent = isAllSelected ? 'Chọn tất cả' : 'Bỏ chọn tất cả';
        this.updateProductCount();
    }

    updateProductCount() {
        const selectedCount = document.querySelectorAll('.product-checkbox:checked').length;
        const totalCount = this.products.length;
        const countElement = document.getElementById('productCount');
        
        if (countElement) {
            countElement.textContent = `${selectedCount}/${totalCount}`;
        }
    }

    async publishProducts() {
        const selectedProducts = this.getSelectedProducts();
        
        if (selectedProducts.length === 0) {
            this.showAlert('Vui lòng chọn ít nhất 1 sản phẩm để đăng', 'warning');
            return;
        }

        this.showLoading('Đang đăng sản phẩm...');

        try {
            const formData = new FormData();
            formData.append('action', 'publish');
            formData.append('products', JSON.stringify(selectedProducts));

            const response = await fetch('upload_handler.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                this.showAlert(`Đã đăng thành công ${result.count} sản phẩm`, 'success');
                this.removePublishedProducts(selectedProducts);
            } else {
                this.showAlert(result.message || 'Có lỗi xảy ra', 'danger');
            }
        } catch (error) {
            this.showAlert('Có lỗi xảy ra khi đăng sản phẩm', 'danger');
        }

        this.hideLoading();
    }

    async saveDraft() {
        const selectedProducts = this.getSelectedProducts();
        
        if (selectedProducts.length === 0) {
            this.showAlert('Vui lòng chọn ít nhất 1 sản phẩm để lưu', 'warning');
            return;
        }

        this.showLoading('Đang lưu bản nháp...');

        try {
            const formData = new FormData();
            formData.append('action', 'save_draft');
            formData.append('products', JSON.stringify(selectedProducts));

            const response = await fetch('upload_handler.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                this.showAlert(`Đã lưu ${result.count} sản phẩm vào bản nháp`, 'success');
                this.removePublishedProducts(selectedProducts);
                this.loadDraftProducts();
            } else {
                this.showAlert(result.message || 'Có lỗi xảy ra', 'danger');
            }
        } catch (error) {
            this.showAlert('Có lỗi xảy ra khi lưu bản nháp', 'danger');
        }

        this.hideLoading();
    }

    getSelectedProducts() {
        const selectedIds = Array.from(document.querySelectorAll('.product-checkbox:checked'))
            .map(cb => cb.closest('tr').dataset.id);
        
        return this.products.filter(product => selectedIds.includes(product.id.toString()))
            .map(product => ({
                ...product,
                image: product.imagePath, // Use imagePath for database, not image (display URL)
                additionalImages: product.additionalImages || []
            }));
    }

    removePublishedProducts(products) {
        const productIds = products.map(p => p.id);
        this.products = this.products.filter(p => !productIds.includes(p.id));
        this.renderProductTable();
    }

    async loadDraftProducts() {
        try {
            const response = await fetch('upload_handler.php?action=get_drafts');
            const result = await response.json();
            
            if (result.success) {
                const draftCount = result.drafts.length;
                const draftElement = document.getElementById('draftCount');
                if (draftElement) {
                    draftElement.textContent = draftCount;
                }
            }
        } catch (error) {
            console.error('Error loading draft products:', error);
        }
    }

    goToStep(step) {
        this.currentStep = step;
        this.updateStepNavigation();
        this.showStep(step);
    }

    updateStepNavigation() {
        document.querySelectorAll('.step-item').forEach((item, index) => {
            const stepNumber = index + 1;
            item.classList.remove('active', 'completed');
            
            if (stepNumber === this.currentStep) {
                item.classList.add('active');
            } else if (stepNumber < this.currentStep) {
                item.classList.add('completed');
            }
        });
    }

    showStep(step) {
        document.querySelectorAll('.step-content').forEach((content, index) => {
            content.style.display = (index + 1 === step) ? 'block' : 'none';
        });
    }

    showLoading(message = 'Đang xử lý...') {
        const overlay = document.createElement('div');
        overlay.className = 'loading-overlay';
        overlay.innerHTML = `
            <div class="text-center">
                <div class="loading-spinner"></div>
                <div class="loading-text">${message}</div>
            </div>
        `;
        document.body.appendChild(overlay);
    }

    hideLoading() {
        const overlay = document.querySelector('.loading-overlay');
        if (overlay) {
            overlay.remove();
        }
    }

    showAlert(message, type = 'info') {
        const alertContainer = document.getElementById('alertContainer');
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} fade-in`;
        alert.innerHTML = `
            <button type="button" class="close" onclick="this.parentElement.remove()">
                <span>&times;</span>
            </button>
            ${message}
        `;
        
        alertContainer.appendChild(alert);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (alert.parentElement) {
                alert.remove();
            }
        }, 5000);
    }

    // RGB effect for copyright
    async navigateBack(destination) {
        if (this.uploadedImages.length > 0) {
            if (confirm('Bạn có chắc chắn muốn rời khỏi trang này? Tất cả ảnh đã upload sẽ bị xóa.')) {
                await this.clearUploadedImages();
                this.redirectTo(destination);
            }
        } else {
            this.redirectTo(destination);
        }
    }

    async clearUploadedImages() {
        // Delete all files from server
        if (this.uploadedImages.length > 0) {
            try {
                const imagePaths = this.uploadedImages.map(img => img.file.path);
                const formData = new FormData();
                formData.append('action', 'delete_images');
                formData.append('image_paths', JSON.stringify(imagePaths));
                
                const response = await fetch('upload_handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    console.log(`Deleted ${result.deleted_count} files from server`);
                } else {
                    console.error('Failed to delete files from server:', result.message);
                }
            } catch (error) {
                console.error('Error deleting files from server:', error);
            }
        }
        
        this.uploadedImages = [];
        this.selectedImages = [];
        this.renderImageGrid();
    }

    handleBeforeUnload() {
        this.beforeUnloadHandler = (e) => {
            if (this.uploadedImages.length > 0) {
                e.preventDefault();
                e.returnValue = 'Bạn có chắc chắn muốn rời khỏi trang này? Tất cả ảnh đã upload sẽ bị mất.';
                return e.returnValue;
            }
        };
        window.addEventListener('beforeunload', this.beforeUnloadHandler);
    }

    redirectTo(destination) {
        // Remove beforeunload listener to avoid confirmation dialog
        if (this.beforeUnloadHandler) {
            window.removeEventListener('beforeunload', this.beforeUnloadHandler);
        }
        
        switch (destination) {
            case 'dashboard':
                window.location.href = 'dashboard.php';
                break;
            case 'products':
                window.location.href = 'products.php';
                break;
            default:
                window.location.href = 'dashboard.php';
        }
    }

    initRGBEffect() {
        const rgbText = document.querySelector('.rgb-text');
        if (rgbText) {
            let hue = 0;
            
            function updateColor() {
                hue = (hue + 1) % 360;
                rgbText.style.color = `hsl(${hue}, 100%, 50%)`;
                requestAnimationFrame(updateColor);
            }
            
            updateColor();
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    const bulkUploadTool = new BulkUploadTool();
    bulkUploadTool.initRGBEffect();
    
    // Make it globally accessible
    window.bulkUploadTool = bulkUploadTool;
});

// Utility functions
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function validateImageFile(file) {
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    const maxSize = 10 * 1024 * 1024; // 10MB
    
    if (!allowedTypes.includes(file.type)) {
        return { valid: false, message: 'Chỉ chấp nhận file ảnh (JPG, PNG, GIF, WEBP)' };
    }
    
    if (file.size > maxSize) {
        return { valid: false, message: 'File quá lớn (tối đa 10MB)' };
    }
    
    return { valid: true };
}

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = BulkUploadTool;
} 