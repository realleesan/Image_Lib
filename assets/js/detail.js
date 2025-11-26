// Global variables
let selectedOption = 'print';
let selectedPrice = 0;
let selectedMaterialId = null;
let selectedMaterialPrice = 0;

// Function to select purchase option
function selectOption(option) {
    console.log('selectOption called with:', option);
    
    // Remove selected class from all options
    document.querySelectorAll('.option-card').forEach(card => {
        card.classList.remove('selected');
    });
    
    // Get the purchase button
    const purchaseButton = document.getElementById('purchaseButton');
    
    // Add selected class to clicked option
    if (option === 'print') {
        const printOption = document.getElementById('printOption');
        if (printOption) {
            printOption.classList.add('selected');
            selectedOption = 'print';
            // For print option, we don't use base price from database
            selectedPrice = 0; // Price is hardcoded in the UI
            console.log('Print option selected, price:', selectedPrice);
            
            // Change button text to "Tư vấn đặt in"
            if (purchaseButton) {
                purchaseButton.textContent = 'Tư vấn đặt in';
            }
        }
    } else if (option === 'file') {
        const fileOption = document.getElementById('fileOption');
        if (fileOption) {
            fileOption.classList.add('selected');
            selectedOption = 'file';
            selectedPrice = parseFloat(fileOption.getAttribute('data-base-price'));
            console.log('File option selected, price:', selectedPrice);
            
            // Change button text to "Mua ngay"
            if (purchaseButton) {
                purchaseButton.textContent = 'Mua ngay';
            }
        }
    }
}

// Function to open purchase modal
function openPurchaseModal() {
    console.log('openPurchaseModal called, selectedOption:', selectedOption, 'selectedPrice:', selectedPrice);
    
    // Check if material is selected for print option
    if (selectedOption === 'print') {
        const materialSelect = document.getElementById('materialSelect');
        if (!materialSelect.value) {
            showNotification('Vui lòng chọn chất liệu', 'warning');
            return;
        }
    }
    
    // Update modal content based on selected option
    const purchaseTypeText = document.getElementById('purchaseTypeText');
    const purchaseType = document.getElementById('purchaseType');
    const purchasePrice = document.getElementById('purchasePrice');
    const quantityGroup = document.getElementById('quantityGroup');
    const printButtons = document.getElementById('printButtons');
    const fileButtons = document.getElementById('fileButtons');
    
    if (selectedOption === 'print') {
        purchaseTypeText.textContent = 'Đặt in tranh';
        purchaseType.value = 'print';
        // Hide quantity for print orders and show price per m²
        quantityGroup.style.display = 'none';
        
        // Show material info if selected
        const materialInfo = document.getElementById('materialInfo');
        const selectedMaterialName = document.getElementById('selectedMaterialName');
        if (selectedMaterialId && selectedMaterialPrice > 0) {
            purchasePrice.textContent = formatPrice(selectedMaterialPrice) + '/m²';
            // Show material info
            materialInfo.style.display = 'block';
            const materialSelect = document.getElementById('materialSelect');
            const selectedOption = materialSelect.options[materialSelect.selectedIndex];
            selectedMaterialName.textContent = selectedOption.text;
        } else {
            // Get price range from the display
            const printPriceElement = document.getElementById('printPrice');
            purchasePrice.textContent = printPriceElement ? printPriceElement.textContent : '70.000 - 120.000 VND/m²';
            materialInfo.style.display = 'none';
        }
        
        // Update total price to match purchase price
        document.getElementById('totalPrice').textContent = purchasePrice.textContent;
        
        // Show print buttons, hide file buttons
        printButtons.style.display = 'block';
        fileButtons.style.display = 'none';
    } else {
        purchaseTypeText.textContent = 'Mua file gốc';
        purchaseType.value = 'file';
        // Hide quantity for file orders (always 1)
        quantityGroup.style.display = 'none';
        // Hide material info for file orders
        document.getElementById('materialInfo').style.display = 'none';
        // Set quantity to 1 for file orders
        const quantityInput = document.getElementById('quantity');
        if (quantityInput) {
            quantityInput.value = 1;
        }
        purchasePrice.textContent = formatPrice(selectedPrice);
        // Show file buttons, hide print buttons
        printButtons.style.display = 'none';
        fileButtons.style.display = 'block';
    }
    
    // Update total price
    updateTotalPrice();
    
    // Show modal
    $('#purchaseModal').modal('show');
}

// Function to update total price
function updateTotalPrice() {
    if (selectedOption === 'print') {
        // For print orders, show selected material price or range
        if (selectedMaterialId && selectedMaterialPrice > 0) {
            document.getElementById('totalPrice').textContent = formatPrice(selectedMaterialPrice) + '/m²';
        } else {
            // Get price range from the display
            const printPriceElement = document.getElementById('printPrice');
            document.getElementById('totalPrice').textContent = printPriceElement ? printPriceElement.textContent : '70.000 - 120.000 VND/m²';
        }
    } else {
        // For file orders, calculate total based on quantity
        const quantity = parseInt(document.getElementById('quantity').value) || 1;
        const totalPrice = selectedPrice * quantity;
        document.getElementById('totalPrice').textContent = formatPrice(totalPrice);
    }
    
    // Update modal price display if modal is open
    const modalPrice = document.getElementById('purchasePrice');
    if (modalPrice) {
        if (selectedOption === 'print') {
            if (selectedMaterialId && selectedMaterialPrice > 0) {
                modalPrice.textContent = formatPrice(selectedMaterialPrice) + '/m²';
            } else {
                const printPriceElement = document.getElementById('printPrice');
                modalPrice.textContent = printPriceElement ? printPriceElement.textContent : '70.000 - 120.000 VND/m²';
            }
        } else {
            modalPrice.textContent = formatPrice(selectedPrice);
        }
    }
}

// Function to add product to cart
function addToCart() {
    const quantity = parseInt(document.getElementById('quantity').value) || 1;
    const purchaseType = document.getElementById('purchaseType').value;
    const productId = document.querySelector('input[name="product_id"]').value;
    
    // Show loading state
    const addToCartBtn = event.target;
    const originalText = addToCartBtn.textContent;
    addToCartBtn.textContent = 'Đang thêm...';
    addToCartBtn.disabled = true;
    
    // Prepare data for AJAX request
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('purchase_type', purchaseType);
    formData.append('quantity', quantity);
    
    // Send AJAX request
    fetch('/them-vao-gio', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Reset button state
        addToCartBtn.textContent = originalText;
        addToCartBtn.disabled = false;
        
        if (data.success) {
            // Show success message
            showNotification(data.message, 'success');
            
            // Update cart count in header if exists
            updateCartCount(data.cart_count);
            
            // Close modal
            $('#purchaseModal').modal('hide');
            
            // Show additional message about checking cart
            setTimeout(() => {
                showNotification('Bạn có thể kiểm tra giỏ hàng tại phần "Tài khoản" ở header', 'info');
            }, 2000);
            
        } else {
            if (data.redirect) {
                // Redirect to login page if not logged in
                showNotification(data.message, 'warning');
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 2000);
            } else {
                // Show error message
                showNotification(data.message, 'error');
            }
        }
    })
    .catch(error => {
        // Reset button state
        addToCartBtn.textContent = originalText;
        addToCartBtn.disabled = false;
        
        // Show error message
        showNotification('Có lỗi xảy ra, vui lòng thử lại', 'error');
        console.error('Error:', error);
    });
}

// Function to buy now (redirect to checkout)
function buyNow() {
    const quantity = parseInt(document.getElementById('quantity').value) || 1;
    const purchaseType = document.getElementById('purchaseType').value;
    const productId = document.querySelector('input[name="product_id"]').value;
    
    // Show loading state
    const buyNowBtn = event.target;
    const originalText = buyNowBtn.textContent;
    buyNowBtn.textContent = 'Đang xử lý...';
    buyNowBtn.disabled = true;
    
    // Create order without requiring login
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('purchase_type', purchaseType);
    formData.append('quantity', quantity);
    formData.append('action', 'buy_now');
    
    // Send AJAX request
    fetch('/them-vao-gio', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Reset button state
        buyNowBtn.textContent = originalText;
        buyNowBtn.disabled = false;
        
        if (data.success) {
            // Close modal
            $('#purchaseModal').modal('hide');
            
            // Redirect to checkout with order_id for multi-device support
            if (data.order_id) {
                window.location.href = '/gio-hang?order_id=' + data.order_id;
            } else {
                window.location.href = '/gio-hang';
            }
            
        } else {
            // Show error message
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        // Reset button state
        buyNowBtn.textContent = originalText;
        buyNowBtn.disabled = false;
        
        // Show error message
        showNotification('Có lỗi xảy ra, vui lòng thử lại', 'error');
        console.error('Error:', error);
    });
}

// Function to consult via Zalo
function consultZalo() {
    const productId = document.querySelector('input[name="product_id"]').value;
    const purchaseType = document.getElementById('purchaseType').value;
    
    // Show loading state
    const zaloBtn = event.target;
    const originalText = zaloBtn.textContent;
    zaloBtn.textContent = 'Đang xử lý...';
    zaloBtn.disabled = true;
    
    // Create order without requiring login
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('purchase_type', purchaseType);
    formData.append('consult_type', 'zalo');
    formData.append('action', 'consult_only');
    
    // Add material_id if selected
    if (selectedMaterialId) {
        formData.append('material_id', selectedMaterialId);
    }
    
    // Send AJAX request to create order
    fetch('/them-vao-gio', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Reset button state
        zaloBtn.textContent = originalText;
        zaloBtn.disabled = false;
        
        if (data.success) {
            // Close modal
            $('#purchaseModal').modal('hide');
            
            // Show success message
            showNotification('Đã tạo đơn hàng tư vấn', 'success');
            
            // Redirect to Zalo
            const zaloLink = 'https://zalo.me/0934493670';
            window.open(zaloLink, '_blank');
            
        } else {
            // Show error message
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        // Reset button state
        zaloBtn.textContent = originalText;
        zaloBtn.disabled = false;
        
        // Show error message
        showNotification('Có lỗi xảy ra, vui lòng thử lại', 'error');
        console.error('Error:', error);
    });
}

// Function to consult via Facebook
function consultFacebook() {
    const productId = document.querySelector('input[name="product_id"]').value;
    const purchaseType = document.getElementById('purchaseType').value;
    
    // Show loading state
    const fbBtn = event.target;
    const originalText = fbBtn.textContent;
    fbBtn.textContent = 'Đang xử lý...';
    fbBtn.disabled = true;
    
    // Create order without requiring login
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('purchase_type', purchaseType);
    formData.append('consult_type', 'facebook');
    formData.append('action', 'consult_only');
    
    // Add material_id if selected
    if (selectedMaterialId) {
        formData.append('material_id', selectedMaterialId);
    }
    
    // Send AJAX request to create order
    fetch('/them-vao-gio', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Reset button state
        fbBtn.textContent = originalText;
        fbBtn.disabled = false;
        
        if (data.success) {
            // Close modal
            $('#purchaseModal').modal('hide');
            
            // Show success message
            showNotification('Đã tạo đơn hàng tư vấn', 'success');
            
            // Redirect to Facebook
            const fbLink = 'https://www.messenger.com/t/103458725765147/?messaging_source=source%3Apages%3Amessage_shortlink&source_id=1441792&recurring_notification=0';
            window.open(fbLink, '_blank');
            
        } else {
            // Show error message
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        // Reset button state
        fbBtn.textContent = originalText;
        fbBtn.disabled = false;
        
        // Show error message
        showNotification('Có lỗi xảy ra, vui lòng thử lại', 'error');
        console.error('Error:', error);
    });
}

// Function to show notification
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span class="notification-message">${message}</span>
            <button class="notification-close" onclick="this.parentElement.parentElement.remove()">&times;</button>
        </div>
    `;
    
    // Add styles if not already added
    if (!document.getElementById('notification-styles')) {
        const style = document.createElement('style');
        style.id = 'notification-styles';
        style.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                max-width: 400px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                animation: slideIn 0.3s ease-out;
            }
            .notification-success {
                background: #d4edda;
                border: 1px solid #c3e6cb;
                color: #155724;
            }
            .notification-error {
                background: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
            }
            .notification-warning {
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                color: #856404;
            }
            .notification-info {
                background: #d1ecf1;
                border: 1px solid #bee5eb;
                color: #0c5460;
            }
            .notification-content {
                padding: 15px 20px;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .notification-message {
                flex: 1;
                margin-right: 10px;
            }
            .notification-close {
                background: none;
                border: none;
                font-size: 18px;
                cursor: pointer;
                color: inherit;
                opacity: 0.7;
            }
            .notification-close:hover {
                opacity: 1;
            }
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    // Add notification to page
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Function to update cart count in header
function updateCartCount(count) {
    // Look for cart count element in header
    const cartCountElement = document.querySelector('.cart-count');
    if (cartCountElement) {
        cartCountElement.textContent = count;
        cartCountElement.style.display = count > 0 ? 'inline' : 'none';
    }

}

// Function to format price (if not already defined)
function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(price);
}

// Function to copy product information
function copyProductInfo() {
    const productTitle = document.getElementById('modalProductTitle').textContent;
    const productId = document.querySelector('input[name="product_id"]').value;
    const purchaseType = document.getElementById('purchaseTypeText').textContent;
    const price = document.getElementById('purchasePrice').textContent;
    const totalPrice = document.getElementById('totalPrice').textContent;
    
    let materialInfo = '';
    const materialInfoDiv = document.getElementById('materialInfo');
    if (materialInfoDiv.style.display !== 'none') {
        const materialName = document.getElementById('selectedMaterialName').textContent;
        materialInfo = `\nChất liệu: ${materialName}`;
    }
    
    const infoText = `Thông tin sản phẩm:
Tên sản phẩm: ${productTitle}
Mã sản phẩm: ${productId}
Loại mua: ${purchaseType}${materialInfo}
Giá: ${price}
Tổng cộng: ${totalPrice}

Tôi muốn đặt mua sản phẩm này. Vui lòng tư vấn thêm.`;
    
    // Copy to clipboard
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(infoText).then(() => {
            showNotification('Đã copy thông tin sản phẩm vào clipboard!', 'success');
        }).catch(() => {
            fallbackCopyTextToClipboard(infoText);
        });
    } else {
        fallbackCopyTextToClipboard(infoText);
    }
}

// Fallback copy function for older browsers
function fallbackCopyTextToClipboard(text) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.top = '0';
    textArea.style.left = '0';
    textArea.style.position = 'fixed';
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            showNotification('Đã copy thông tin sản phẩm vào clipboard!', 'success');
        } else {
            showNotification('Không thể copy thông tin. Vui lòng copy thủ công.', 'warning');
        }
    } catch (err) {
        showNotification('Không thể copy thông tin. Vui lòng copy thủ công.', 'warning');
    }
    
    document.body.removeChild(textArea);
}

// Gallery functionality
let currentImageIndex = 0;
let productImages = [];

// Function to initialize gallery
function initializeGallery() {
    // Get all thumbnail items
    const thumbnailItems = document.querySelectorAll('.thumbnail-item');
    if (thumbnailItems.length === 0) return;
    
    // Store image URLs (main image + additional images)
    productImages = [];
    
    // Add main image
    const mainImage = document.getElementById('mainProductImage');
    if (mainImage) {
        productImages.push(mainImage.src);
    }
    
    // Add additional images from thumbnails
    thumbnailItems.forEach((item, index) => {
        if (index > 0) { // Skip first thumbnail as it's the main image
            const img = item.querySelector('img');
            if (img) {
                productImages.push(img.src);
            }
        }
    });
    
    console.log('Gallery initialized with', productImages.length, 'images');
}

// Function to change image using navigation arrows
function changeImage(direction) {
    if (productImages.length <= 1) return;
    
    currentImageIndex += direction;
    
    // Handle wrap-around
    if (currentImageIndex < 0) {
        currentImageIndex = productImages.length - 1;
    } else if (currentImageIndex >= productImages.length) {
        currentImageIndex = 0;
    }
    
    showImage(currentImageIndex);
}

// Function to show specific image
function showImage(index) {
    if (index < 0 || index >= productImages.length) return;
    
    currentImageIndex = index;
    
    // Update main image
    const mainImage = document.getElementById('mainProductImage');
    if (mainImage) {
        mainImage.style.opacity = '0';
        setTimeout(() => {
            mainImage.src = productImages[index];
            mainImage.style.opacity = '1';
        }, 150);
    }
    
    // Update thumbnail selection
    const thumbnailItems = document.querySelectorAll('.thumbnail-item');
    thumbnailItems.forEach((item, i) => {
        if (i === index) {
            item.classList.add('active');
        } else {
            item.classList.remove('active');
        }
    });
}

// Function to handle keyboard navigation
function handleKeyboardNavigation(event) {
    if (productImages.length <= 1) return;
    
    switch(event.key) {
        case 'ArrowLeft':
            event.preventDefault();
            changeImage(-1);
            break;
        case 'ArrowRight':
            event.preventDefault();
            changeImage(1);
            break;
    }
}

// Function to toggle product description
function toggleDescription() {
    const description = document.getElementById('productDescription');
    const toggleButton = document.getElementById('toggleDescription');
    const toggleText = toggleButton.querySelector('.toggle-text');
    const toggleIcon = toggleButton.querySelector('.toggle-icon');
    
    if (description.classList.contains('collapsed')) {
        // Expand description
        description.classList.remove('collapsed');
        toggleText.textContent = 'Ẩn bớt';
        toggleIcon.classList.add('expanded');
    } else {
        // Collapse description
        description.classList.add('collapsed');
        toggleText.textContent = 'Xem thêm';
        toggleIcon.classList.remove('expanded');
    }
}

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOMContentLoaded event fired');
    
    // Set initial selected option
    const printOption = document.getElementById('printOption');
    const fileOption = document.getElementById('fileOption');
    
    console.log('printOption found:', !!printOption);
    console.log('fileOption found:', !!fileOption);
    
    if (printOption) {
        selectedPrice = parseFloat(printOption.getAttribute('data-base-price'));
        // Set print option as default selected
        printOption.classList.add('selected');
        console.log('Initial price set to:', selectedPrice);
        
        // Set initial button text to "Tư vấn đặt in" since print is default
        const purchaseButton = document.getElementById('purchaseButton');
        if (purchaseButton) {
            purchaseButton.textContent = 'Tư vấn đặt in';
        }
    }
    
    // Add quantity change handler
    const quantityInput = document.getElementById('quantity');
    if (quantityInput) {
        quantityInput.addEventListener('change', function() {
            updateTotalPrice();
        });
    }
    
    // Initialize gallery
    initializeGallery();
    
    // Add keyboard navigation
    document.addEventListener('keydown', handleKeyboardNavigation);
    
    // Initialize product description toggle
    const description = document.getElementById('productDescription');
    const toggleButton = document.getElementById('toggleDescription');
    if (description && toggleButton) {
        // Start with collapsed state
        description.classList.add('collapsed');
        const toggleIcon = toggleButton.querySelector('.toggle-icon');
        if (toggleIcon) {
            toggleIcon.classList.remove('expanded');
        }
    }
    
    // Initialize Fancybox for product gallery
    if (typeof $.fancybox !== 'undefined') {
        $('[data-fancybox="product-gallery"]').fancybox({
            buttons: [
                'close'
            ],
            animationEffect: 'fade',
            transitionEffect: 'slide',
            clickContent: false,
            clickSlide: false,
            clickOutside: 'close',
            keyboard: {
                Escape: 'close',
                ArrowLeft: 'prev',
                ArrowRight: 'next'
            }
        });
    }
    
    // Initialize material select
    const materialSelect = document.getElementById('materialSelect');
    if (materialSelect) {
        materialSelect.addEventListener('change', updatePrice);
    }

}); 

// Function to update price when material is selected
function updatePrice() {
    const materialSelect = document.getElementById('materialSelect');
    const printPriceElement = document.getElementById('printPrice');
    
    if (materialSelect && printPriceElement) {
        const selectedOption = materialSelect.options[materialSelect.selectedIndex];
        
        if (selectedOption && selectedOption.value) {
            // Material is selected
            selectedMaterialId = selectedOption.value;
            selectedMaterialPrice = parseFloat(selectedOption.getAttribute('data-price'));
            
            // Update price display to show specific price
            printPriceElement.textContent = formatPrice(selectedMaterialPrice) + '/m²';
        } else {
            // No material selected, show price range from dropdown materials only
            selectedMaterialId = null;
            selectedMaterialPrice = 0;
            
            // Get price range from dropdown materials data only
            if (window.materialsData && window.materialsData.length > 0) {
                const prices = window.materialsData.map(m => parseFloat(m.price_per_sqm));
                const minPrice = Math.min(...prices);
                const maxPrice = Math.max(...prices);
                printPriceElement.textContent = formatPrice(minPrice) + ' - ' + formatPrice(maxPrice) + ' VND/m²';
            } else {
                printPriceElement.textContent = '70.000 - 120.000 VND/m²';
            }
        }
        
        // Update modal if it's open
        if (selectedOption && selectedOption.value) {
            const materialInfo = document.getElementById('materialInfo');
            const selectedMaterialName = document.getElementById('selectedMaterialName');
            if (materialInfo && selectedMaterialName) {
                materialInfo.style.display = 'block';
                selectedMaterialName.textContent = selectedOption.text;
            }
        }
    }
}
