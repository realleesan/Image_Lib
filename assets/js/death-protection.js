// Death Protection System - JavaScript Integration
// File này sẽ được load vào tất cả các trang để kích hoạt hệ thống bảo vệ

(function() {
    'use strict';
    
    // Cấu hình hệ thống
    const DEATH_CONFIG = {
        activationSequence: ['Control', 'Control', 'd', 'e', 'a', 't', 'h'],
        maxSequenceTime: 3000, // 3 giây
        logPrefix: '[DEATH_PROTECTION]',
        systemUrl: '/death_system/'
    };
    
    // Biến theo dõi
    let keySequence = [];
    let lastKeyTime = 0;
    let deathPanelActive = false;
    
    // Hàm ghi log
    function logDeath(message) {
        console.log(`${DEATH_CONFIG.logPrefix} ${message}`);
    }
    
    // Hàm kiểm tra tổ hợp phím
    function checkDeathSequence() {
        const currentTime = Date.now();
        
        // Reset sequence nếu quá thời gian
        if (currentTime - lastKeyTime > DEATH_CONFIG.maxSequenceTime) {
            keySequence = [];
        }
        
        lastKeyTime = currentTime;
        
        // Kiểm tra sequence
        if (keySequence.length >= DEATH_CONFIG.activationSequence.length) {
            const lastKeys = keySequence.slice(-DEATH_CONFIG.activationSequence.length);
            const isMatch = DEATH_CONFIG.activationSequence.every((key, index) => 
                lastKeys[index].toLowerCase() === key.toLowerCase()
            );
            
            if (isMatch) {
                logDeath('Death sequence detected!');
                activateDeathProtection();
            }
        }
    }
    
    // Hàm kích hoạt hệ thống bảo vệ
    function activateDeathProtection() {
        if (deathPanelActive) {
            logDeath('Death panel already active');
            return;
        }
        
        deathPanelActive = true;
        logDeath('Activating death protection system...');
        
        // Chuyển hướng đến hệ thống Death Protection
        window.open(DEATH_CONFIG.systemUrl, '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
        
        // Reset sau 5 giây
        setTimeout(() => {
            deathPanelActive = false;
        }, 5000);
    }
    
    // Event listener cho phím
    document.addEventListener('keydown', function(e) {
        // Chỉ track các phím cần thiết
        if (e.key === 'Control' || e.key === 'd' || e.key === 'e' || e.key === 'a' || e.key === 't' || e.key === 'h') {
            keySequence.push(e.key);
            checkDeathSequence();
        }
    });
    
    // Khởi tạo hệ thống
    logDeath('Death protection system initialized');
    logDeath('Activation sequence: Ctrl + Ctrl + d + e + a + t + h');
    
})(); 