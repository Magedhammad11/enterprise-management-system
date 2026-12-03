// دالة إضافة عنصر إلى السلة
function addToCart(itemId, itemName, itemPrice, itemImage, itemType) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    
    // البحث عن العنصر في السلة
    const existingItem = cart.find(item => item.id === itemId && item.type === itemType);
    
    if (existingItem) {
        // إذا كان العنصر موجوداً، زيادة الكمية
        existingItem.quantity += 1;
    } else {
        // إضافة عنصر جديد
        cart.push({
            id: itemId,
            name: itemName,
            price: parseFloat(itemPrice),
            image: itemImage,
            type: itemType,
            quantity: 1
        });
    }
    
    // حفظ السلة في localStorage
    localStorage.setItem('cart', JSON.stringify(cart));
    
    // تحديث عداد السلة
    updateCartCount();
    
    // إظهار رسالة نجاح
    alert('تم إضافة ' + itemName + ' إلى السلة');
}

// دالة تحديث عداد السلة
function updateCartCount() {
    const cart = JSON.parse(localStorage.getItem('cart')) || [];
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    
    // تحديث جميع عناصر عداد السلة في الصفحة
    const cartCountElements = document.querySelectorAll('.cart-count');
    cartCountElements.forEach(element => {
        element.textContent = totalItems;
    });
}

// دوال إضافية للكميات
function updateQuantity(itemId, change) {
    const input = document.getElementById('quantity-' + itemId);
    if (input) {
        let quantity = parseInt(input.value) + change;
        const max = parseInt(input.max);
        const min = parseInt(input.min);
        
        if (quantity > max) quantity = max;
        if (quantity < min) quantity = min;
        
        input.value = quantity;
    }
}

function addToCartWithQuantity(itemId, itemName, itemPrice, itemImage, itemType, quantity = 1) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    
    // البحث عن العنصر في السلة
    const existingItem = cart.find(item => item.id === itemId && item.type === itemType);
    
    if (existingItem) {
        // إذا كان العنصر موجوداً، زيادة الكمية
        existingItem.quantity += quantity;
    } else {
        // إضافة عنصر جديد
        cart.push({
            id: itemId,
            name: itemName,
            price: parseFloat(itemPrice),
            image: itemImage,
            type: itemType,
            quantity: quantity
        });
    }
    
    // حفظ السلة في localStorage
    localStorage.setItem('cart', JSON.stringify(cart));
    
    // تحديث عداد السلة
    updateCartCount();
    
    // إظهار رسالة نجاح
    alert('تم إضافة ' + quantity + ' من ' + itemName + ' إلى السلة');
}

// دوال للبحث والتصفية المتقدم
function advancedSearch() {
    const search = document.getElementById('search')?.value || '';
    const category = document.getElementById('category')?.value || 'all';
    const minPrice = document.getElementById('min_price')?.value || '';
    const maxPrice = document.getElementById('max_price')?.value || '';
    
    let url = window.location.pathname + '?';
    const params = [];
    
    if (search) params.push('search=' + encodeURIComponent(search));
    if (category !== 'all') params.push('category=' + encodeURIComponent(category));
    if (minPrice) params.push('min_price=' + encodeURIComponent(minPrice));
    if (maxPrice) params.push('max_price=' + encodeURIComponent(maxPrice));
    
    window.location.href = url + params.join('&');
}

// دالة لعرض تفاصيل المنتج
function showProductDetails(productId) {
    // يمكن تطوير هذه الدالة لعرض modal بتفاصيل المنتج
    alert('عرض تفاصيل المنتج: ' + productId);
}

// دالة لمشاركة المنتج
function shareProduct(productName, productUrl) {
    if (navigator.share) {
        navigator.share({
            title: productName,
            url: productUrl
        });
    } else {
        // Fallback for browsers that don't support Web Share API
        prompt('انسخ الرابط للمشاركة:', productUrl);
    }
}

// دالة تفريغ السلة
function clearCart() {
    if (confirm('هل أنت متأكد من تفريغ السلة؟')) {
        localStorage.removeItem('cart');
        updateCartCount();
        location.reload();
    }
}

// دالة حذف عنصر من السلة
function removeFromCart(itemId, itemType) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    cart = cart.filter(item => !(item.id === itemId && item.type === itemType));
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
    location.reload();
}

// دالة تحديث كمية عنصر في السلة
function updateCartQuantity(itemId, itemType, change) {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    const item = cart.find(item => item.id === itemId && item.type === itemType);
    
    if (item) {
        item.quantity += change;
        
        // التأكد من أن الكمية لا تقل عن 1
        if (item.quantity < 1) {
            item.quantity = 1;
        }
        
        // حفظ السلة المحدثة
        localStorage.setItem('cart', JSON.stringify(cart));
        
        // تحديث عداد السلة
        updateCartCount();
        
        // إعادة تحميل عرض السلة
        if (typeof loadCartItems === 'function') {
            loadCartItems();
        } else {
            location.reload();
        }
    }
}

// تحديث عداد السلة عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
});