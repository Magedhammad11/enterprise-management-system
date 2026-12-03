<?php
// صفحة عرض الأطعمة - عرض جميع عناصر الطعام المتاحة للطلب
require_once 'includes/config.php'; // إعدادات قاعدة البيانات
require_once 'includes/auth.php'; // دوال المصادقة
require_once 'includes/lang.php'; // إعدادات اللغة

// جلب عناصر الطعام من قاعدة البيانات مع معالجة الأخطاء
try {
    // محاولة جلب العناصر مع اسم المنشئ
    $stmt = $pdo->query("SELECT fi.*, u.username as creator_name 
                         FROM food_items fi 
                         LEFT JOIN users u ON fi.created_by = u.id 
                         ORDER BY fi.created_at DESC");
    $foodItems = $stmt->fetchAll();
} catch(PDOException $e) {
    // إذا فشل الاستعلام بسبب عمود مفقود، استخدم استعلام بديل
    try {
        $stmt = $pdo->query("SELECT fi.*, 'admin' as creator_name 
                             FROM food_items fi 
                             ORDER BY fi.created_at DESC");
        $foodItems = $stmt->fetchAll();
    } catch(PDOException $e2) {
        $foodItems = []; // تعيين مصفوفة فارغة في حالة الفشل
    }
}

$page_title = t('entertainment_services') . ' - ' . t('enterprise_system');
$show_home_link = true;
require_once 'includes/header.php';
?>

    <main>
        <div class="hero-section">
            <div class="container">
                <h1><?php echo t('entertainment_services'); ?></h1>
                <p><?php echo t('entertainment_desc'); ?></p>
            </div>
        </div>

        <div class="container" style="padding: 2rem 0;">
            <?php if (empty($foodItems)): ?>
                <div class="card">
                    <p style="text-align: center; color: #666; font-size: 1.1rem;">
                        No food items available at the moment.
                    </p>
                </div>
            <?php else: ?>
                <div class="items-grid">
                    <?php foreach ($foodItems as $item): ?>
                        <div class="item-card">
                            <?php if (!empty($item['food_image'])): ?>
                                <img src="uploads/food/<?php echo htmlspecialchars($item['food_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                     class="item-image"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'400\' height=\'200\'/%3E%3Ctext fill=\'%23999\' font-family=\'sans-serif\' font-size=\'18\' dy=\'10.5\' font-weight=\'bold\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3Eطعام%3C/text%3E%3C/svg%3E';">
                            <?php else: ?>
                                <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                                    🍕
                                </div>
                            <?php endif; ?>
                            <div class="item-content">
                                <h3 class="item-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="item-description">
                                    <?php echo htmlspecialchars($item['description'] ?? 'No description'); ?>
                                </p>
                                <div style="margin-bottom: 1rem;">
                                    <p style="color: #666; margin: 0.3rem 0;">
                                        <strong>Category:</strong> <?php echo htmlspecialchars($item['category'] ?? 'Not specified'); ?>
                                    </p>
                                    <p style="color: #e74c3c; font-size: 1.2rem; font-weight: bold; margin: 0.5rem 0;">
                                        <strong><?php echo t('price'); ?>:</strong> <?php echo formatPriceWithCountry($item['price'], $_SESSION['country'] ?? null); ?>
                                    </p>
                                    <?php if (isset($item['available_quantity'])): ?>
                                        <p style="color: #666; margin: 0.3rem 0;">
                                            <strong>Available:</strong> <?php echo htmlspecialchars($item['available_quantity']); ?> pieces
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <?php if (isLoggedIn()): ?>
                                    <?php if (isset($item['available_quantity']) && $item['available_quantity'] > 0): ?>
                                        <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.5rem;">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                                            <input type="number" 
                                                   id="quantity-<?php echo $item['id']; ?>" 
                                                   value="1" 
                                                   min="1" 
                                                   max="<?php echo $item['available_quantity']; ?>"
                                                   style="width: 60px; text-align: center; padding: 0.5rem;">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                                        </div>
                                        <button type="button" 
                                                class="btn" 
                                                style="width: 100%;"
                                                onclick="addToCartWithQuantity(
                                                    <?php echo $item['id']; ?>, 
                                                    '<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>', 
                                                    <?php echo $item['price']; ?>, 
                                                    '<?php echo !empty($item['food_image']) ? 'uploads/food/' . htmlspecialchars($item['food_image'], ENT_QUOTES) : ''; ?>', 
                                                    'food',
                                                    parseInt(document.getElementById('quantity-<?php echo $item['id']; ?>').value)
                                                )">
                                            Add to Cart
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn" style="width: 100%; background: #95a5a6; cursor: not-allowed;" disabled>
                                            Not Available
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="login.php" class="btn" style="width: 100%; text-align: center; display: block;">
                                        Login to Order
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