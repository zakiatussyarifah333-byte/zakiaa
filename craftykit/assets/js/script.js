/**
 * CraftyKit - Client Side Scripts
 * Interaktivitas Keranjang, Detail Produk, Toggle Password, & Preview Pembayaran
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Toggle Password Visibility
    document.querySelectorAll('.btn-toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.parentElement.querySelector('input');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });

    // 2. Quantity Selector on Product Detail
    const qtyInput = document.getElementById('productQty');
    const btnMinus = document.getElementById('btnQtyMinus');
    const btnPlus = document.getElementById('btnQtyPlus');
    const priceUnitEl = document.getElementById('unitPriceValue');
    const subtotalEl = document.getElementById('calcSubtotalValue');

    if (qtyInput && btnMinus && btnPlus) {
        const maxStock = parseInt(qtyInput.getAttribute('max') || '999');
        const minStock = 1;
        const unitPrice = parseFloat(priceUnitEl ? priceUnitEl.value : 0);

        function updateSubtotal() {
            let val = parseInt(qtyInput.value) || 1;
            if (val < minStock) val = minStock;
            if (val > maxStock) val = maxStock;
            qtyInput.value = val;

            if (subtotalEl && unitPrice > 0) {
                const total = val * unitPrice;
                subtotalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
            }
        }

        btnMinus.addEventListener('click', () => {
            let current = parseInt(qtyInput.value) || 1;
            if (current > minStock) {
                qtyInput.value = current - 1;
                updateSubtotal();
            }
        });

        btnPlus.addEventListener('click', () => {
            let current = parseInt(qtyInput.value) || 1;
            if (current < maxStock) {
                qtyInput.value = current + 1;
                updateSubtotal();
            }
        });

        qtyInput.addEventListener('change', updateSubtotal);
        qtyInput.addEventListener('input', updateSubtotal);
    }

    // 3. Image Upload Preview
    const fileInputs = document.querySelectorAll('.input-preview-image');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const previewTargetId = this.dataset.previewTarget;
            const previewEl = document.getElementById(previewTargetId);
            if (previewEl && this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewEl.src = e.target.result;
                    previewEl.classList.remove('d-none');
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    // 4. Payment Method Details Toggle in Checkout
    const paymentMethods = document.querySelectorAll('input[name="metode_pembayaran"]');
    const paymentInfoBoxes = document.querySelectorAll('.payment-info-box');

    paymentMethods.forEach(radio => {
        radio.addEventListener('change', function() {
            paymentInfoBoxes.forEach(box => box.classList.add('d-none'));
            const targetId = 'info-' + this.value.toLowerCase().replace(/[^a-z0-9]/g, '-');
            const targetBox = document.getElementById(targetId);
            if (targetBox) {
                targetBox.classList.remove('d-none');
            }
        });
    });

    // 5. Auto fade-out alerts
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(alert => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        });
    }, 6000);
});
