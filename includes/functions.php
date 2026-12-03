<?php
// ملف الدوال المساعدة المستخدمة في النظام

// دالة لرفع الملفات إلى الخادم
if (!function_exists('uploadFile')) {
function uploadFile($file, $target_dir) {
    // التحقق من عدم وجود أخطاء في رفع الملف
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ["success" => false, "message" => "خطأ في رفع الملف"];
    }
    
    // استخراج امتداد الملف
    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    
    // إنشاء اسم فريد للملف لتجنب التكرار
    $new_filename = uniqid() . '_' . time() . '.' . $imageFileType;
    $target_path = $target_dir . $new_filename;
    
    // السماح بصيغ معينة فقط للأمان
    $allowed_types = ["jpg", "png", "jpeg", "gif", "pdf", "doc", "docx"];
    if (!in_array($imageFileType, $allowed_types)) {
        return ["success" => false, "message" => "نوع الملف غير مسموح به. المسموح: " . implode(', ', $allowed_types)];
    }
    
    // التحقق من حجم الملف (5MB كحد أقصى)
    if ($file["size"] > 5000000) {
        return ["success" => false, "message" => "حجم الملف كبير جداً. الحد الأقصى 5MB"];
    }
    
    // نقل الملف من المجلد المؤقت إلى المجلد المطلوب
    if (move_uploaded_file($file["tmp_name"], $target_path)) {
        return ["success" => true, "filename" => $new_filename]; // إرجاع اسم الملف الجديد
    } else {
        return ["success" => false, "message" => "خطأ في رفع الملف"];
    }
}
}

// دالة لتنظيف وتطهير البيانات المدخلة من المستخدم
function sanitizeInput($data) {
    // إزالة المسافات الزائدة، إزالة HTML tags، وتحويل الأحرف الخاصة
    return htmlspecialchars(strip_tags(trim($data)));
}

// دالة لتنسيق السعر مع إضافة رمز العملة
function formatPrice($price) {
    return number_format($price, 2) . ' ر.س'; // تنسيق السعر بمنزلتين عشريتين وإضافة ريال سعودي
}

// إرجاع رمز العملة حسب اسم الدولة
function getCurrencySymbol($country = null) {
    $lang = $_SESSION['lang'] ?? 'en';
    $c = strtolower(trim((string)$country));
    $map = [
        'saudi arabia' => ['en' => 'SAR', 'ar' => 'ر.س'],
        'saudi' => ['en' => 'SAR', 'ar' => 'ر.س'],
        'united arab emirates' => ['en' => 'AED', 'ar' => 'د.إ'],
        'uae' => ['en' => 'AED', 'ar' => 'د.إ'],
        'united states' => ['en' => 'USD', 'ar' => '$'],
        'usa' => ['en' => 'USD', 'ar' => '$'],
        'egypt' => ['en' => 'EGP', 'ar' => 'ج.م'],
        'qatar' => ['en' => 'QAR', 'ar' => 'ر.ق'],
        'bahrain' => ['en' => 'BHD', 'ar' => 'ب.د'],
        'oman' => ['en' => 'OMR', 'ar' => 'ر.ع.'],
        'kuwait' => ['en' => 'KWD', 'ar' => 'د.ك'],
        'jordan' => ['en' => 'JOD', 'ar' => 'د.ا'],
    ];

    if (!$c) return '';
    if (isset($map[$c])) return $map[$c][$lang] ?? $map[$c]['en'];
    foreach ($map as $key => $vals) {
        if (strpos($c, $key) !== false) return $vals[$lang] ?? $vals['en'];
    }
    return '';
}

// تنسيق السعر وإضافة رمز العملة حسب الدولة (إن توفرت)
function formatPriceWithCountry($price, $country = null) {
    $symbol = getCurrencySymbol($country ?? ($_SESSION['country'] ?? null));
    $num = number_format($price, 2);
    return $symbol ? $num . ' ' . $symbol : $num;
}

// دالة للحصول على رابط الموقع الأساسي
function getBaseUrl() {
    // تحديد البروتوكول (http أو https)
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST']; // اسم النطاق
    $path = dirname($_SERVER['SCRIPT_NAME']); // مسار الملف الحالي
    return $protocol . "://" . $host . $path; // إرجاع الرابط الكامل
}
?>