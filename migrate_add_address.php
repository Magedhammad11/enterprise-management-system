<?php
// سكريبت الترحيل - إضافة حقول العنوان إلى جدول الطلبات
// هذا السكريبت يضيف حقول العنوان الكاملة للطلبات
require_once 'includes/config.php'; // إعدادات قاعدة البيانات

// التحقق من وجود الأعمدة وإضافتها إذا لم تكن موجودة
$columns_to_add = [
    'full_name' => "VARCHAR(255) DEFAULT NULL AFTER user_id", // الاسم الكامل
    'phone' => "VARCHAR(20) DEFAULT NULL AFTER full_name", // رقم الهاتف
    'address_line1' => "VARCHAR(255) DEFAULT NULL AFTER phone", // العنوان الرئيسي
    'address_line2' => "VARCHAR(255) DEFAULT NULL AFTER address_line1", // عنوان إضافي
    'city' => "VARCHAR(100) DEFAULT NULL AFTER address_line2", // المدينة
    'postal_code' => "VARCHAR(20) DEFAULT NULL AFTER city", // الرمز البريدي
    'country' => "VARCHAR(100) DEFAULT 'Saudi Arabia' AFTER postal_code" // الدولة
];

$added_count = 0; // عدد الأعمدة المضافة
$existing_count = 0; // عدد الأعمدة الموجودة بالفعل

foreach ($columns_to_add as $column_name => $column_def) {
    try {
        // التحقق من وجود العمود
        $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE '$column_name'");
        if ($stmt->rowCount() == 0) {
            // العمود غير موجود، إضافته
            $pdo->exec("ALTER TABLE orders ADD COLUMN $column_name $column_def");
            $added_count++;
        } else {
            $existing_count++;
        }
    } catch(PDOException $e) {
        // إذا كان الخطأ بسبب وجود العمود مسبقاً، هذا مقبول
        if (strpos($e->getMessage(), 'Duplicate column name') === false) {
            echo "❌ Error adding column $column_name: " . $e->getMessage() . "<br>";
        } else {
            $existing_count++;
        }
    }
}

if ($added_count > 0) {
    echo "✅ Successfully added $added_count new address fields to the orders table!<br>";
}
if ($existing_count > 0) {
    echo "✅ $existing_count fields already exist in the orders table<br>";
}
if ($added_count == 0 && $existing_count == count($columns_to_add)) {
    echo "✅ All address fields already exist in the orders table<br>";
}

echo "<a href='cart.php' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>Back to Shopping Cart</a>";
?>

