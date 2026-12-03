<?php
// سكريبت الترحيل - تغيير نوع حقل أسماء الطلاب من VARCHAR(255) إلى TEXT
// هذا السكريبت يسمح بإدخال أسماء الطلاب وأرقام هواتفهم بشكل كامل
require_once 'includes/config.php'; // إعدادات قاعدة البيانات

try {
    // التحقق من نوع العمود الحالي
    $stmt = $pdo->query("SHOW COLUMNS FROM educational_projects WHERE Field = 'student_names'");
    $column = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($column) {
        $currentType = $column['Type']; // نوع العمود الحالي
        
        // التحقق من أن النوع هو TEXT بالفعل
        if (strpos(strtoupper($currentType), 'TEXT') !== false) {
            echo "✅ حقل أسماء الطلاب هو بالفعل من نوع TEXT<br>";
        } else {
            // تغيير النوع من VARCHAR إلى TEXT
            $pdo->exec("ALTER TABLE educational_projects MODIFY COLUMN student_names TEXT");
            echo "✅ تم تغيير نوع حقل أسماء الطلاب من VARCHAR(255) إلى TEXT بنجاح!<br>";
            echo "✅ يمكنك الآن إضافة أسماء الطلاب وأرقام هواتفهم بشكل كامل<br>";
        }
    } else {
        echo "❌ لم يتم العثور على حقل student_names في جدول educational_projects<br>";
    }
} catch(PDOException $e) {
    echo "❌ خطأ في تحديث الحقل: " . $e->getMessage() . "<br>";
}

echo "<a href='admin/educational.php' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>العودة إلى إدارة المشاريع التعليمية</a>";
?>

