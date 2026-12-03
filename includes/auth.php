<?php
// ملف دوال المصادقة والتحقق من صلاحيات المستخدمين

// دالة للتحقق من تسجيل دخول المستخدم
function isLoggedIn() {
    return isset($_SESSION['user_id']); // التحقق من وجود معرف المستخدم في الجلسة
}

// دالة للتحقق من كون المستخدم مدير
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; // التحقق من دور المستخدم
}

// دالة لإعادة توجيه المستخدم إلى صفحة تسجيل الدخول إذا لم يكن مسجلاً
function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: login.php"); // إعادة التوجيه إلى صفحة تسجيل الدخول
        exit();
    }
}

// دالة لإعادة توجيه المستخدم إلى الصفحة الرئيسية إذا لم يكن مديراً
function redirectIfNotAdmin() {
    if (!isAdmin()) {
        header("Location: ../index.php"); // إعادة التوجيه إلى الصفحة الرئيسية
        exit();
    }
}

// دالة للحصول على معرف المستخدم الحالي
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null; // إرجاع معرف المستخدم أو null إذا لم يكن موجوداً
}

// دالة للحصول على اسم المستخدم الحالي
function getCurrentUsername() {
    return $_SESSION['username'] ?? 'زائر'; // إرجاع اسم المستخدم أو 'زائر' كقيمة افتراضية
}
?>