<?php
// صفحة المشاريع التعليمية - عرض جميع مشاريع التخرج المتاحة
require_once 'includes/config.php'; // إعدادات قاعدة البيانات
require_once 'includes/auth.php'; // دوال المصادقة
require_once 'includes/lang.php'; // إعدادات اللغة

// اختيار فلتر القسم إذا تم تمريره
$selectedDept = $_GET['dept'] ?? '';

// خريطة ثابتة للترجمات للأقسام الشائعة
$staticMap = [
    'en' => ['All', 'Software Engineering', 'Mechanical Engineering', 'Communications Engineering', 'Electrical Engineering', 'Computer Engineering', 'Civil Engineering', 'Chemical Engineering', 'Seminar', 'summary'],
    'ar' => ['الكل', 'هندسة البرمجيات', 'هندسة الميكانيكا', 'هندسة الاتصالات', 'هندسة الكهرباء', 'هندسة الحاسوب', 'هندسة المدنية', 'هندسة الكيميائية', 'ندوة', 'ملخص']
];

// Insert Project-1 translation pair after Seminar (keep indexing aligned)
array_splice($staticMap['en'], 9, 0, 'Project-1');
array_splice($staticMap['ar'], 9, 0, 'مشروع-1');
//Insert Project-2 translation pair after Project-1 (keep indexing aligned)
array_splice($staticMap['en'], 10, 0, 'Project-2');
array_splice($staticMap['ar'], 10, 0, 'مشروع-2');
// جلب الأقسام الفعلية من قاعدة البيانات حتى تظهر القيم الموجودة
try {
    $deptRows = $pdo->query("SELECT DISTINCT TRIM(department) as department FROM educational_projects WHERE department IS NOT NULL AND TRIM(department) <> '' ORDER BY department COLLATE utf8mb4_general_ci")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $deptRows = [];
}

// دالة لمطابقة قيمة القسم مع تسمية مترجمة إن وُجدت في الخريطة الثابتة
function mapDeptLabel($raw, $lang, $staticMap) {
    $rawTrim = trim($raw);
    $arIndex = array_search($rawTrim, $staticMap['ar']);
    if ($arIndex !== false) return $staticMap[$lang][$arIndex] ?? $rawTrim;
    $enIndex = array_search($rawTrim, $staticMap['en']);
    if ($enIndex !== false) return $staticMap[$lang][$enIndex] ?? $rawTrim;
    return $rawTrim;
}

// بناء مصفوفة الخيارات: value = نص في DB، label = التسمية المعروضة (مترجمة إن أمكن)
$deptOptions = [];
$deptOptions[] = ['value' => '', 'label' => ($lang == 'ar' ? 'الكل' : 'All')];
foreach ($deptRows as $d) {
    $deptOptions[] = ['value' => $d, 'label' => mapDeptLabel($d, $lang, $staticMap)];
}

// أضف الأقسام الثابتة المعروفة أيضاً (إن لم تكن موجودة في DB) حتى تظهر كخيارات
foreach ($staticMap['en'] as $i => $enLabel) {
    if ($i === 0) continue; // تخطى 'All'
    $arLabel = $staticMap['ar'][$i] ?? $enLabel;
    $value = $enLabel; // استخدم الإنجليزية كقيمة افتراضية للفلترة
    // تحقق عدم التكرار في القيم الموجودة
    $exists = false;
    foreach ($deptOptions as $opt) {
        if ($opt['value'] === $value || $opt['value'] === $arLabel) { $exists = true; break; }
    }
    if (!$exists) {
        $deptOptions[] = ['value' => $value, 'label' => ($lang == 'ar' ? $arLabel : $enLabel) ];
    }
}

// جلب المشاريع التعليمية من قاعدة البيانات مع معالجة الأخطاء
try {
    // محاولة جلب المشاريع مع اسم المنشئ
    if ($selectedDept) {
        // دعم الفلترة عندما يختار المستخدم اسم القسم (قد يكون بالعربية أو الإنجليزية)
        $possible = [];
        $possible[] = $selectedDept;
        // إذا كانت القيمة تطابق أحد التسميات الثابتة، أضف كلا النسختين (en, ar)
        $enIndex = array_search($selectedDept, $staticMap['en']);
        $arIndex = array_search($selectedDept, $staticMap['ar']);
        if ($enIndex !== false) {
            $possible[] = $staticMap['ar'][$enIndex] ?? $staticMap['en'][$enIndex];
        }
        if ($arIndex !== false) {
            $possible[] = $staticMap['en'][$arIndex] ?? $staticMap['ar'][$arIndex];
        }
        // تأكد من إزالة التكرار
        $possible = array_values(array_unique(array_filter(array_map('trim', $possible))));

        // بناء استعلام مع IN حسب عدد القيم
        $placeholders = implode(',', array_fill(0, count($possible), '?'));
        $sql = "SELECT ep.*, u.username as creator_name FROM educational_projects ep LEFT JOIN users u ON ep.created_by = u.id WHERE ep.department IN ($placeholders) ORDER BY ep.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($possible);
        $projects = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query("SELECT ep.*, u.username as creator_name FROM educational_projects ep LEFT JOIN users u ON ep.created_by = u.id ORDER BY ep.created_at DESC");
        $projects = $stmt->fetchAll();
    }
} catch(PDOException $e) {
    // إذا فشل الاستعلام بسبب عمود مفقود، استخدم استعلام بديل
    try {
        $stmt = $pdo->query("SELECT ep.*, 'admin' as creator_name 
                             FROM educational_projects ep 
                             ORDER BY ep.created_at DESC");
        $projects = $stmt->fetchAll();
    } catch(PDOException $e2) {
        $projects = []; // تعيين مصفوفة فارغة في حالة الفشل
    }
}

$page_title = t('educational_services') . ' - ' . t('enterprise_system');
$show_home_link = true;
require_once 'includes/header.php';
?>

    <main>
        <div class="hero-section">
            <div class="container">
                <h1><?php echo t('educational_services'); ?></h1>
                <p><?php echo t('educational_desc'); ?></p>
            </div>
        </div>
        
        <div class="container" style="padding: 2rem 0;">
            <div style="margin-bottom:1.5rem; display:flex; align-items:center; gap:12px; justify-content:<?php echo ($dir=='rtl') ? 'flex-end' : 'flex-start'; ?>;">
                <label for="deptListBox" style="font-weight:600; margin-right:8px; display:inline-block;">
                    <?php echo t('department'); ?>:
                </label>
                <select id="deptListBox" aria-label="<?php echo t('department'); ?>" style="display:inline-block; min-width:240px; padding:10px; border-radius:8px;">
                    <?php foreach ($deptOptions as $opt):
                        $selectedAttr = ($selectedDept === $opt['value']) ? 'selected' : '';
                        $link = 'educational.php' . ($opt['value'] !== '' ? '?dept=' . urlencode($opt['value']) : '');
                    ?>
                        <option value="<?php echo htmlspecialchars($link); ?>" <?php echo $selectedAttr; ?>><?php echo htmlspecialchars($opt['label']); ?></option>
                    <?php endforeach; ?>
                </select>
                <script>
                    (function(){
                        var sel = document.getElementById('deptListBox');
                        if (!sel) return;
                        sel.addEventListener('change', function(){
                            var v = this.value;
                            if (v) window.location.href = v;
                        });
                    })();
                </script>
            </div>
            <?php if (empty($projects)): ?>
                <div class="card">
                    <p style="text-align: center; color: #666; font-size: 1.1rem;">
                        No projects available at the moment.
                    </p>
                </div>
            <?php else: ?>
                <div class="items-grid">
                    <?php foreach ($projects as $project): ?>
                        <div class="item-card">
                            <?php if (!empty($project['project_image'])): ?>
                                <img src="uploads/projects/<?php echo htmlspecialchars($project['project_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($project['title']); ?>" 
                                     class="item-image"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'400\' height=\'200\'/%3E%3Ctext fill=\'%23999\' font-family=\'sans-serif\' font-size=\'18\' dy=\'10.5\' font-weight=\'bold\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3Eمشروع تعليمي%3C/text%3E%3C/svg%3E';">
                            <?php else: ?>
                                <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                                    🎓
                                </div>
                            <?php endif; ?>
                            <div class="item-content">
                                <h3 class="item-title"><?php echo htmlspecialchars($project['title']); ?></h3>
                                <p class="item-description">
                                    <?php echo htmlspecialchars($project['description'] ?? 'No description'); ?>
                                </p>
                                <div style="margin-bottom: 1rem;">
                                    <p style="color: #666; margin: 0.3rem 0;">
                                        <strong>Department:</strong> <?php echo htmlspecialchars($project['department'] ?? 'Not specified'); ?>
                                    </p>
                                    <?php if (!empty($project['student_names'])): ?>
                                        <p style="color: #666; margin: 0.3rem 0;">
                                            <strong>Students:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($project['student_names'])); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($project['supervisor'])): ?>
                                        <p style="color: #666; margin: 0.3rem 0;">
                                            <strong>Supervisor:</strong> <?php echo htmlspecialchars($project['supervisor']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($project['project_file'])): ?>
                                    <a href="uploads/projects/<?php echo htmlspecialchars($project['project_file']); ?>" 
                                       target="_blank" 
                                       class="btn" 
                                       style="width: 100%; text-align: center; display: block;">
                                        View File
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p><?php echo t('footer_text'); ?></p>
        </div>
    </footer>

    <script src="js/script.js"></script>
    <script>
    (function(){
        var container = document.querySelector('.dept-select');
        if (!container) return;
        var box = document.getElementById('deptBox');
        var panel = document.getElementById('deptPanel');
        var selected = document.getElementById('deptSelected');
        function closePanel(){
            container.classList.remove('open');
            box.setAttribute('aria-expanded','false');
            panel.setAttribute('aria-hidden','true');
        }
        function openPanel(){
            container.classList.add('open');
            box.setAttribute('aria-expanded','true');
            panel.setAttribute('aria-hidden','false');
        }
        box.addEventListener('click', function(e){
            if (container.classList.contains('open')) closePanel(); else openPanel();
        });
        // update displayed selected text when a dept option is clicked
        panel.querySelectorAll('.dept-option').forEach(function(opt){
            opt.addEventListener('click', function(){
                // show the clicked label inside the box (use its text)
                selected.textContent = this.textContent;
                // allow normal navigation via link; panel will close by page reload
            });
        });

        // wire native select for mobile: navigate when changed
        var native = document.getElementById('deptNative');
        if (native) {
            native.addEventListener('change', function(){
                var v = this.value;
                if (v) window.location.href = v;
            });
        }
        // close when clicking outside
        document.addEventListener('click', function(e){
            if (!container.contains(e.target)) closePanel();
        });
        // keyboard toggle
        box.addEventListener('keydown', function(e){
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); box.click(); }
            if (e.key === 'Escape') closePanel();
        });
    })();
    </script>

<script>
document.getElementById('projectSearch').addEventListener('keyup', function() {
    let value = this.value.toLowerCase();
    let cards = document.querySelectorAll('.project-card');
    cards.forEach(card => {
        let name = card.innerText.toLowerCase();
        if(name.includes(value)){
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
});
</script>

</body>
</html>