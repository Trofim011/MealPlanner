<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();
$message = '';
$message_type = '';

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = sanitizeInput($_POST['name'] ?? '');
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO categories (name, user_id) VALUES (?, NULL)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                logAdminAction('create_category', "Создана категория: $name", 'category', $conn->insert_id);
                $message = 'Категория создана';
                $message_type = 'success';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $category_id = intval($_POST['category_id']);
        $recipes_count = $conn->query("SELECT COUNT(*) as count FROM recipes WHERE category_id = $category_id")->fetch_assoc()['count'];
        
        if ($recipes_count > 0) {
            $message = "Нельзя удалить категорию: в ней $recipes_count рецептов";
            $message_type = 'error';
        } else {
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->bind_param("i", $category_id);
            if ($stmt->execute()) {
                logAdminAction('delete_category', "Удалена категория ID: $category_id", 'category', $category_id);
                $message = 'Категория удалена';
                $message_type = 'success';
            }
            $stmt->close();
        }
    } elseif ($action === 'update') {
        $category_id = intval($_POST['category_id']);
        $name = sanitizeInput($_POST['name'] ?? '');
        if (!empty($name)) {
            $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $name, $category_id);
            if ($stmt->execute()) {
                logAdminAction('update_category', "Обновлена категория ID: $category_id", 'category', $category_id);
                $message = 'Категория обновлена';
                $message_type = 'success';
            }
            $stmt->close();
        }
    }
}

// Получение всех категорий
$categories = [];
$result = $conn->query("SELECT c.*, 
                        COUNT(r.id) as recipes_count,
                        COUNT(DISTINCT r.user_id) as users_count
                        FROM categories c
                        LEFT JOIN recipes r ON c.id = r.category_id
                        GROUP BY c.id
                        ORDER BY c.name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление категориями - Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>🏷️ Управление категориями</h1>
            <a href="index.php" class="btn btn-secondary">← Назад к дашборду</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Создание новой категории -->
        <div class="card">
            <h2>➕ Создать новую категорию</h2>
            <form method="POST" action="" style="display: flex; gap: 10px; align-items: end;">
                <input type="hidden" name="action" value="create">
                <div class="form-group" style="flex: 1;">
                    <label for="new_category_name">Название категории</label>
                    <input type="text" id="new_category_name" name="name" required placeholder="Например: Супы">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Создать</button>
                </div>
            </form>
        </div>

        <!-- Список категорий -->
        <div class="card">
            <h2>Всего категорий: <?php echo count($categories); ?></h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Название</th>
                            <th>Рецептов</th>
                            <th>Пользователей</th>
                            <th>Создана</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?php echo $cat['id']; ?></td>
                            <td>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($cat['name']); ?>" 
                                           style="border: 1px solid var(--border-color); padding: 5px; border-radius: 4px; width: 200px;">
                                    <button type="submit" class="btn btn-small btn-secondary" style="margin-left: 5px;">Сохранить</button>
                                </form>
                            </td>
                            <td><strong><?php echo $cat['recipes_count']; ?></strong></td>
                            <td><?php echo $cat['users_count']; ?></td>
                            <td><?php echo date('d.m.Y', strtotime($cat['created_at'])); ?></td>
                            <td>
                                <?php if ($cat['recipes_count'] == 0): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" class="btn btn-small btn-danger" onclick="return confirm('Удалить категорию?')">
                                            Удалить
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: var(--text-light); font-size: 12px;">Есть рецепты</span>
                                <?php endif; ?>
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


