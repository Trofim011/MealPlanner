<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();
$message = '';
$message_type = '';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = intval($_POST['user_id'] ?? 0);
    
    if ($user_id > 0 && $user_id != getCurrentUserId()) {
        switch ($action) {
            case 'toggle_active':
                $stmt = $conn->prepare("SELECT is_active FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();
                
                $new_status = $user['is_active'] ? 0 : 1;
                $stmt2 = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                $stmt2->bind_param("ii", $new_status, $user_id);
                $stmt2->execute();
                $stmt2->close();
                
                logAdminAction('toggle_user_active', "Изменен статус пользователя ID: $user_id", 'user', $user_id);
                $message = 'Статус пользователя изменен';
                $message_type = 'success';
                break;
                
            case 'make_admin':
                $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->close();
                
                logAdminAction('make_admin', "Пользователь ID: $user_id назначен администратором", 'user', $user_id);
                $message = 'Пользователь назначен администратором';
                $message_type = 'success';
                break;
                
            case 'remove_admin':
                $stmt = $conn->prepare("UPDATE users SET role = 'user' WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->close();
                
                logAdminAction('remove_admin', "Пользователь ID: $user_id лишен прав администратора", 'user', $user_id);
                $message = 'Права администратора отозваны';
                $message_type = 'success';
                break;
                
            case 'delete':
                // Подсчет связанных данных
                $recipes_count = $conn->query("SELECT COUNT(*) as count FROM recipes WHERE user_id = $user_id")->fetch_assoc()['count'];
                $plans_count = $conn->query("SELECT COUNT(*) as count FROM meal_plans WHERE user_id = $user_id")->fetch_assoc()['count'];
                
                if ($recipes_count > 0 || $plans_count > 0) {
                    $message = "Нельзя удалить пользователя: у него есть $recipes_count рецептов и $plans_count планов питания";
                    $message_type = 'error';
                } else {
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $stmt->close();
                    
                    logAdminAction('delete_user', "Удален пользователь ID: $user_id", 'user', $user_id);
                    $message = 'Пользователь удален';
                    $message_type = 'success';
                }
                break;
        }
    }
}

// Поиск и фильтрация
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT u.*, 
          COUNT(DISTINCT r.id) as recipes_count,
          COUNT(DISTINCT mp.id) as plans_count,
          COUNT(DISTINCT sl.id) as lists_count
          FROM users u
          LEFT JOIN recipes r ON u.id = r.user_id
          LEFT JOIN meal_plans mp ON u.id = mp.user_id
          LEFT JOIN shopping_lists sl ON u.id = sl.user_id
          WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($role_filter === 'admin') {
    $query .= " AND u.role = 'admin'";
} elseif ($role_filter === 'user') {
    $query .= " AND u.role = 'user'";
}

if ($status_filter === 'active') {
    $query .= " AND u.is_active = 1";
} elseif ($status_filter === 'inactive') {
    $query .= " AND u.is_active = 0";
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC";

$users = [];
$stmt_query = null;
if (!empty($params)) {
    $stmt_query = $conn->prepare($query);
    $stmt_query->bind_param($types, ...$params);
    $stmt_query->execute();
    $result = $stmt_query->get_result();
} else {
    $result = $conn->query($query);
}

while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
if ($stmt_query !== null) {
    $stmt_query->close();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление пользователями - Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>👥 Управление пользователями</h1>
            <a href="index.php" class="btn btn-secondary">← Назад к дашборду</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Фильтры -->
        <div class="card">
            <form method="GET" action="" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 15px; align-items: end;">
                <div class="form-group">
                    <label>Поиск</label>
                    <input type="text" name="search" placeholder="Имя или email..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group">
                    <label>Роль</label>
                    <select name="role">
                        <option value="">Все</option>
                        <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Админы</option>
                        <option value="user" <?php echo $role_filter === 'user' ? 'selected' : ''; ?>>Пользователи</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Статус</label>
                    <select name="status">
                        <option value="">Все</option>
                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Активные</option>
                        <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Неактивные</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Поиск</button>
                    <a href="users.php" class="btn btn-secondary">Сбросить</a>
                </div>
            </form>
        </div>

        <!-- Таблица пользователей -->
        <div class="card">
            <h2>Всего пользователей: <?php echo count($users); ?></h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Имя пользователя</th>
                            <th>Email</th>
                            <th>Роль</th>
                            <th>Статус</th>
                            <th>Рецепты</th>
                            <th>Планы</th>
                            <th>Списки</th>
                            <th>Регистрация</th>
                            <th>Последний вход</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span style="color: var(--primary-color); font-weight: bold;">👑 Админ</span>
                                <?php else: ?>
                                    <span style="color: var(--text-light);">👤 Пользователь</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span style="color: var(--success-color);">✓ Активен</span>
                                <?php else: ?>
                                    <span style="color: var(--danger-color);">✗ Заблокирован</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $user['recipes_count']; ?></td>
                            <td><?php echo $user['plans_count']; ?></td>
                            <td><?php echo $user['lists_count']; ?></td>
                            <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                            <td><?php echo $user['last_login'] ? date('d.m.Y H:i', strtotime($user['last_login'])) : 'Никогда'; ?></td>
                            <td>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <?php if ($user['id'] != getCurrentUserId()): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="toggle_active">
                                            <button type="submit" class="btn btn-small <?php echo $user['is_active'] ? 'btn-danger' : 'btn-primary'; ?>">
                                                <?php echo $user['is_active'] ? 'Заблокировать' : 'Активировать'; ?>
                                            </button>
                                        </form>
                                        
                                        <?php if ($user['role'] !== 'admin'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="make_admin">
                                                <button type="submit" class="btn btn-small btn-primary" onclick="return confirm('Назначить администратором?')">
                                                    Сделать админом
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="remove_admin">
                                                <button type="submit" class="btn btn-small btn-secondary" onclick="return confirm('Отозвать права администратора?')">
                                                    Убрать админа
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-small btn-danger" onclick="return confirm('Удалить пользователя? Это действие нельзя отменить!')">
                                                Удалить
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: var(--text-light); font-size: 12px;">Вы</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

