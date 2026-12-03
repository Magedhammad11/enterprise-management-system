<?php
// صفحة تسجيل الدخول - للمستخدمين المسجلين
require_once 'includes/config.php'; // إعدادات قاعدة البيانات
require_once 'includes/auth.php'; // دوال المصادقة
require_once 'includes/lang.php'; // إعدادات اللغة

$error = ''; // متغير لتخزين رسائل الخطأ

// معالجة طلب تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']); // اسم المستخدم أو البريد الإلكتروني
    $password = $_POST['password']; // كلمة المرور
    
    // التحقق من ملء جميع الحقول
    if (empty($username) || empty($password)) {
        $error = t('username_password_required');
    } else {
        // البحث عن المستخدم في قاعدة البيانات
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        // التحقق من صحة كلمة المرور
        if ($user && password_verify($password, $user['password'])) {
            // حفظ معلومات المستخدم في الجلسة
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            
            // إعادة التوجيه حسب دور المستخدم
            if ($user['role'] === 'admin') {
                header("Location: admin/dashboard.php"); // توجيه المدير إلى لوحة التحكم
            } else {
                header("Location: index.php"); // توجيه المستخدم العادي إلى الصفحة الرئيسية
            }
            exit();
        } else {
            $error = t('invalid_credentials'); // رسالة خطأ عند فشل تسجيل الدخول
        }
    }
}

$page_title = t('login') . ' - ' . t('enterprise_system');
$show_home_link = true;
require_once 'includes/header.php';
?>

    <div class="container">
        <div class="auth-form">
            <h2><?php echo t('login'); ?></h2>
            
            <!-- عرض رسالة الخطأ إن وجدت -->
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- نموذج تسجيل الدخول -->
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username"><?php echo t('username_or_email'); ?>:</label>
                    <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password"><?php echo t('password'); ?>:</label>
                    <input type="password" id="password" name="password" required>
                    <small style="display: block; margin-top: 5px; color: #666;"><?php echo t('admin_account_hint'); ?></small>
                </div>
                
                <button type="submit" class="btn"><?php echo t('login'); ?></button>
            </form>
            
            <!-- رابط التسجيل للمستخدمين الجدد -->
            <p class="auth-link">
                <?php echo t('no_account'); ?> <a href="register.php"><?php echo t('create_account'); ?></a>
            </p>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>