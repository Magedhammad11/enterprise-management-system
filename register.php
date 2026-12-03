<?php
// صفحة التسجيل - لإنشاء حساب جديد
require_once 'includes/config.php'; // إعدادات قاعدة البيانات
require_once 'includes/auth.php'; // دوال المصادقة
require_once 'includes/functions.php'; // الدوال المساعدة
require_once 'includes/lang.php'; // إعدادات اللغة

$error = ''; // متغير لتخزين رسائل الخطأ
$success = ''; // متغير لتخزين رسائل النجاح

// معالجة طلب التسجيل
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']); // اسم المستخدم
    $email = trim($_POST['email']); // البريد الإلكتروني
    $password = $_POST['password']; // كلمة المرور
    $confirm_password = $_POST['confirm_password']; // تأكيد كلمة المرور
    
    // التحقق من ملء جميع الحقول المطلوبة
    if (empty($username) || empty($email) || empty($password)) {
        $error = t('all_fields_required');
    } elseif ($password !== $confirm_password) {
        // التحقق من تطابق كلمات المرور
        $error = t('passwords_not_match');
    } elseif (strlen($password) < 6) {
        // التحقق من طول كلمة المرور (6 أحرف على الأقل)
        $error = t('password_min_length');
    } else {
        // التحقق من عدم وجود اسم مستخدم أو بريد إلكتروني مكرر
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->rowCount() > 0) {
            $error = t('username_email_exists');
        } else {
            // تشفير كلمة المرور قبل حفظها
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            
            // إدراج المستخدم الجديد في قاعدة البيانات
            if ($stmt->execute([$username, $email, $hashed_password])) {
                $success = t('account_created_success');
                header("refresh:2;url=login.php"); // إعادة التوجيه إلى صفحة تسجيل الدخول بعد ثانيتين
            } else {
                $error = t('account_creation_error');
            }
        }
    }
}

$page_title = t('register') . ' - ' . t('enterprise_system');
$show_home_link = true;
require_once 'includes/header.php';
?>

    <div class="container">
        <div class="auth-form">
            <h2><?php echo t('create_account'); ?></h2>
            
            <!-- عرض رسالة الخطأ إن وجدت -->
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- عرض رسالة النجاح إن وجدت -->
            <?php if ($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <!-- نموذج التسجيل -->
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username"><?php echo t('username'); ?>:</label>
                    <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email"><?php echo t('email'); ?>:</label>
                    <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password"><?php echo t('password'); ?>:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password"><?php echo t('confirm_password'); ?>:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn"><?php echo t('create_account'); ?></button>
            </form>
            
            <!-- رابط تسجيل الدخول للمستخدمين المسجلين -->
            <p class="auth-link">
                <?php echo t('have_account'); ?> <a href="login.php"><?php echo t('login'); ?></a>
            </p>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>