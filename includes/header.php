<?php
// ملف رأس الصفحة المشترك - يحتوي على HTML header و navigation bar
// تضمين ملف إعدادات اللغة
require_once __DIR__ . '/lang.php';
// تضمين دوال مساعدة (مرة واحدة فقط)
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : t('enterprise_system'); ?></title>
    <link rel="stylesheet" href="<?php echo isset($css_path) ? $css_path : 'css/style.css'; ?>">
    <?php if ($lang == 'ar'): ?>
    <!-- تحميل خط Cairo للغة العربية -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <?php endif; ?>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <h2><?php echo t('enterprise_system'); ?></h2>
                </div>
                <div class="nav-menu">
                    <?php
                    // بناء رابط تبديل اللغة
                    $current_url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); // الحصول على المسار الحالي
                    $query_string = $_SERVER['QUERY_STRING'] ?? ''; // الحصول على معاملات URL
                    parse_str($query_string, $query_params); // تحويل المعاملات إلى مصفوفة
                    unset($query_params['lang']); // إزالة معامل اللغة الحالي
                    $query_params['lang'] = $lang == 'en' ? 'ar' : 'en'; // تعيين اللغة الجديدة
                    $new_query = http_build_query($query_params); // بناء معاملات URL الجديدة
                    $lang_url = $current_url . ($new_query ? '?' . $new_query : '?lang=' . ($lang == 'en' ? 'ar' : 'en')); // بناء الرابط الكامل
                    $next_lang = $lang == 'en' ? 'ar' : 'en'; // اللغة التالية
                    $next_lang_name = $lang == 'en' ? 'العربية' : 'English'; // اسم اللغة التالية
                    $current_lang_display = $lang == 'en' ? 'EN' : 'عربي'; // عرض اللغة الحالية
                    ?>
                    <!-- رابط تبديل اللغة -->
                    <a href="<?php echo htmlspecialchars($lang_url); ?>" class="lang-toggle" title="<?php echo $next_lang_name; ?>" aria-label="Switch to <?php echo $next_lang_name; ?>">
                        <span class="lang-text"><?php echo $current_lang_display; ?></span>
                    </a>
                    <?php if (isset($show_home_link) && $show_home_link): ?>
                        <!-- رابط الصفحة الرئيسية -->
                        <a href="<?php echo isset($home_path) ? $home_path : 'index.php'; ?>"><?php echo t('home'); ?></a>
                    <?php endif; ?>
                    <?php if (isLoggedIn()): ?>
                        <!-- قائمة المستخدمين المسجلين -->
                        <span><?php echo t('welcome'); ?>, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <a href="<?php echo isset($cart_path) ? $cart_path : 'cart.php'; ?>"><?php echo t('shopping_cart'); ?> (<span class="cart-count">0</span>)</a>
                        <?php if (isAdmin()): ?>
                            <!-- رابط لوحة التحكم للمديرين فقط -->
                            <a href="<?php echo isset($dashboard_path) ? $dashboard_path : 'admin/dashboard.php'; ?>"><?php echo t('dashboard'); ?></a>
                        <?php endif; ?>
                        <a href="<?php echo isset($logout_path) ? $logout_path : 'logout.php'; ?>"><?php echo t('logout'); ?></a>
                    <?php else: ?>
                        <!-- قائمة الزوار غير المسجلين -->
                        <a href="<?php echo isset($login_path) ? $login_path : 'login.php'; ?>"><?php echo t('login'); ?></a>
                        <a href="<?php echo isset($register_path) ? $register_path : 'register.php'; ?>"><?php echo t('register'); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <?php
    // عرض رمز العملة في جافاسكربت بحيث تستخدمه القوالب الـ JS
    $userCountry = $_SESSION['country'] ?? null;
    $currencySymbol = getCurrencySymbol($userCountry);
    ?>
    <script>window.currencySymbol = <?php echo json_encode($currencySymbol); ?>;</script>

