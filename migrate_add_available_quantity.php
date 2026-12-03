<?php
// سكريبت ترحيل: إضافة عمود available_quantity إلى جدول industrial_products إذا كان مفقوداً
require_once 'includes/config.php';

try {
    // التحقق من وجود العمود
    $stmt = $pdo->query("SHOW COLUMNS FROM industrial_products LIKE 'available_quantity'");
    if ($stmt->rowCount() == 0) {
        // إضافة العمود
        $pdo->exec("ALTER TABLE industrial_products ADD COLUMN available_quantity INT DEFAULT 0 AFTER product_image");
        echo "✅ تم إضافة العمود available_quantity إلى جدول industrial_products بنجاح.<br>";
    } else {
        echo "ℹ️ العمود available_quantity موجود بالفعل في جدول industrial_products.<br>";
    }
} catch (PDOException $e) {
    echo "❌ فشل الترحيل: " . $e->getMessage() . "<br>";
}

echo "<a href='admin/industrial.php' style='display:inline-block;margin-top:10px;padding:8px 12px;background:#667eea;color:#fff;text-decoration:none;border-radius:4px;'>العودة لإدارة المنتجات</a>";

?>
