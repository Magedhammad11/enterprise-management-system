<?php
// الصفحة الرئيسية للنظام - تعرض الخدمات المتاحة
require_once 'includes/config.php'; // إعدادات قاعدة البيانات
require_once 'includes/auth.php'; // دوال المصادقة
require_once 'includes/lang.php'; // إعدادات اللغة

// إعادة توجيه المستخدم إلى صفحة تسجيل الدخول إذا لم يكن مسجلاً
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$page_title = t('enterprise_system'); // عنوان الصفحة
$show_home_link = false; // إخفاء رابط الصفحة الرئيسية من القائمة
require_once 'includes/header.php'; // تضمين رأس الصفحة
?>

    <main>
        <!-- قسم الترحيب الرئيسي -->
        <div class="hero-section">
            <div class="container">
                <h1><?php echo t('welcome_title'); ?></h1>
                <p><?php echo t('welcome_subtitle'); ?></p>
            </div>
        </div>

        <!-- قسم الخدمات المتاحة -->
        <div class="services-section">
            <div class="container">
                <h2><?php echo t('our_services'); ?></h2>
                <div class="services-grid">
                    <!-- بطاقة الخدمات التعليمية -->
                    <div class="service-card">
                        <div class="service-icon">🎓</div>
                        <h3><?php echo t('educational_services'); ?></h3>
                        <p><?php echo t('educational_desc'); ?></p>
                        <a href="educational.php" class="btn"><?php echo t('explore_projects'); ?></a>
                    </div>

                    <!-- بطاقة الخدمات الترفيهية (الطعام) -->
                    <div class="service-card">
                        <div class="service-icon">🍕</div>
                        <h3><?php echo t('entertainment_services'); ?></h3>
                        <p><?php echo t('entertainment_desc'); ?></p>
                        <a href="food.php" class="btn"><?php echo t('order_food'); ?></a>
                    </div>

                    <!-- بطاقة الخدمات الصناعية -->
                    <div class="service-card">
                        <div class="service-icon">🏭</div>
                        <h3><?php echo t('industrial_services'); ?></h3>
                        <p><?php echo t('industrial_desc'); ?></p>
                        <a href="industrial.php" class="btn"><?php echo t('industrial_store'); ?></a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- تذييل الصفحة -->
    <footer>
        <div class="container">
            <p><?php echo t('footer_text'); ?></p>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>