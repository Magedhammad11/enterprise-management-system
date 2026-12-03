<?php
// صفحة إدارة الطلبات - عرض وتحديث حالة الطلبات
require_once '../includes/config.php'; // إعدادات قاعدة البيانات
require_once '../includes/lang.php'; // إعدادات اللغة
require_once '../includes/auth.php'; // دوال المصادقة
redirectIfNotAdmin(); // التحقق من صلاحيات المدير

$message = ''; // رسالة للمستخدم
$messageType = ''; // نوع الرسالة (success أو error)

// معالجة تحديث حالة الطلب
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $id = $_POST['id'] ?? 0; // معرف الطلب
        $status = $_POST['status'] ?? 'pending'; // الحالة الجديدة
        
        try {
            // تحديث حالة الطلب في قاعدة البيانات
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            $message = t('order_status_updated');
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = t('order_status_update_error') . ': ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// جلب جميع الطلبات مع معلومات المستخدمين
$stmt = $pdo->query("SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC");
$orders = $stmt->fetchAll();

// جلب طلب محدد للعرض
$viewOrder = null;
if (isset($_GET['action']) && $_GET['action'] === 'view' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $stmt->execute([$_GET['id']]);
    $viewOrder = $stmt->fetch();
    if ($viewOrder) {
        // فك تشفير عناصر الطلب من JSON
        $viewOrder['items'] = json_decode($viewOrder['items'], true);
    }
}

$page_title = t('orders') . ' - ' . t('admin_dashboard');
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
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-confirmed {
            background-color: #cce7ff;
            color: #004085;
        }
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            font-size: 0.9rem;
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
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        .order-details {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1rem;
        }
        .order-details h3 {
            margin-top: 0;
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 1rem;
            background: white;
            margin-bottom: 0.5rem;
            border-radius: 4px;
            border: 1px solid #ddd;
        }
        .order-item-info {
            flex: 1;
        }
        .order-item-price {
            font-weight: bold;
            color: #27ae60;
        }
        .status-form {
            display: inline;
        }
        .status-form select {
            padding: 0.3rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-left: 0.5rem;
        }
        .status-form button {
            padding: 0.3rem 0.8rem;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 0.5rem;
        }
    </style>

    <main class="admin-container">
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($viewOrder): ?>
            <!-- Order Details View -->
            <div class="form-section">
                <h2><?php echo t('order_details'); ?> #<?php echo $viewOrder['id']; ?></h2>
                <div class="order-details">
                    <div style="margin-bottom: 1rem;">
                        <strong><?php echo t('user'); ?>:</strong> <?php echo htmlspecialchars($viewOrder['username']); ?> (<?php echo htmlspecialchars($viewOrder['email']); ?>)
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong><?php echo t('total_amount'); ?>:</strong> <?php echo formatPriceWithCountry($viewOrder['total_amount'], $_SESSION['country'] ?? null); ?>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong><?php echo t('status'); ?>:</strong> 
                        <span class="status-badge status-<?php echo $viewOrder['status']; ?>">
                            <?php 
                            $statusLabels = [
                                'pending' => t('pending'),
                                'confirmed' => t('confirmed'),
                                'completed' => t('completed'),
                                'cancelled' => t('cancelled')
                            ];
                            echo $statusLabels[$viewOrder['status']] ?? $viewOrder['status'];
                            ?>
                        </span>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <strong><?php echo t('created_at'); ?>:</strong> <?php echo date('Y-m-d H:i:s', strtotime($viewOrder['created_at'])); ?>
                    </div>
                    <?php if ($viewOrder['updated_at'] != $viewOrder['created_at']): ?>
                        <div style="margin-bottom: 1rem;">
                            <strong><?php echo t('last_updated'); ?>:</strong> <?php echo date('Y-m-d H:i:s', strtotime($viewOrder['updated_at'])); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($viewOrder['full_name']) || !empty($viewOrder['phone']) || !empty($viewOrder['address_line1'])): ?>
                        <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 2px solid #ddd;">
                            <h3 style="margin-bottom: 1rem; color: #333;"><?php echo t('delivery_address'); ?></h3>
                            <?php if (!empty($viewOrder['full_name'])): ?>
                                <div style="margin-bottom: 0.5rem;">
                                    <strong><?php echo t('full_name'); ?>:</strong> <?php echo htmlspecialchars($viewOrder['full_name']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($viewOrder['phone'])): ?>
                                <div style="margin-bottom: 0.5rem;">
                                    <strong><?php echo t('phone_number'); ?>:</strong> <?php echo htmlspecialchars($viewOrder['phone']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($viewOrder['address_line1'])): ?>
                                <div style="margin-bottom: 0.5rem;">
                                    <strong><?php echo t('address'); ?>:</strong> <?php echo htmlspecialchars($viewOrder['address_line1']); ?>
                                    <?php if (!empty($viewOrder['address_line2'])): ?>
                                        <br><?php echo htmlspecialchars($viewOrder['address_line2']); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($viewOrder['city'])): ?>
                                <div style="margin-bottom: 0.5rem;">
                                    <strong><?php echo t('city'); ?>:</strong> <?php echo htmlspecialchars($viewOrder['city']); ?>
                                    <?php if (!empty($viewOrder['postal_code'])): ?>
                                        - <?php echo htmlspecialchars($viewOrder['postal_code']); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($viewOrder['country'])): ?>
                                <div style="margin-bottom: 0.5rem;">
                                    <strong><?php echo t('country'); ?>:</strong> <?php echo htmlspecialchars($viewOrder['country']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <h3><?php echo t('order_items'); ?>:</h3>
                    <?php if (!empty($viewOrder['items']) && is_array($viewOrder['items'])): ?>
                        <?php foreach ($viewOrder['items'] as $item): ?>
                            <div class="order-item">
                                <div class="order-item-info">
                                    <h4><?php echo htmlspecialchars($item['name'] ?? 'Unknown'); ?></h4>
                                    <p><?php echo t('type'); ?>: <?php echo ($item['type'] ?? 'unknown') === 'food' ? t('food_items') : t('industrial_products'); ?></p>
                                    <p><?php echo t('quantity'); ?>: <?php echo $item['quantity'] ?? 0; ?></p>
                                    <p><?php echo t('price_per_unit'); ?>: <?php echo formatPriceWithCountry($item['price'] ?? 0, $_SESSION['country'] ?? null); ?></p>
                                </div>
                                <div class="order-item-price">
                                    <?php echo formatPriceWithCountry((($item['price'] ?? 0) * ($item['quantity'] ?? 0)), $_SESSION['country'] ?? null); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p><?php echo t('no_items_in_order'); ?></p>
                    <?php endif; ?>
                    
                    <div style="margin-top: 1.5rem;">
                        <form method="POST" class="status-form">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id" value="<?php echo $viewOrder['id']; ?>">
                            <label><?php echo t('update_status'); ?>:</label>
                            <select name="status">
                                <option value="pending" <?php echo $viewOrder['status'] === 'pending' ? 'selected' : ''; ?>><?php echo t('pending'); ?></option>
                                <option value="confirmed" <?php echo $viewOrder['status'] === 'confirmed' ? 'selected' : ''; ?>><?php echo t('confirmed'); ?></option>
                                <option value="completed" <?php echo $viewOrder['status'] === 'completed' ? 'selected' : ''; ?>><?php echo t('completed'); ?></option>
                                <option value="cancelled" <?php echo $viewOrder['status'] === 'cancelled' ? 'selected' : ''; ?>><?php echo t('cancelled'); ?></option>
                            </select>
                            <button type="submit"><?php echo t('update'); ?></button>
                        </form>
                        <a href="orders.php" class="btn btn-secondary"><?php echo t('back_to_list'); ?></a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Orders List -->
            <div class="list-section">
                <h2><?php echo t('orders_list'); ?> (<?php echo count($orders); ?>)</h2>
                <table>
                    <thead>
                        <tr>
                            <th><?php echo t('order_number'); ?></th>
                            <th><?php echo t('user'); ?></th>
                            <th><?php echo t('email'); ?></th>
                            <th><?php echo t('total_amount'); ?></th>
                            <th><?php echo t('address'); ?></th>
                            <th><?php echo t('status'); ?></th>
                            <th><?php echo t('created_at'); ?></th>
                            <th><?php echo t('actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center;"><?php echo t('no_orders'); ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['username']); ?></td>
                                    <td><?php echo htmlspecialchars($order['email']); ?></td>
                                    <td><?php echo formatPriceWithCountry($order['total_amount'], $_SESSION['country'] ?? null); ?></td>
                                    <td>
                                        <?php if (!empty($order['city']) || !empty($order['address_line1'])): ?>
                                            <?php echo htmlspecialchars($order['city'] ?? ''); ?>
                                            <?php if (!empty($order['address_line1'])): ?>
                                                <br><small style="color: #666;"><?php echo htmlspecialchars(mb_substr($order['address_line1'], 0, 30)) . (mb_strlen($order['address_line1']) > 30 ? '...' : ''); ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: #999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php 
                                            $statusLabels = [
                                                'pending' => t('pending'),
                                                'confirmed' => t('confirmed'),
                                                'completed' => t('completed'),
                                                'cancelled' => t('cancelled')
                                            ];
                                            echo $statusLabels[$order['status']] ?? $order['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?action=view&id=<?php echo $order['id']; ?>" class="btn btn-primary"><?php echo t('view'); ?></a>
                                            <form method="POST" class="status-form" onsubmit="return confirm('<?php echo t('confirm_update_status'); ?>');">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="id" value="<?php echo $order['id']; ?>">
                                                <select name="status" onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>><?php echo t('pending'); ?></option>
                                                    <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>><?php echo t('confirmed'); ?></option>
                                                    <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>><?php echo t('completed'); ?></option>
                                                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>><?php echo t('cancelled'); ?></option>
                                                </select>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <script src="../js/script.js"></script>
</body>
</html>

