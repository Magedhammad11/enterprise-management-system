<?php
// صفحة إدارة الأطعمة - إضافة وتعديل وحذف عناصر الطعام
require_once '../includes/config.php'; // إعدادات قاعدة البيانات
require_once '../includes/lang.php'; // إعدادات اللغة
require_once '../includes/auth.php'; // دوال المصادقة
redirectIfNotAdmin(); // التحقق من صلاحيات المدير

$message = ''; // رسالة للمستخدم
$messageType = ''; // نوع الرسالة (success أو error)

// معالجة عمليات CRUD (إنشاء، قراءة، تحديث، حذف)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                // إنشاء عنصر طعام جديد
                $name = $_POST['name'] ?? ''; // اسم الطعام
                $description = $_POST['description'] ?? ''; // الوصف
                $price = $_POST['price'] ?? 0; // السعر
                $category = $_POST['category'] ?? ''; // الفئة
                $available_quantity = $_POST['available_quantity'] ?? 0; // الكمية المتاحة
                $created_by = getCurrentUserId(); // معرف المستخدم المنشئ
                
                $food_image = ''; // اسم الصورة
                
                // معالجة رفع الصورة
                if (isset($_FILES['food_image']) && $_FILES['food_image']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['food_image'];
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION); // استخراج الامتداد
                    $filename = uniqid() . '.' . $ext; // إنشاء اسم فريد
                    $uploadPath = '../uploads/food/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        $food_image = $filename; // حفظ اسم الملف
                    }
                }
                
                try {
                    // إدراج عنصر الطعام في قاعدة البيانات
                    $stmt = $pdo->prepare("INSERT INTO food_items (name, description, price, category, food_image, available_quantity, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $description, $price, $category, $food_image, $available_quantity, $created_by]);
                    $message = t('food_added_success');
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = t('food_add_error') . ': ' . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'update':
                // تحديث عنصر طعام موجود
                $id = $_POST['id'] ?? 0; // معرف العنصر
                $name = $_POST['name'] ?? '';
                $description = $_POST['description'] ?? '';
                $price = $_POST['price'] ?? 0;
                $category = $_POST['category'] ?? '';
                $available_quantity = $_POST['available_quantity'] ?? 0;
                
                // الحصول على الصورة الحالية
                $stmt = $pdo->prepare("SELECT food_image FROM food_items WHERE id = ?");
                $stmt->execute([$id]);
                $existing = $stmt->fetch();
                $food_image = $existing['food_image'] ?? '';
                
                // معالجة رفع صورة جديدة
                if (isset($_FILES['food_image']) && $_FILES['food_image']['error'] === UPLOAD_ERR_OK) {
                    // حذف الصورة القديمة
                    if ($food_image && file_exists('../uploads/food/' . $food_image)) {
                        unlink('../uploads/food/' . $food_image);
                    }
                    $file = $_FILES['food_image'];
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $ext;
                    $uploadPath = '../uploads/food/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        $food_image = $filename;
                    }
                }
                
                try {
                    // تحديث بيانات العنصر في قاعدة البيانات
                    $stmt = $pdo->prepare("UPDATE food_items SET name = ?, description = ?, price = ?, category = ?, food_image = ?, available_quantity = ? WHERE id = ?");
                    $stmt->execute([$name, $description, $price, $category, $food_image, $available_quantity, $id]);
                    $message = t('food_updated_success');
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = t('food_update_error') . ': ' . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'delete':
                // حذف عنصر طعام
                $id = $_POST['id'] ?? 0;
                try {
                    // الحصول على الصورة قبل الحذف
                    $stmt = $pdo->prepare("SELECT food_image FROM food_items WHERE id = ?");
                    $stmt->execute([$id]);
                    $item = $stmt->fetch();
                    
                    // حذف الصورة من الخادم
                    if ($item['food_image'] && file_exists('../uploads/food/' . $item['food_image'])) {
                        unlink('../uploads/food/' . $item['food_image']);
                    }
                    
                    // حذف العنصر من قاعدة البيانات
                    $stmt = $pdo->prepare("DELETE FROM food_items WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = t('food_deleted_success');
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = t('food_delete_error') . ': ' . $e->getMessage();
                    $messageType = 'error';
                }
                break;
        }
    }
}

// Get all food items
$stmt = $pdo->query("SELECT fi.*, u.username as creator_name FROM food_items fi LEFT JOIN users u ON fi.created_by = u.id ORDER BY fi.created_at DESC");
$foodItems = $stmt->fetchAll();

// Get item for editing
$editItem = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM food_items WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editItem = $stmt->fetch();
}

$page_title = t('food_items') . ' - ' . t('admin_dashboard');
$show_home_link = true;
$home_path = '../index.php';
$css_path = '../css/style.css';
$cart_path = '../cart.php';
$dashboard_path = 'dashboard.php';
$logout_path = '../logout.php';
require_once '../includes/header.php';
?>
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        .form-section, .list-section {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #333;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-primary {
            background: #3498db;
            color: white;
        }
        .btn-success {
            background: #27ae60;
            color: white;
        }
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        .message {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        table th,
        table td {
            padding: 0.75rem;
            text-align: <?php echo $dir == 'rtl' ? 'right' : 'left'; ?>;
            border-bottom: 1px solid #ddd;
        }
        table th {
            background: #f8f9fa;
            font-weight: bold;
        }
        table tr:hover {
            background: #f8f9fa;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        .action-buttons form {
            display: inline;
        }
        .image-preview {
            max-width: 100px;
            max-height: 100px;
            border-radius: 4px;
            margin-top: 0.5rem;
        }
    </style>

    <main class="admin-container">
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Create/Edit Form -->
        <div class="form-section">
            <h2><?php echo $editItem ? t('edit_food_item') : t('add_new_food_item'); ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?php echo $editItem ? 'update' : 'create'; ?>">
                <?php if ($editItem): ?>
                    <input type="hidden" name="id" value="<?php echo $editItem['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label><?php echo t('name'); ?> *</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($editItem['name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('description'); ?></label>
                    <textarea name="description"><?php echo htmlspecialchars($editItem['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('price'); ?> *</label>
                    <input type="number" name="price" step="0.01" min="0" value="<?php echo $editItem['price'] ?? 0; ?>" required>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('category'); ?></label>
                    <input type="text" name="category" value="<?php echo htmlspecialchars($editItem['category'] ?? ''); ?>" placeholder="<?php echo t('example_food_category'); ?>">
                </div>
                
                <div class="form-group">
                    <label><?php echo t('available_quantity'); ?></label>
                    <input type="number" name="available_quantity" min="0" value="<?php echo $editItem['available_quantity'] ?? 0; ?>">
                </div>
                
                <div class="form-group">
                    <label><?php echo t('food_image'); ?></label>
                    <input type="file" name="food_image" accept="image/*">
                    <?php if ($editItem && $editItem['food_image']): ?>
                        <img src="../uploads/food/<?php echo htmlspecialchars($editItem['food_image']); ?>" class="image-preview" alt="Preview">
                    <?php endif; ?>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary"><?php echo $editItem ? t('update') : t('add'); ?></button>
                    <?php if ($editItem): ?>
                        <a href="food.php" class="btn btn-secondary"><?php echo t('cancel'); ?></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Food Items List -->
        <div class="list-section">
            <h2><?php echo t('food_items_list'); ?> (<?php echo count($foodItems); ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th><?php echo t('id'); ?></th>
                        <th><?php echo t('name'); ?></th>
                        <th><?php echo t('category'); ?></th>
                        <th><?php echo t('price'); ?></th>
                        <th><?php echo t('quantity'); ?></th>
                        <th><?php echo t('image'); ?></th>
                        <th><?php echo t('date'); ?></th>
                        <th><?php echo t('actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($foodItems)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center;"><?php echo t('no_food_items'); ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($foodItems as $item): ?>
                            <tr>
                                <td><?php echo $item['id']; ?></td>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo htmlspecialchars($item['category'] ?? '-'); ?></td>
                                <td><?php echo formatPriceWithCountry($item['price'], $_SESSION['country'] ?? null); ?></td>
                                <td><?php echo $item['available_quantity']; ?></td>
                                <td>
                                    <?php if ($item['food_image']): ?>
                                        <img src="../uploads/food/<?php echo htmlspecialchars($item['food_image']); ?>" class="image-preview" alt="Preview">
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($item['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $item['id']; ?>" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.9rem;"><?php echo t('edit'); ?></a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('<?php echo t('confirm_delete_item'); ?>');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.9rem;"><?php echo t('delete'); ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="../js/script.js"></script>
</body>
</html>

