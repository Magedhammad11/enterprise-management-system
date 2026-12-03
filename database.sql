-- إنشاء قاعدة البيانات والجداول
CREATE DATABASE IF NOT EXISTS enterprise_system;
USE enterprise_system;

-- جدول المستخدمين
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول المشاريع التعليمية
CREATE TABLE IF NOT EXISTS educational_projects (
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
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- جدول عناصر الطعام
CREATE TABLE IF NOT EXISTS food_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(100),
    food_image VARCHAR(255),
    available_quantity INT DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- جدول المنتجات الصناعية
CREATE TABLE IF NOT EXISTS industrial_products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    price DECIMAL(10,2),
    product_image VARCHAR(255),
    available_quantity INT DEFAULT 0,
    specifications TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- جدول الطلبات
CREATE TABLE IF NOT EXISTS orders (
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
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- إضافة مستخدم مدير افتراضي (كلمة المرور: password)
INSERT INTO users (username, email, password, role) 
VALUES ('admin', 'admin@enterprise.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- بيانات تجريبية للمشاريع التعليمية
INSERT INTO educational_projects (title, description, department, student_names, supervisor, created_by) VALUES
('نظام إدارة المستشفيات', 'نظام متكامل لإدارة المستشفيات والعيادات الطبية', 'هندسة البرمجيات', 'أحمد محمد، فاطمة علي', 'د. خالد عبدالله', 1),
('روبوت للتصنيع الذكي', 'تصميم وتنفيذ روبوت لخطوط الإنتاج الصناعي', 'هندسة الميكانيكا', 'محمد السعيد، سارة أحمد', 'د. عمر الفاروق', 1),
('شبكة اتصالات آمنة', 'تصميم شبكة اتصالات مع نظام حماية متقدم', 'هندسة الاتصالات', 'يوسف محمد، لمى حسن', 'د. إبراهيم كمال', 1);

-- بيانات تجريبية للطعام
INSERT INTO food_items (name, description, price, category, available_quantity, created_by) VALUES
('برجر لحم', 'برجر لحم طازج مع الخضار والصلصة الخاصة', 25.00, 'وجبات سريعة', 50, 1),
('بيتزا كبيرة', 'بيتزا بحجم كبير مع الجبن والصلصة', 35.00, 'وجبات سريعة', 30, 1),
('عصير برتقال طازج', 'عصير برتقال طازج 100%', 8.00, 'مشروبات', 100, 1),
('تشيز كيك', 'تشيز كيك بالفراولة والكريمة', 15.00, 'حلويات', 20, 1);

-- بيانات تجريبية للمنتجات الصناعية
INSERT INTO industrial_products (name, description, category, price, specifications, created_by) VALUES
('مخرطة CNC', 'مخرطة تحكم رقمي بالكمبيوتر للتصنيع الدقيق', 'آلات', 50000.00, 'قدرة: 10HP، دقة: 0.001mm، سرعة: 6000RPM', 1),
('أسلاك نحاسية', 'أسلاك نحاسية عالية الجودة للتطبيقات الكهربائية', 'مواد خام', 150.00, 'قطر: 2.5mm، نقاوة: 99.9%، طول: 100m', 1),
('مطرقة هيدروليكية', 'مطرقة هيدروليكية لأعمال البناء والتشييد', 'معدات', 8000.00, 'قوة: 15J، وزن: 25kg، ضغط: 150Bar', 1);
-- بيانات تجريبية إضافية للمشاريع التعليمية
INSERT INTO educational_projects (title, description, department, student_names, supervisor, project_file, created_by) VALUES
('نظام ذكي لإدارة الطاقة', 'نظام متكامل لإدارة وتوزيع الطاقة في المدن الذكية', 'هندسة الكهرباء', 'سعيد أحمد، نورا محمد', 'د. أحمد الخالد', 'smart_energy.pdf', 1),
('تطبيق للواقع الافتراضي في التعليم', 'تطبيق يستخدم تقنيات الواقع الافتراضي لتحسين تجربة التعليم', 'هندسة الحاسوب', 'فهد العتيبي، لمى القحطاني', 'د. محمد الشهري', 'vr_education.pdf', 1),
('تصميم جسر حديث', 'تصميم مبتكر لجسر بطول 500 متر باستخدام أحدث التقنيات', 'هندسة المدني', 'خالد الفهد، سارة العلي', 'د. علي الجابر', 'bridge_design.pdf', 1),
('روبوت للخدمات الطبية', 'تصميم روبوت لتقديم الخدمات الطبية في المستشفيات', 'هندسة الميكانيكا', 'نواف الرشيد، هيا السديري', 'د. فاطمة الناصر', 'medical_robot.pdf', 1);

-- بيانات تجريبية إضافية للطعام
INSERT INTO food_items (name, description, price, category, available_quantity, created_by) VALUES
('شاورما دجاج', 'شاورما دجاج طازجة مع الخضار والصلصة الخاصة', 18.00, 'وجبات سريعة', 25, 1),
('ساندوتش كباب', 'ساندوتش كباب لحم مع البصل والطماطم', 22.00, 'وجبات سريعة', 30, 1),
('قهوة إسبريسو', 'قهوة إسبريسو إيطالية عالية الجودة', 12.00, 'مشروبات', 80, 1),
('تشيز برجر', 'برجر بالجبنة الذائبة والخضار الطازجة', 28.00, 'وجبات سريعة', 15, 1),
('سلطة سيزر', 'سلطة سيزر مع الدجاج والصلصة الخاصة', 20.00, 'أطباق رئيسية', 20, 1),
('كيك الشوكولاتة', 'كيك شوكولاتة غنية بالكريمة', 18.00, 'حلويات', 12, 1);

-- بيانات تجريبية إضافية للمنتجات الصناعية
INSERT INTO industrial_products (name, description, category, price, specifications, created_by) VALUES
('مولد كهربائي', 'مولد كهربائي بقدرة 5000 وات للمصانع والمنشآت', 'معدات', 15000.00, 'القدرة: 5000W, الجهد: 220V/380V, الوقود: ديزل', 1),
('أسلاك ألمنيوم', 'أسلاك ألمنيوم عالية الجودة للتطبيقات الكهربائية', 'مواد خام', 85.00, 'قطر: 4mm, نقاوة: 99.7%, طول: 50m', 1),
('ماكينة لحام', 'ماكينة لحام متطورة للاستخدام الصناعي', 'آلات', 7500.00, 'قدرة: 200A, جهد: 220V, وزن: 15kg', 1),
('طابعة 3D صناعية', 'طابعة ثلاثية الأبعاد للتصنيع السريع', 'آلات', 45000.00, 'دقة: 0.1mm, حجم: 300x300x300mm, مواد: PLA, ABS', 1),
('مواد بلاستيكية', 'مواد بلاستيكية خام للتصنيع', 'مواد خام', 120.00, 'نوع: ABS, لون: أبيض, كمية: 25kg', 1);