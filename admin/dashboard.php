<?php
// لوحة تحكم المدير - عرض إحصائيات النظام وإدارة الأقسام
require_once '../includes/config.php'; // إعدادات قاعدة البيانات
require_once '../includes/lang.php'; // إعدادات اللغة
require_once '../includes/auth.php'; // دوال المصادقة
redirectIfNotAdmin(); // التحقق من صلاحيات المدير

// جلب الإحصائيات الأساسية
$users_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(); // عدد المستخدمين
$projects_count = $pdo->query("SELECT COUNT(*) FROM educational_projects")->fetchColumn(); // عدد المشاريع التعليمية
$food_count = $pdo->query("SELECT COUNT(*) FROM food_items")->fetchColumn(); // عدد عناصر الطعام
$products_count = $pdo->query("SELECT COUNT(*) FROM industrial_products")->fetchColumn(); // عدد المنتجات الصناعية
$orders_count = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(); // عدد الطلبات

// Count projects in Project-1 department (consider both languages)
$project1_count = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM educational_projects WHERE department IN (?, ?)");
    $stmt->execute(['Project-1', 'مشروع-1']);
    $project1_count = $stmt->fetchColumn();
} catch (PDOException $e) {
    $project1_count = 0;
}

// إحصائيات إضافية
$new_users = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn(); // المستخدمون الجدد في آخر 7 أيام
$new_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn(); // الطلبات الجديدة في آخر 7 أيام
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn(); // إجمالي الإيرادات من الطلبات المكتملة

$page_title = t('admin_dashboard') . ' - ' . t('enterprise_system');
$show_home_link = true;
$home_path = '../index.php';
$css_path = '../css/style.css';
$cart_path = '../cart.php';
$dashboard_path = 'dashboard.php';
$logout_path = '../logout.php';
require_once '../includes/header.php';
?>

    <main class="dashboard">
        <div class="container">
            <div class="dashboard-header">
                <h1><?php echo t('admin_dashboard'); ?></h1>
                <p><?php echo t('dashboard_subtitle'); ?></p>
            </div>

            <div class="dashboard-grid">

                <div class="dashboard-card">
                    <h3><?php echo t('educational_projects'); ?></h3>
                    <div class="number"><?php echo $projects_count; ?></div>
                    <a href="educational.php" class="btn"><?php echo t('manage_projects'); ?></a>
                </div>

              

                <div class="dashboard-card">
                    <h3><?php echo t('food_items'); ?></h3>
                    <div class="number"><?php echo $food_count; ?></div>
                    <a href="food.php" class="btn"><?php echo t('manage_food'); ?></a>
                </div>

                <div class="dashboard-card">
                    <h3><?php echo t('industrial_products'); ?></h3>
                    <div class="number"><?php echo $products_count; ?></div>
                    <a href="industrial.php" class="btn"><?php echo t('manage_products'); ?></a>
                </div>

                

                <div class="dashboard-card">
                    <h3><?php echo t('orders'); ?></h3>
                    <div class="number"><?php echo $orders_count; ?></div>
                    <a href="orders.php" class="btn"><?php echo t('manage_orders'); ?></a>
                </div>
            </div>

            <!-- Quick Statistics -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?php echo t('system_overview'); ?></h3>
                </div>
                <div class="services-grid">
                    <div class="service-card">
                        <h4><?php echo t('new_users'); ?></h4>
                        <p><?php echo t('last_7_days'); ?></p>
                        <div class="number"><?php echo $new_users; ?></div>
                    </div>
                    
                    <div class="service-card">
                        <h4><?php echo t('new_orders'); ?></h4>
                        <p><?php echo t('last_7_days'); ?></p>
                        <div class="number"><?php echo $new_orders; ?></div>
                    </div>
                    
                    <div class="service-card">
                        <h4><?php echo t('total_revenue'); ?></h4>
                        <p><?php echo t('all_orders'); ?></p>
                        <div class="number"><?php echo formatPriceWithCountry($total_revenue, $_SESSION['country'] ?? null); ?></div>
                    </div>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="table-container">
                <h2><?php echo t('recent_orders'); ?></h2>
                <?php
                $stmt = $pdo->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");
                $recent_orders = $stmt->fetchAll();
                ?>
                <table>
                    <thead>
                        <tr>
                            <th><?php echo t('order_number'); ?></th>
                            <th><?php echo t('user'); ?></th>
                            <th><?php echo t('total_amount'); ?></th>
                            <th><?php echo t('status'); ?></th>
                            <th><?php echo t('date'); ?></th>
                            <th><?php echo t('actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_orders)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center;"><?php echo t('no_orders_found'); ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['username']); ?></td>
                                    <td><?php echo formatPriceWithCountry($order['total_amount'], $_SESSION['country'] ?? null); ?></td>
                                    <td>
                                        <span style="padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.8rem; 
                                            background-color: 
                                                <?php echo $order['status'] === 'completed' ? '#d4edda' : 
                                                      ($order['status'] === 'pending' ? '#fff3cd' : 
                                                      ($order['status'] === 'confirmed' ? '#cce7ff' : '#f8d7da')); ?>;
                                            color: 
                                                <?php echo $order['status'] === 'completed' ? '#155724' : 
                                                      ($order['status'] === 'pending' ? '#856404' : 
                                                      ($order['status'] === 'confirmed' ? '#004085' : '#721c24')); ?>;">
                                            <?php echo $order['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="orders.php?action=view&id=<?php echo $order['id']; ?>" class="btn"><?php echo t('view'); ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="../js/script.js"></script>
</body>
</html>