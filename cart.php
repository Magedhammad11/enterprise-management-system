<?php
// صفحة سلة التسوق - عرض العناصر وإنشاء الطلبات
require_once 'includes/config.php'; // إعدادات قاعدة البيانات
require_once 'includes/auth.php'; // دوال المصادقة
require_once 'includes/lang.php'; // إعدادات اللغة
redirectIfNotLoggedIn(); // التحقق من تسجيل الدخول

$error = ''; // متغير لتخزين رسائل الخطأ
$success = ''; // متغير لتخزين رسائل النجاح

// معالجة إنشاء الطلب
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_order'])) {
    $cart = json_decode($_POST['cart_data'], true); // فك تشفير بيانات السلة من JSON
    
    // التحقق من أن السلة ليست فارغة
    if (empty($cart)) {
        $error = t('shopping_cart_empty');
    } else {
        // التحقق من صحة بيانات العنوان
        $full_name = trim($_POST['full_name'] ?? ''); // الاسم الكامل
        $phone = trim($_POST['phone'] ?? ''); // رقم الهاتف
        $address_line1 = trim($_POST['address_line1'] ?? ''); // العنوان الرئيسي
        $city = trim($_POST['city'] ?? ''); // المدينة
        $postal_code = trim($_POST['postal_code'] ?? ''); // الرمز البريدي
        $country = trim($_POST['country'] ?? ''); // الدولة (اسم الدوله)
        $address_line2 = trim($_POST['address_line2'] ?? ''); // عنوان إضافي (اختياري)
        
        // التحقق من ملء الحقول المطلوبة
        if (empty($full_name) || empty($phone) || empty($address_line1) || empty($city)) {
            $error = 'Please fill in all required fields (Full name, Phone, Address, City)';
        } else {
            // حساب المبلغ الإجمالي للطلب
            $total_amount = 0;
            foreach ($cart as $item) {
                $total_amount += $item['price'] * $item['quantity']; // السعر × الكمية
            }
            
            try {
                // بدء معاملة قاعدة البيانات
                $pdo->beginTransaction();
                
                // إدراج الطلب في قاعدة البيانات
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, full_name, phone, address_line1, address_line2, city, postal_code, country, items, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'], // معرف المستخدم
                    $full_name,
                    $phone,
                    $address_line1,
                    $address_line2,
                    $city,
                    $postal_code,
                    $country,
                    json_encode($cart), // تحويل عناصر السلة إلى JSON
                    $total_amount
                ]);
                
                // تحديث الكميات المتاحة للأطعمة
                foreach ($cart as $item) {
                    if ($item['type'] === 'food') {
                        // تقليل الكمية المتاحة من الطعام المباع
                        $stmt = $pdo->prepare("UPDATE food_items SET available_quantity = available_quantity - ? WHERE id = ?");
                        $stmt->execute([$item['quantity'], $item['id']]);
                    }
                }
                
                $pdo->commit(); // تأكيد المعاملة
                $success = 'Order created successfully!';
                
                // مسح سلة التسوق من localStorage
                echo '<script>localStorage.removeItem("cart");</script>';
                
            } catch (Exception $e) {
                $pdo->rollBack(); // التراجع عن المعاملة في حالة الخطأ
                $error = 'An error occurred while creating the order: ' . $e->getMessage();
            }
        }
    }
}

$page_title = t('shopping_cart') . ' - ' . t('enterprise_system');
$show_home_link = true;
require_once 'includes/header.php';
?>

    <main class="dashboard">
        <div class="container">
            <div class="dashboard-header">
                <h1><?php echo t('shopping_cart'); ?></h1>
                <p><?php echo t('cart_subtitle'); ?></p>
            </div>

            <?php if ($error): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- منطقة عرض عناصر السلة - سيتم تعبئتها بواسطة JavaScript -->
            <div id="cart-items">
                <!-- سيتم تعبئة عناصر السلة بواسطة JavaScript -->
            </div>

            <!-- ملخص الطلب -->
                <div class="cart-summary">
                <h3><?php echo t('order_summary'); ?></h3>
                <p><?php echo t('total'); ?>: <span id="cart-total">0.00</span></p>
                
                <!-- نموذج عنوان التوصيل -->
                <div class="checkout-form" style="margin-top: 2rem; padding: 2rem; background: #f8f9fa; border-radius: 8px;">
                    <h3 style="margin-bottom: 1.5rem; color: #333;"><?php echo t('delivery_address'); ?></h3>
                    <form method="POST" action="" onsubmit="return prepareOrder()">
                        <!-- حقل مخفي لتخزين بيانات السلة -->
                        <input type="hidden" name="cart_data" id="cart-data">
                        
                        <div class="form-group">
                            <label for="full_name"><?php echo t('full_name'); ?> *</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone"><?php echo t('phone_number'); ?> *</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required placeholder="05xxxxxxxx">
                        </div>
                        
                        <div class="form-group">
                            <label for="address_line1">Address (Street & District) *</label>
                            <input type="text" id="address_line1" name="address_line1" value="<?php echo isset($_POST['address_line1']) ? htmlspecialchars($_POST['address_line1']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="address_line2">Additional Address (Optional)</label>
                            <input type="text" id="address_line2" name="address_line2" value="<?php echo isset($_POST['address_line2']) ? htmlspecialchars($_POST['address_line2']) : ''; ?>" placeholder="Building number, Floor, Apartment">
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="form-group">
                                <label for="city">City *</label>
                                <input type="text" id="city" name="city" value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="postal_code">Postal Code</label>
                                <input type="text" id="postal_code" name="postal_code" value="<?php echo isset($_POST['postal_code']) ? htmlspecialchars($_POST['postal_code']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="country">Country</label>
                            <input type="text" id="country" name="country" value="<?php echo isset($_POST['country']) ? htmlspecialchars($_POST['country']) : 'Saudi Arabia'; ?>">
                        </div>
                        
                        <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                            <button type="submit" name="create_order" class="btn btn-success">Create Order</button>
                            <button type="button" onclick="clearCart()" class="btn btn-danger">Clear Cart</button>
                            <a href="index.php" class="btn btn-secondary">Continue Shopping</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Enterprise System. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // دالة لتحميل وعرض عناصر السلة من localStorage
        function loadCartItems() {
            const cart = JSON.parse(localStorage.getItem('cart')) || []; // الحصول على السلة من localStorage
            const cartItems = document.getElementById('cart-items'); // عنصر عرض العناصر
            const cartTotal = document.getElementById('cart-total'); // عنصر عرض الإجمالي
            
            // التحقق من أن السلة ليست فارغة
            if (cart.length === 0) {
                cartItems.innerHTML = '<div class="card"><p><?php echo t('shopping_cart_empty'); ?></p></div>';
                cartTotal.textContent = '0.00';
                return;
            }
            
            let total = 0; // المبلغ الإجمالي
            let itemsHTML = ''; // HTML العناصر
            
            // تكرار على جميع العناصر في السلة
            cart.forEach(item => {
                const itemTotal = item.price * item.quantity; // حساب إجمالي العنصر
                total += itemTotal; // إضافة إلى الإجمالي
                
                // بناء HTML للعنصر
                itemsHTML += `
                    <div class="cart-item">
                        ${item.image ? `<img src="${item.image}" alt="${item.name}" class="cart-item-image">` : ''}
                        <div class="cart-item-details">
                            <h3>${item.name}</h3>
                            <p><?php echo t('price'); ?>: ${item.price} ${window.currencySymbol || ''}</p>
                            <p><?php echo t('type'); ?>: ${item.type === 'food' ? '<?php echo t('food_items'); ?>' : '<?php echo t('industrial_products'); ?>'}</p>
                        </div>
                        <div class="quantity-controls">
                            <button type="button" class="quantity-btn" onclick="updateCartQuantity(${item.id}, '${item.type}', -1)">-</button>
                            <span>${item.quantity}</span>
                            <button type="button" class="quantity-btn" onclick="updateCartQuantity(${item.id}, '${item.type}', 1)">+</button>
                        </div>
                        <div>
                            <p><strong>${itemTotal.toFixed(2)} ${window.currencySymbol || ''}</strong></p>
                            <button type="button" class="btn btn-danger" onclick="removeFromCart(${item.id}, '${item.type}')">Remove</button>
                        </div>
                    </div>
                `;
            });
            
            cartItems.innerHTML = itemsHTML; // عرض العناصر
            cartTotal.textContent = total.toFixed(2) + (window.currencySymbol ? ' ' + window.currencySymbol : ''); // عرض الإجمالي مع رمز العملة
        }
        
        // دالة للتحضير وإنشاء الطلب
        function prepareOrder() {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            // التحقق من أن السلة ليست فارغة
            if (cart.length === 0) {
                alert('<?php echo t('shopping_cart_empty'); ?>');
                return false;
            }
            
            // التحقق من الحقول المطلوبة في العنوان
            const fullName = document.getElementById('full_name').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const addressLine1 = document.getElementById('address_line1').value.trim();
            const city = document.getElementById('city').value.trim();
            
            // التحقق من ملء جميع الحقول المطلوبة
            if (!fullName || !phone || !addressLine1 || !city) {
                alert('Please fill in all required fields (Full name, Phone, Address, City)');
                return false;
            }
            
            // حفظ بيانات السلة في حقل مخفي لإرسالها مع النموذج
            document.getElementById('cart-data').value = JSON.stringify(cart);
            return true; // السماح بإرسال النموذج
        }
        
        // تحميل عناصر السلة عند فتح الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            loadCartItems(); // تحميل عناصر السلة
            updateCartCount(); // تحديث عداد السلة
        });
    </script>
    <script src="js/script.js"></script>
</body>
</html>