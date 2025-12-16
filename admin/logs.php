<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();

// Фильтры
$action_filter = $_GET['action'] ?? '';
$admin_filter = $_GET['admin_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$query = "SELECT al.*, u.username as admin_username
          FROM admin_logs al
          JOIN users u ON al.admin_id = u.id
          WHERE 1=1";

$params = [];
$types = "";

if (!empty($action_filter)) {
    $query .= " AND al.action = ?";
    $params[] = $action_filter;
    $types .= "s";
}

if (!empty($admin_filter)) {
    $query .= " AND al.admin_id = ?";
    $params[] = $admin_filter;
    $types .= "i";
}

if (!empty($date_from)) {
    $query .= " AND DATE(al.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $query .= " AND DATE(al.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$query .= " ORDER BY al.created_at DESC LIMIT 500";

$logs = [];
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}

while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}
if (isset($stmt)) $stmt->close();

// Получение списка админов
$admins = [];
$result = $conn->query("SELECT id, username FROM users WHERE role = 'admin' ORDER BY username");
while ($row = $result->fetch_assoc()) {
    $admins[] = $row;
}

// Уникальные действия
$actions = [];
$result = $conn->query("SELECT DISTINCT action FROM admin_logs ORDER BY action");
while ($row = $result->fetch_assoc()) {
    $actions[] = $row['action'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Логи действий - Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>📋 Логи действий администраторов</h1>
            <a href="index.php" class="btn btn-secondary">← Назад к дашборду</a>
        </div>

        <!-- Фильтры -->
        <div class="card">
            <form method="GET" action="" style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
                <div class="form-group">
                    <label>Действие</label>
                    <select name="action">
                        <option value="">Все</option>
                        <?php foreach ($actions as $action): ?>
                            <option value="<?php echo htmlspecialchars($action); ?>" <?php echo $action_filter === $action ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($action); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Администратор</label>
                    <select name="admin_id">
                        <option value="">Все</option>
                        <?php foreach ($admins as $admin): ?>
                            <option value="<?php echo $admin['id']; ?>" <?php echo $admin_filter == $admin['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($admin['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>С даты</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                <div class="form-group">
                    <label>По дату</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Фильтр</button>
                    <a href="logs.php" class="btn btn-secondary">Сбросить</a>
                </div>
            </form>
        </div>

        <!-- Таблица логов -->
        <div class="card">
            <h2>Всего записей: <?php echo count($logs); ?></h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Дата и время</th>
                            <th>Администратор</th>
                            <th>Действие</th>
                            <th>Описание</th>
                            <th>Тип объекта</th>
                            <th>ID объекта</th>
                            <th>IP адрес</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo date('d.m.Y H:i:s', strtotime($log['created_at'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($log['admin_username']); ?></strong></td>
                            <td>
                                <span style="padding: 4px 8px; background: var(--bg-secondary); border-radius: 4px; font-size: 12px;">
                                    <?php echo htmlspecialchars($log['action']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($log['description']); ?></td>
                            <td><?php echo htmlspecialchars($log['target_type'] ?: '-'); ?></td>
                            <td><?php echo $log['target_id'] ?: '-'; ?></td>
                            <td><small style="color: var(--text-light);"><?php echo htmlspecialchars($log['ip_address']); ?></small></td>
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


