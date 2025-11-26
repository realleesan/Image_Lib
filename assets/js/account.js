// Tab switching functionality - Đơn giản
function showTab(tabName, event) {
    // Ẩn tất cả tab panes
    const tabPanes = document.querySelectorAll('.tab-pane');
    tabPanes.forEach(pane => pane.classList.remove('active'));
    
    // Bỏ active tất cả tab buttons
    const tabButtons = document.querySelectorAll('.tab-btn');
    tabButtons.forEach(btn => btn.classList.remove('active'));
    
    // Hiển thị tab được chọn
    const selectedTab = document.querySelector(`#${tabName} .tab-pane`);
    if (selectedTab) {
        selectedTab.classList.add('active');
    }
    
    // Active button được chọn
    if (event && event.target) {
        event.target.classList.add('active');
    }
    
    // Lưu tab hiện tại vào localStorage để duy trì trạng thái
    localStorage.setItem('activeAccountTab', tabName);
}

// Khôi phục tab đã chọn khi tải trang
document.addEventListener('DOMContentLoaded', function() {
    const savedTab = localStorage.getItem('activeAccountTab');
    if (savedTab) {
        // Khôi phục tab mà không cần event
        const tabPanes = document.querySelectorAll('.tab-pane');
        tabPanes.forEach(pane => pane.classList.remove('active'));
        
        const tabButtons = document.querySelectorAll('.tab-btn');
        tabButtons.forEach(btn => btn.classList.remove('active'));
        
        const selectedTab = document.querySelector(`#${savedTab} .tab-pane`);
        if (selectedTab) {
            selectedTab.classList.add('active');
        }
        
        // Tìm và active button tương ứng
        const activeButton = document.querySelector(`[onclick*="${savedTab}"]`);
        if (activeButton) {
            activeButton.classList.add('active');
        }
    }
    
    // Xác nhận đăng xuất
    const logoutBtn = document.querySelector('.logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            if (!confirm('Bạn có chắc muốn đăng xuất?')) {
                e.preventDefault();
            }
        });
    }
}); 

// Account page JavaScript functions

// Function to update cart quantity
function updateCartQuantity(index, change) {
    const formData = new FormData();
    formData.append('action', 'update_quantity');
    formData.append('index', index);
    formData.append('change', change);
    
    fetch('cap-nhat-gio', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reload page to show updated cart
            location.reload();
        } else {
            alert(data.message || 'Có lỗi xảy ra');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Có lỗi xảy ra khi cập nhật giỏ hàng');
    });
}

// Function to remove item from cart
function removeFromCart(index) {
    if (confirm('Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?')) {
        const formData = new FormData();
        formData.append('action', 'remove_item');
        formData.append('index', index);
        
        fetch('cap-nhat-gio', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Reload page to show updated cart
                location.reload();
            } else {
                alert(data.message || 'Có lỗi xảy ra');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Có lỗi xảy ra khi xóa sản phẩm');
        });
    }
}

// Function to clear entire cart
function clearCart() {
    if (confirm('Bạn có chắc muốn xóa toàn bộ giỏ hàng?')) {
        const formData = new FormData();
        formData.append('action', 'clear_cart');
        
        fetch('cap-nhat-gio', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Reload page to show updated cart
                location.reload();
            } else {
                alert(data.message || 'Có lỗi xảy ra');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Có lỗi xảy ra khi xóa giỏ hàng');
        });
    }
}

// Function to format price (if not already defined)
function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(price);
}

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    // Add any initialization code here if needed
    
    // Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Add confirmation for logout
    const logoutBtn = document.querySelector('.logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            if (!confirm('Bạn có chắc muốn đăng xuất?')) {
                e.preventDefault();
            }
        });
    }
}); 
