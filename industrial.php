<?php
// صفحة المنتجات الصناعية - عرض جميع المنتجات الصناعية المتاحة للشراء
require_once 'includes/config.php'; // إعدادات قاعدة البيانات
require_once 'includes/auth.php'; // دوال المصادقة
require_once 'includes/lang.php'; // إعدادات اللغة

// جلب المنتجات الصناعية من قاعدة البيانات مع معالجة الأخطاء
try {
    // محاولة جلب المنتجات مع اسم المنشئ
    $stmt = $pdo->query("SELECT ip.*, u.username as creator_name 
                         FROM industrial_products ip 
                         LEFT JOIN users u ON ip.created_by = u.id 
                         ORDER BY ip.created_at DESC");
    $products = $stmt->fetchAll();
} catch(PDOException $e) {
    // إذا فشل الاستعلام بسبب عمود مفقود، استخدم استعلام بديل
    try {
        $stmt = $pdo->query("SELECT ip.*, 'admin' as creator_name 
                             FROM industrial_products ip 
                             ORDER BY ip.created_at DESC");
        $products = $stmt->fetchAll();
    } catch(PDOException $e2) {
        $products = []; // تعيين مصفوفة فارغة في حالة الفشل
    }
}

$page_title = t('industrial_services') . ' - ' . t('enterprise_system');
$show_home_link = true;
require_once 'includes/header.php';
?>

    <main>
        <div class="hero-section">
            <div class="container">
                <h1><?php echo t('industrial_services'); ?></h1>
                <p><?php echo t('industrial_desc'); ?></p>
            </div>
        </div>

        <div class="container" style="padding: 2rem 0;">
            <?php if (empty($products)): ?>
                <div class="card">
                    <p style="text-align: center; color: #666; font-size: 1.1rem;">
                        <?php echo t('no_industrial_products_available'); ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="items-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="item-card">
                            <?php if (!empty($product['product_image'])): ?>
                                <img src="uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     class="item-image"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'400\' height=\'200\'/%3E%3Ctext fill=\'%23999\' font-family=\'sans-serif\' font-size=\'18\' dy=\'10.5\' font-weight=\'bold\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3Eمنتج صناعي%3C/text%3E%3C/svg%3E';">
                            <?php else: ?>
                                <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                                    🏭
                                </div>
                            <?php endif; ?>
                            <div class="item-content">
                                <h3 class="item-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="item-description">
                                    <?php echo htmlspecialchars($product['description'] ?? t('no_description')); ?>
                                </p>
                                <div style="margin-bottom: 1rem;">
                                    <p style="color: #666; margin: 0.3rem 0;">
                                        <strong><?php echo t('category'); ?>:</strong> <?php echo htmlspecialchars($product['category'] ?? t('not_specified')); ?>
                                    </p>
                                        <p style="color: #e74c3c; font-size: 1.2rem; font-weight: bold; margin: 0.5rem 0;">
                                        <strong><?php echo t('price'); ?>:</strong> <?php echo formatPriceWithCountry($product['price'], $_SESSION['country'] ?? null); ?>
                                    </p>
                                    <?php if (isset($product['available_quantity'])): ?>
                                        <p style="color: #666; margin: 0.3rem 0;">
                                            <strong><?php echo t('available'); ?>:</strong> <?php echo htmlspecialchars($product['available_quantity']); ?> <?php echo t('pieces'); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <?php if (isLoggedIn()): ?>
                                    <?php if (isset($product['available_quantity']) && $product['available_quantity'] > 0): ?>
                                        <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.5rem;">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $product['id']; ?>, -1)">-</button>
                                            <input type="number" 
                                                   id="quantity-<?php echo $product['id']; ?>" 
                                                   value="1" 
                                                   min="1" 
                                                   max="<?php echo $product['available_quantity']; ?>"
                                                   style="width: 60px; text-align: center; padding: 0.5rem;">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $product['id']; ?>, 1)">+</button>
                                        </div>
                                        <button type="button" 
                                                class="btn" 
                                                style="width: 100%;"
                                                onclick="addToCartWithQuantity(
                                                    <?php echo $product['id']; ?>, 
                                                    '<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>', 
                                                    <?php echo $product['price']; ?>, 
                                                    '<?php echo !empty($product['product_image']) ? 'uploads/products/' . htmlspecialchars($product['product_image'], ENT_QUOTES) : ''; ?>', 
                                                    'industrial',
                                                    parseInt(document.getElementById('quantity-<?php echo $product['id']; ?>').value)
                                                )">
                                            <?php echo t('add_to_cart'); ?>
                                        </button>
                                    <?php else: ?>
                                        <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.5rem;">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $product['id']; ?>, -1)">-</button>
                                            <input type="number" 
                                                   id="quantity-<?php echo $product['id']; ?>" 
                                                   value="1" 
                                                   min="1"
                                                   style="width: 60px; text-align: center; padding: 0.5rem;">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $product['id']; ?>, 1)">+</button>
                                        </div>
                                        <button type="button" 
                                                class="btn" 
                                                style="width: 100%;"
                                                onclick="addToCartWithQuantity(
                                                    <?php echo $product['id']; ?>, 
                                                    '<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>', 
                                                    <?php echo $product['price']; ?>, 
                                                    '<?php echo !empty($product['product_image']) ? 'uploads/products/' . htmlspecialchars($product['product_image'], ENT_QUOTES) : ''; ?>', 
                                                    'industrial',
                                                    parseInt(document.getElementById('quantity-<?php echo $product['id']; ?>').value)
                                                )">
                                            <?php echo t('add_to_cart'); ?>
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="login.php" class="btn" style="width: 100%; text-align: center; display: block;">
                                        <?php echo t('login_to_order'); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p><?php echo t('footer_text'); ?></p>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>