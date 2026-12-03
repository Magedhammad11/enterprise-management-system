<?php
// ملف إعدادات الاتصال بقاعدة البيانات والإعدادات العامة للنظام

// بدء جلسة المستخدم
session_start();

// تعريف معلومات الاتصال بقاعدة البيانات
define('DB_HOST', 'localhost'); // عنوان خادم قاعدة البيانات
define('DB_USER', 'root'); // اسم مستخدم قاعدة البيانات
define('DB_PASS', ''); // كلمة مرور قاعدة البيانات
define('DB_NAME', 'enterprise_system'); // اسم قاعدة البيانات

// محاولة الاتصال بقاعدة البيانات
try {
    // إنشاء اتصال PDO مع قاعدة البيانات
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    // تعيين وضع الأخطاء لإظهار الاستثناءات
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // تعيين الترميز إلى UTF-8 لدعم اللغة العربية
    $pdo->exec("SET NAMES utf8mb4");
    $pdo->exec("SET CHARACTER SET utf8mb4");
} catch(PDOException $e) {
    // إذا فشل الاتصال، توجيه إلى صفحة الإعداد
    if ($e->getCode() == 1049) { // قاعدة البيانات غير موجودة
        header("Location: setup_database.php");
        exit();
    }
    die("Connection failed: " . $e->getMessage());
}

// إنشاء مجلدات التحميلات إذا لم تكن موجودة
$upload_dirs = ['uploads/projects/', 'uploads/food/', 'uploads/products/'];
foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true); // إنشاء المجلد مع الصلاحيات الكاملة
    }
}

// دالة للتحقق من وجود الجداول في قاعدة البيانات
function checkTableExists($pdo, $tableName) {
    try {
        $result = $pdo->query("SELECT 1 FROM $tableName LIMIT 1");
        return true; // الجدول موجود
    } catch (Exception $e) {
        return false; // الجدول غير موجود
    }
}

// التحقق من وجود الجداول الأساسية المطلوبة للنظام
$requiredTables = ['users', 'educational_projects', 'food_items', 'industrial_products', 'orders'];
foreach ($requiredTables as $table) {
    if (!checkTableExists($pdo, $table)) {
        // إذا كان أي جدول مفقود، توجيه إلى صفحة الإعداد
        header("Location: setup_database.php");
        exit();
    }
}

// إضافة عمود category إلى جدول educational_projects إذا لم يكن موجوداً
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM educational_projects LIKE 'category'");
    if ($stmt->rowCount() == 0) {
        // إضافة العمود بعد عمود department
        $pdo->exec("ALTER TABLE educational_projects ADD COLUMN category VARCHAR(100) DEFAULT NULL AFTER department");
    }
} catch(PDOException $e) {
    // تجاهل الخطأ إذا كان العمود موجوداً بالفعل
}
?>