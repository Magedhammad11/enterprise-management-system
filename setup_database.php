<?php
// صفحة إعداد قاعدة البيانات - إنشاء قاعدة البيانات والجداول المطلوبة
session_start(); // بدء الجلسة

// إعدادات الاتصال بقاعدة البيانات
define('DB_HOST', 'localhost'); // عنوان خادم قاعدة البيانات
define('DB_USER', 'root'); // اسم مستخدم قاعدة البيانات
define('DB_PASS', ''); // كلمة مرور قاعدة البيانات
define('DB_NAME', 'enterprise_system'); // اسم قاعدة البيانات

try {
    // الاتصال بخادم قاعدة البيانات
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // إنشاء قاعدة البيانات إذا لم تكن موجودة
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    $pdo->exec("USE " . DB_NAME); // استخدام قاعدة البيانات
    
    echo "✅ تم إنشاء/الاتصال بقاعدة البيانات بنجاح<br>";
    
} catch(PDOException $e) {
    die("❌ فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// إنشاء الجداول المطلوبة للنظام
$tables = [
    // جدول المستخدمين - يخزن معلومات المستخدمين والمديرين
    "CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('user', 'admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    // جدول المشاريع التعليمية - يخزن مشاريع التخرج
    "CREATE TABLE IF NOT EXISTS educational_projects (
        id INT PRIMARY KEY AUTO_INCREMENT,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        department VARCHAR(100),
        student_names VARCHAR(255),
        supervisor VARCHAR(100),
        project_file VARCHAR(255),
        project_image VARCHAR(255),
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    // جدول عناصر الطعام - يخزن عناصر الطعام المتاحة للطلب
    "CREATE TABLE IF NOT EXISTS food_items (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        category VARCHAR(100),
        food_image VARCHAR(255),
        available_quantity INT DEFAULT 0,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    // جدول المنتجات الصناعية - يخزن المنتجات الصناعية المتاحة للشراء
    "CREATE TABLE IF NOT EXISTS industrial_products (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        category VARCHAR(100),
        price DECIMAL(10,2),
        product_image VARCHAR(255),
        available_quantity INT DEFAULT 0,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    // جدول الطلبات - يخزن طلبات المستخدمين
    "CREATE TABLE IF NOT EXISTS orders (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        full_name VARCHAR(255) DEFAULT NULL,
        phone VARCHAR(20) DEFAULT NULL,
        address_line1 VARCHAR(255) DEFAULT NULL,
        address_line2 VARCHAR(255) DEFAULT NULL,
        city VARCHAR(100) DEFAULT NULL,
        postal_code VARCHAR(20) DEFAULT NULL,
        country VARCHAR(100) DEFAULT 'السعودية',
        items TEXT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables as $table) {
    try {
        $pdo->exec($table);
        echo "✅ تم إنشاء الجدول بنجاح<br>";
    } catch(PDOException $e) {
        echo "❌ خطأ في إنشاء الجدول: " . $e->getMessage() . "<br>";
    }
}

// إضافة المستخدم المدير الافتراضي
try {
    $checkAdmin = $pdo->query("SELECT COUNT(*) FROM users WHERE username = 'admin'")->fetchColumn();
    
    if ($checkAdmin == 0) {
        $hashed_password = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@enterprise.com', $hashed_password, 'admin']);
        echo "✅ تم إنشاء المستخدم المدير بنجاح<br>";
        echo "🔑 اسم المستخدم: admin<br>";
        echo "🔐 كلمة المرور: password<br>";
    } else {
        echo "✅ المستخدم المدير موجود بالفعل<br>";
    }
} catch(PDOException $e) {
    echo "❌ خطأ في إنشاء المستخدم المدير: " . $e->getMessage() . "<br>";
}

// إضافة بيانات تجريبية
try {
    // بيانات المشاريع التعليمية
    $educational_projects = [
        ['نظام إدارة المستشفيات', 'نظام متكامل لإدارة المستشفيات والعيادات الطبية', 'هندسة البرمجيات', 'أحمد محمد، فاطمة علي', 'د. خالد عبدالله', 1],
        ['روبوت للتصنيع الذكي', 'تصميم وتنفيذ روبوت لخطوط الإنتاج الصناعي', 'هندسة الميكانيكا', 'محمد السعيد، سارة أحمد', 'د. عمر الفاروق', 1],
        ['شبكة اتصالات آمنة', 'تصميم شبكة اتصالات مع نظام حماية متقدم', 'هندسة الاتصالات', 'يوسف محمد، لمى حسن', 'د. إبراهيم كمال', 1],
        ['نظام ذكي لإدارة الطاقة', 'نظام متكامل لإدارة وتوزيع الطاقة في المدن الذكية', 'هندسة الكهرباء', 'سعيد أحمد، نورا محمد', 'د. أحمد الخالد', 1],
        ['تطبيق للواقع الافتراضي في التعليم', 'تطبيق يستخدم تقنيات الواقع الافتراضي لتحسين تجربة التعليم', 'هندسة الحاسوب', 'فهد العتيبي، لمى القحطاني', 'د. محمد الشهري', 1]
    ];

    $checkProjects = $pdo->query("SELECT COUNT(*) FROM educational_projects")->fetchColumn();
    if ($checkProjects == 0) {
        $stmt = $pdo->prepare("INSERT INTO educational_projects (title, description, department, student_names, supervisor, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($educational_projects as $project) {
            $stmt->execute($project);
        }
        echo "✅ تم إضافة المشاريع التعليمية التجريبية<br>";
    }

    // بيانات الطعام
    $food_items = [
        ['برجر لحم', 'برجر لحم طازج مع الخضار والصلصة الخاصة', 25.00, 'وجبات سريعة', 50, 1],
        ['بيتزا كبيرة', 'بيتزا بحجم كبير مع الجبن والصلصة', 35.00, 'وجبات سريعة', 30, 1],
        ['عصير برتقال طازج', 'عصير برتقال طازج 100%', 8.00, 'مشروبات', 100, 1],
        ['تشيز كيك', 'تشيز كيك بالفراولة والكريمة', 15.00, 'حلويات', 20, 1],
        ['شاورما دجاج', 'شاورما دجاج طازجة مع الخضار والصلصة الخاصة', 18.00, 'وجبات سريعة', 25, 1],
        ['قهوة إسبريسو', 'قهوة إسبريسو إيطالية عالية الجودة', 12.00, 'مشروبات', 80, 1]
    ];

    $checkFood = $pdo->query("SELECT COUNT(*) FROM food_items")->fetchColumn();
    if ($checkFood == 0) {
        $stmt = $pdo->prepare("INSERT INTO food_items (name, description, price, category, available_quantity, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($food_items as $food) {
            $stmt->execute($food);
        }
        echo "✅ تم إضافة عناصر الطعام التجريبية<br>";
    }

    // بيانات المنتجات الصناعية
    $industrial_products = [
        ['مخرطة CNC', 'مخرطة تحكم رقمي بالكمبيوتر للتصنيع الدقيق', 'آلات', 50000.00, 1, 1],
        ['أسلاك نحاسية', 'أسلاك نحاسية عالية الجودة للتطبيقات الكهربائية', 'مواد خام', 150.00, 10, 1],
        ['مطرقة هيدروليكية', 'مطرقة هيدروليكية لأعمال البناء والتشييد', 'معدات', 8000.00, 3, 1],
        ['مولد كهربائي', 'مولد كهربائي بقدرة 5000 وات للمصانع والمنشآت', 'معدات', 15000.00, 2, 1],
        ['ماكينة لحام', 'ماكينة لحام متطورة للاستخدام الصناعي', 'آلات', 7500.00, 4, 1]
    ];

    $checkIndustrial = $pdo->query("SELECT COUNT(*) FROM industrial_products")->fetchColumn();
    if ($checkIndustrial == 0) {
        $stmt = $pdo->prepare("INSERT INTO industrial_products (name, description, category, price, available_quantity, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($industrial_products as $product) {
            $stmt->execute($product);
        }
        echo "✅ تم إضافة المنتجات الصناعية التجريبية<br>";
    }

} catch(PDOException $e) {
    echo "❌ خطأ في إضافة البيانات التجريبية: " . $e->getMessage() . "<br>";
}

echo "<br><strong>🎉 تم إعداد قاعدة البيانات بنجاح!</strong><br>";
echo "<a href='index.php' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>الذهاب إلى الصفحة الرئيسية</a>";

?>