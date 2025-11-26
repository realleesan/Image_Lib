// This function is now handled in detail.js
// function selectOption(type) {
//     // Removed to prevent automatic modal opening
// }

// Update price when quantity changes
document.addEventListener('DOMContentLoaded', function() {
    const quantityInput = document.getElementById('quantity');
    const purchaseType = document.getElementById('purchaseType');
    const purchasePriceElement = document.getElementById('purchasePrice');

    if (quantityInput) {
        quantityInput.addEventListener('change', function() {
            const type = purchaseType.value;
            const selectedOptionCard = document.querySelector(`#${type}Option`);
            const basePrice = parseFloat(selectedOptionCard.dataset.basePrice);
            const total = basePrice * this.value;
            
            purchasePriceElement.textContent = new Intl.NumberFormat('vi-VN', {
                style: 'currency',
                currency: 'VND'
            }).format(total);
        });
    }

    // Initial price setup when modal is shown (in case quantity is pre-filled)
    $('#purchaseModal').on('show.bs.modal', function () {
        const type = purchaseType.value;
        const selectedOptionCard = document.querySelector(`#${type}Option`);
        const basePrice = parseFloat(selectedOptionCard.dataset.basePrice);
        const currentQuantity = parseFloat(quantityInput.value);
        const total = basePrice * currentQuantity;
        purchasePriceElement.textContent = new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND'
        }).format(total);
    });
}); 