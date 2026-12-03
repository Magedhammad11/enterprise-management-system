<?php
// صفحة إدارة المشاريع التعليمية - إضافة وتعديل وحذف مشاريع التخرج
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
                // إنشاء مشروع تعليمي جديد
                $title = $_POST['title'] ?? ''; // عنوان المشروع
                $description = $_POST['description'] ?? ''; // وصف المشروع
                $department = $_POST['department'] ?? ''; // القسم (يأتي الآن من القائمة)
                $category = $department; // مزامنة حقل الفئة مع القسم المختار
                $student_names = $_POST['student_names'] ?? ''; // أسماء الطلاب
                $supervisor = $_POST['supervisor'] ?? ''; // المشرف
                $created_by = getCurrentUserId(); // معرف المستخدم المنشئ
                
                $project_file = ''; // ملف المشروع
                $project_image = ''; // صورة المشروع
                
                // معالجة رفع ملف المشروع
                if (isset($_FILES['project_file']) && $_FILES['project_file']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['project_file'];
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION); // استخراج الامتداد
                    $filename = uniqid() . '.' . $ext; // إنشاء اسم فريد
                    $uploadPath = '../uploads/projects/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        $project_file = $filename; // حفظ اسم الملف
                    }
                }
                
                // معالجة رفع صورة المشروع
                if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['project_image'];
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $ext;
                    $uploadPath = '../uploads/projects/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        $project_image = $filename;
                    }
                }
                
                try {
                    // إدراج المشروع في قاعدة البيانات
                    $stmt = $pdo->prepare("INSERT INTO educational_projects (title, description, department, category, student_names, supervisor, project_file, project_image, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $description, $department, $category, $student_names, $supervisor, $project_file, $project_image, $created_by]);
                    $message = t('project_added_success');
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = t('project_add_error') . ': ' . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'update':
                // تحديث مشروع تعليمي موجود
                $id = $_POST['id'] ?? 0; // معرف المشروع
                $title = $_POST['title'] ?? '';
                $description = $_POST['description'] ?? '';
                $department = $_POST['department'] ?? '';
                $category = $department;
                $student_names = $_POST['student_names'] ?? '';
                $supervisor = $_POST['supervisor'] ?? '';
                
                // الحصول على أسماء الملفات الحالية
                $stmt = $pdo->prepare("SELECT project_file, project_image FROM educational_projects WHERE id = ?");
                $stmt->execute([$id]);
                $existing = $stmt->fetch();
                $project_file = $existing['project_file'] ?? '';
                $project_image = $existing['project_image'] ?? '';
                
                // معالجة رفع ملف جديد
                if (isset($_FILES['project_file']) && $_FILES['project_file']['error'] === UPLOAD_ERR_OK) {
                    // حذف الملف القديم
                    if ($project_file && file_exists('../uploads/projects/' . $project_file)) {
                        unlink('../uploads/projects/' . $project_file);
                    }
                    $file = $_FILES['project_file'];
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $ext;
                    $uploadPath = '../uploads/projects/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        $project_file = $filename;
                    }
                }
                
                // معالجة رفع صورة جديدة
                if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
                    // حذف الصورة القديمة
                    if ($project_image && file_exists('../uploads/projects/' . $project_image)) {
                        unlink('../uploads/projects/' . $project_image);
                    }
                    $file = $_FILES['project_image'];
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '.' . $ext;
                    $uploadPath = '../uploads/projects/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        $project_image = $filename;
                    }
                }
                
                try {
                    $stmt = $pdo->prepare("UPDATE educational_projects SET title = ?, description = ?, department = ?, category = ?, student_names = ?, supervisor = ?, project_file = ?, project_image = ? WHERE id = ?");
                    $stmt->execute([$title, $description, $department, $category, $student_names, $supervisor, $project_file, $project_image, $id]);
                    $message = t('project_updated_success');
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = t('project_update_error') . ': ' . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'delete':
                $id = $_POST['id'] ?? 0;
                try {
                    // Get file names before deletion
                    $stmt = $pdo->prepare("SELECT project_file, project_image FROM educational_projects WHERE id = ?");
                    $stmt->execute([$id]);
                    $project = $stmt->fetch();
                    
                    // Delete files
                    if ($project['project_file'] && file_exists('../uploads/projects/' . $project['project_file'])) {
                        unlink('../uploads/projects/' . $project['project_file']);
                    }
                    if ($project['project_image'] && file_exists('../uploads/projects/' . $project['project_image'])) {
                        unlink('../uploads/projects/' . $project['project_image']);
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM educational_projects WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = t('project_deleted_success');
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = t('project_delete_error') . ': ' . $e->getMessage();
                    $messageType = 'error';
                }
                break;
        }
    }
}

// Get all projects
$stmt = $pdo->query("SELECT ep.*, u.username as creator_name FROM educational_projects ep LEFT JOIN users u ON ep.created_by = u.id ORDER BY ep.created_at DESC");
$projects = $stmt->fetchAll();

// Get project for editing
$editProject = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM educational_projects WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editProject = $stmt->fetch();
}

$page_title = t('educational_projects') . ' - ' . t('admin_dashboard');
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
            <h2><?php echo $editProject ? t('edit_project') : t('add_new_project'); ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?php echo $editProject ? 'update' : 'create'; ?>">
                <?php if ($editProject): ?>
                    <input type="hidden" name="id" value="<?php echo $editProject['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label><?php echo t('title'); ?> *</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($editProject['title'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('description'); ?></label>
                    <textarea name="description"><?php echo htmlspecialchars($editProject['description'] ?? ''); ?></textarea>
                </div>
                
                <!-- Removed department text input; repurpose category select as department -->
                <div class="form-group">
                    <label><?php echo t('department'); ?></label>
                    <select name="department">
                        <option value=""><?php echo t('select-Department'); ?></option>
                        <?php
                        $categories = [
                            'en' => ['Software Engineering', 'Mechanical Engineering', 'Communications Engineering', 'Electrical Engineering',  'Civil Engineering', 'Chemical Engineering', 'Seminar','project-2', 'Project-1', 'summary'],
                            'ar' => ['هندسة البرمجيات', 'هندسة الميكانيكا', 'هندسة الاتصالات', 'هندسة الكهرباء', 'هندسة المدنية', 'هندسة الكيميائية', 'ندوة','مشروع-2', 'مشروع-1', '']
                        ];
                        $categoryValues = $categories[$lang];
                        $categoryKeys = $categories['en'];
                        for ($i = 0; $i < count($categoryKeys); $i++):
                            $key = $categoryKeys[$i];
                            $value = $categoryValues[$i];
                            $selected = (
                                (isset($editProject['department']) && ($editProject['department'] == $key || $editProject['department'] == $value)) ||
                                (isset($editProject['category']) && ($editProject['category'] == $key || $editProject['category'] == $value))
                            ) ? 'selected' : '';
                        ?>
                        <option value="<?php echo $value; ?>" <?php echo $selected; ?>><?php echo $value; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('student_names'); ?></label>
                    <textarea name="student_names" rows="5" placeholder="<?php echo t('enter_students_format'); ?>&#10;<?php echo t('students_format_example'); ?>"><?php echo htmlspecialchars($editProject['student_names'] ?? ''); ?></textarea>
                    <small style="color: #666; font-size: 0.9rem; display: block; margin-top: 0.5rem;"><?php echo t('students_format_example'); ?></small>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('supervisor'); ?></label>
                    <input type="text" name="supervisor" value="<?php echo htmlspecialchars($editProject['supervisor'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label><?php echo t('project_file'); ?></label>
                    <input type="file" name="project_file" accept=".pdf,.doc,.docx">
                    <?php if ($editProject && $editProject['project_file']): ?>
                        <p><?php echo t('current_file'); ?>: <a href="../uploads/projects/<?php echo htmlspecialchars($editProject['project_file']); ?>" target="_blank"><?php echo t('view'); ?></a></p>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('project_image'); ?></label>
                    <input type="file" name="project_image" accept="image/*">
                    <?php if ($editProject && $editProject['project_image']): ?>
                        <img src="../uploads/projects/<?php echo htmlspecialchars($editProject['project_image']); ?>" class="image-preview" alt="Preview">
                    <?php endif; ?>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary"><?php echo $editProject ? t('update') : t('add'); ?></button>
                    <?php if ($editProject): ?>
                        <a href="educational.php" class="btn btn-secondary"><?php echo t('cancel'); ?></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Projects List -->
        <div class="list-section">
            <h2><?php echo t('projects_list'); ?> (<?php echo count($projects); ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th><?php echo t('id'); ?></th>
                        <th><?php echo t('title'); ?></th>
                        <th><?php echo t('department'); ?></th>
                        <th><?php echo t('category'); ?></th>
                        <th><?php echo t('students'); ?></th>
                        <th><?php echo t('supervisor'); ?></th>
                        <th><?php echo t('image'); ?></th>
                        <th><?php echo t('date'); ?></th>
                        <th><?php echo t('actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($projects)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center;"><?php echo t('no_projects'); ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($projects as $project): ?>
                            <tr>
                                <td><?php echo $project['id']; ?></td>
                                <td><?php echo htmlspecialchars($project['title']); ?></td>
                                <td><?php echo htmlspecialchars($project['department'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($project['category'] ?? '-'); ?></td>
                                <td style="white-space: pre-line;"><?php echo htmlspecialchars($project['student_names'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($project['supervisor'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($project['project_image']): ?>
                                        <img src="../uploads/projects/<?php echo htmlspecialchars($project['project_image']); ?>" class="image-preview" alt="Preview">
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($project['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?edit=<?php echo $project['id']; ?>" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.9rem;"><?php echo t('edit'); ?></a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('<?php echo t('confirm_delete_project'); ?>');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $project['id']; ?>">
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

