<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();

// Получение рецептов пользователя
$recipes = [];
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';

$query = "SELECT r.*, c.name as category_name 
          FROM recipes r 
          LEFT JOIN categories c ON r.category_id = c.id 
          WHERE r.user_id = ?";

$params = [$user_id];
$types = "i";

if (!empty($search)) {
    $query .= " AND (r.title LIKE ? OR r.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if (!empty($category_id)) {
    $query .= " AND r.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

$query .= " ORDER BY r.created_at DESC";

$stmt = $conn->prepare($query);
if (count($params) > 1) {
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param($types, $user_id);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recipes[] = $row;
}
$stmt->close();

// Получение категорий для фильтра
$categories = [];
$result = $conn->query("SELECT * FROM categories WHERE user_id IS NULL OR user_id = $user_id ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Рецепты - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>Мои рецепты</h1>
            <a href="create.php" class="btn btn-primary">➕ Добавить рецепт</a>
        </div>

        <div class="card">
            <form method="GET" action="" class="flex gap-10" style="flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <input type="text" name="search" placeholder="Поиск рецептов..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group" style="flex: 0 0 200px;">
                    <select name="category_id">
                        <option value="">Все категории</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Поиск</button>
                    <a href="index.php" class="btn btn-secondary">Сбросить</a>
                </div>
            </form>
        </div>

        <?php if (empty($recipes)): ?>
            <div class="card text-center">
                <p>Рецепты не найдены. <a href="create.php">Создайте первый рецепт</a></p>
            </div>
        <?php else: ?>
            <div class="recipes-grid">
                <?php foreach ($recipes as $recipe): ?>
                    <div class="recipe-card">
                        <?php if ($recipe['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($recipe['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($recipe['title']); ?>">
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($recipe['title']); ?></h3>
                        <?php if ($recipe['category_name']): ?>
                            <span style="color: var(--text-light); font-size: 14px;">
                                <?php echo htmlspecialchars($recipe['category_name']); ?>
                            </span>
                        <?php endif; ?>
                        <p style="color: var(--text-light); font-size: 14px; margin-top: 10px;">
                            ⏱️ <?php echo $recipe['cooking_time']; ?> мин | 
                            👥 <?php echo $recipe['servings']; ?> порций
                        </p>
                        <?php if ($recipe['description']): ?>
                            <p style="margin-top: 10px; font-size: 14px;">
                                <?php echo htmlspecialchars(substr($recipe['description'], 0, 100)); ?>
                                <?php echo strlen($recipe['description']) > 100 ? '...' : ''; ?>
                            </p>
                        <?php endif; ?>
                        <div style="margin-top: 15px; display: flex; gap: 10px;">
                            <a href="view.php?id=<?php echo $recipe['id']; ?>" class="btn btn-primary btn-small">
                                Просмотр
                            </a>
                            <a href="edit.php?id=<?php echo $recipe['id']; ?>" class="btn btn-secondary btn-small">
                                Редактировать
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


