// Password confirmation validation
document.addEventListener('DOMContentLoaded', function() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    function validatePassword() {
        if (password.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Mật khẩu xác nhận không khớp');
        } else {
            confirmPassword.setCustomValidity('');
        }
    }
    
    password.addEventListener('change', validatePassword);
    confirmPassword.addEventListener('keyup', validatePassword);
}); 

// Modal functionality
function openModal(type) {
    const modal = document.getElementById('modal');
    const modalTitle = document.getElementById('modal-title');
    const modalBody = document.getElementById('modal-body');
    
    if (type === 'terms') {
        modalTitle.textContent = 'Điều khoản sử dụng';
        modalBody.innerHTML = `
            <h4>1. Điều khoản chung</h4>
            <p>Bằng việc sử dụng dịch vụ của Thư Viện Tranh, bạn đồng ý tuân thủ các điều khoản và điều kiện sau đây.</p>
            
            <h4>2. Sử dụng dịch vụ</h4>
            <ul>
                <li>Bạn có thể xem, tải xuống và sử dụng các mẫu tranh cho mục đích cá nhân</li>
                <li>Không được phép phân phối lại, bán hoặc sử dụng cho mục đích thương mại mà không có sự cho phép</li>
                <li>Phải ghi rõ nguồn gốc khi sử dụng</li>
            </ul>
            
            <h4>3. Tài khoản người dùng</h4>
            <ul>
                <li>Bạn chịu trách nhiệm bảo mật thông tin đăng nhập</li>
                <li>Không được chia sẻ tài khoản với người khác</li>
                <li>Chúng tôi có quyền từ chối hoặc chấm dứt tài khoản vi phạm</li>
            </ul>
            
            <h4>4. Thanh toán và hoàn tiền</h4>
            <ul>
                <li>Giá cả được niêm yết rõ ràng trên website</li>
                <li>Thanh toán được thực hiện qua các phương thức an toàn</li>
                <li>Chính sách hoàn tiền áp dụng trong vòng 7 ngày</li>
            </ul>
            
            <h4>5. Bản quyền</h4>
            <p>Tất cả nội dung trên website đều được bảo vệ bản quyền. Việc sử dụng trái phép sẽ bị xử lý theo quy định pháp luật.</p>
            
            <h4>6. Thay đổi điều khoản</h4>
            <p>Chúng tôi có quyền thay đổi điều khoản này bất cứ lúc nào. Những thay đổi sẽ có hiệu lực ngay khi được đăng tải.</p>
        `;
    } else if (type === 'privacy') {
        modalTitle.textContent = 'Chính sách bảo mật';
        modalBody.innerHTML = `
            <h4>1. Thông tin chúng tôi thu thập</h4>
            <ul>
                <li><strong>Thông tin cá nhân:</strong> Tên, email, số điện thoại khi đăng ký</li>
                <li><strong>Thông tin thanh toán:</strong> Thông tin thẻ, tài khoản ngân hàng</li>
                <li><strong>Thông tin sử dụng:</strong> Lịch sử truy cập, tải xuống</li>
            </ul>
            
            <h4>2. Mục đích sử dụng thông tin</h4>
            <ul>
                <li>Cung cấp dịch vụ và hỗ trợ khách hàng</li>
                <li>Xử lý thanh toán và giao dịch</li>
                <li>Gửi thông báo về sản phẩm mới, khuyến mãi</li>
                <li>Cải thiện chất lượng dịch vụ</li>
                <li>Tuân thủ quy định pháp luật</li>
            </ul>
            
            <h4>3. Chia sẻ thông tin</h4>
            <p>Chúng tôi <strong>KHÔNG</strong> bán, trao đổi hoặc chuyển giao thông tin cá nhân của bạn cho bên thứ ba, trừ khi:</p>
            <ul>
                <li>Có sự đồng ý của bạn</li>
                <li>Để cung cấp dịch vụ (đối tác thanh toán, vận chuyển)</li>
                <li>Tuân thủ yêu cầu pháp lý</li>
                <li>Bảo vệ quyền lợi và an toàn của chúng tôi</li>
            </ul>
            
            <h4>4. Bảo mật thông tin</h4>
            <ul>
                <li>Sử dụng mã hóa SSL để bảo vệ dữ liệu</li>
                <li>Giới hạn quyền truy cập thông tin</li>
                <li>Thường xuyên cập nhật hệ thống bảo mật</li>
                <li>Đào tạo nhân viên về bảo mật thông tin</li>
            </ul>
            
            <h4>5. Quyền của người dùng</h4>
            <ul>
                <li>Quyền truy cập và chỉnh sửa thông tin cá nhân</li>
                <li>Quyền yêu cầu xóa tài khoản</li>
                <li>Quyền từ chối nhận email marketing</li>
                <li>Quyền khiếu nại về việc xử lý dữ liệu</li>
            </ul>
            
            <h4>6. Liên hệ</h4>
            <p>Nếu bạn có câu hỏi về chính sách bảo mật, vui lòng liên hệ:</p>
            <ul>
                <li>Email: thuvientranh.com@gmail.com</li>
                <li>Điện thoại: 094493670</li>
                <li>Địa chỉ: V7- The Vesta- P. Phú Lương- TP. Hà Nội</li>
            </ul>
        `;
    }
    
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

function closeModal() {
    const modal = document.getElementById('modal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto'; // Restore scrolling
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('modal');
    if (event.target === modal) {
        closeModal();
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
    }
}); 