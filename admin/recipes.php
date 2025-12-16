<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();
$message = '';
$message_type = '';

// Обработка удаления рецепта
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_recipe'])) {
    $recipe_id = intval($_POST['recipe_id']);
    $stmt = $conn->prepare("DELETE FROM recipes WHERE id = ?");
    $stmt->bind_param("i", $recipe_id);
    if ($stmt->execute()) {
        logAdminAction('delete_recipe', "Удален рецепт ID: $recipe_id", 'recipe', $recipe_id);
        $message = 'Рецепт удален';
        $message_type = 'success';
    }
    $stmt->close();
}

// Поиск
$search = $_GET['search'] ?? '';
$user_filter = $_GET['user_id'] ?? '';

$query = "SELECT r.*, u.username, c.name as category_name,
          COUNT(mp.id) as usage_count
          FROM recipes r
          LEFT JOIN users u ON r.user_id = u.id
          LEFT JOIN categories c ON r.category_id = c.id
          LEFT JOIN meal_plans mp ON r.id = mp.recipe_id
          WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (r.title LIKE ? OR r.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if (!empty($user_filter)) {
    $query .= " AND r.user_id = ?";
    $params[] = $user_filter;
    $types .= "i";
}

$query .= " GROUP BY r.id ORDER BY r.created_at DESC";

$recipes = [];
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}

while ($row = $result->fetch_assoc()) {
    $recipes[] = $row;
}
if (isset($stmt)) $stmt->close();

// Получение списка пользователей для фильтра
$users_list = [];
$result = $conn->query("SELECT id, username FROM users ORDER BY username");
while ($row = $result->fetch_assoc()) {
    $users_list[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление рецептами - Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>📝 Управление рецептами</h1>
            <a href="index.php" class="btn btn-secondary">← Назад к дашборду</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Фильтры -->
        <div class="card">
            <form method="GET" action="" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 15px; align-items: end;">
                <div class="form-group">
                    <label>Поиск</label>
                    <input type="text" name="search" placeholder="Название или описание..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group">
                    <label>Автор</label>
                    <select name="user_id">
                        <option value="">Все авторы</option>
                        <?php foreach ($users_list as $u): ?>
                            <option value="<?php echo $u['id']; ?>" <?php echo $user_filter == $u['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($u['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Поиск</button>
                    <a href="recipes.php" class="btn btn-secondary">Сбросить</a>
                </div>
            </form>
        </div>

        <!-- Таблица рецептов -->
        <div class="card">
            <h2>Всего рецептов: <?php echo count($recipes); ?></h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Название</th>
                            <th>Автор</th>
                            <th>Категория</th>
                            <th>Время</th>
                            <th>Порций</th>
                            <th>Использований</th>
                            <th>Создан</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recipes as $recipe): ?>
                        <tr>
                            <td><?php echo $recipe['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($recipe['title']); ?></strong>
                                <?php if ($recipe['image_url']): ?>
                                    <br><small style="color: var(--text-light);">📷 Есть фото</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="users.php?search=<?php echo urlencode($recipe['username']); ?>" style="color: var(--primary-color);">
                                    <?php echo htmlspecialchars($recipe['username']); ?>
                                </a>
                            </td>
                            <td><?php echo $recipe['category_name'] ?: 'Без категории'; ?></td>
                            <td><?php echo $recipe['cooking_time']; ?> мин</td>
                            <td><?php echo $recipe['servings']; ?></td>
                            <td><strong><?php echo $recipe['usage_count']; ?></strong></td>
                            <td><?php echo date('d.m.Y', strtotime($recipe['created_at'])); ?></td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <a href="../recipes/view.php?id=<?php echo $recipe['id']; ?>" class="btn btn-small btn-primary" target="_blank">
                                        Просмотр
                                    </a>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                                        <input type="hidden" name="delete_recipe" value="1">
                                        <button type="submit" class="btn btn-small btn-danger" onclick="return confirm('Удалить рецепт?')">
                                            Удалить
                                        </button>
                                    </form>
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


