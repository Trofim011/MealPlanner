<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$recipe_id = intval($_GET['id'] ?? 0);

if ($recipe_id === 0) {
    header('Location: index.php');
    exit();
}

// Получение рецепта
$stmt = $conn->prepare("SELECT r.*, c.name as category_name 
                        FROM recipes r 
                        LEFT JOIN categories c ON r.category_id = c.id 
                        WHERE r.id = ? AND r.user_id = ?");
$stmt->bind_param("ii", $recipe_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$recipe = $result->fetch_assoc();
$stmt->close();

if (!$recipe) {
    header('Location: index.php');
    exit();
}

// Получение ингредиентов рецепта
$ingredients = [];
$stmt = $conn->prepare("SELECT ri.*, i.name, i.unit 
                        FROM recipe_ingredients ri 
                        JOIN ingredients i ON ri.ingredient_id = i.id 
                        WHERE ri.recipe_id = ?");
$stmt->bind_param("i", $recipe_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $ingredients[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($recipe['title']); ?> - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <a href="index.php" class="btn btn-secondary">← Назад к рецептам</a>
            <div>
                <a href="edit.php?id=<?php echo $recipe_id; ?>" class="btn btn-secondary">Редактировать</a>
            </div>
        </div>

        <div class="card">
            <?php if ($recipe['image_url']): ?>
                <img src="<?php echo htmlspecialchars($recipe['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($recipe['title']); ?>"
                     style="width: 100%; max-height: 400px; object-fit: cover; border-radius: 8px; margin-bottom: 20px;">
            <?php endif; ?>
            
            <h1><?php echo htmlspecialchars($recipe['title']); ?></h1>
            
            <?php if ($recipe['category_name']): ?>
                <p style="color: var(--text-light); margin-bottom: 15px;">
                    Категория: <strong><?php echo htmlspecialchars($recipe['category_name']); ?></strong>
                </p>
            <?php endif; ?>
            
            <div style="display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap;">
                <span>⏱️ <?php echo $recipe['cooking_time']; ?> минут</span>
                <span>👥 <?php echo $recipe['servings']; ?> порций</span>
            </div>
            
            <?php if ($recipe['description']): ?>
                <p style="font-size: 18px; margin-bottom: 30px; color: var(--text-light);">
                    <?php echo nl2br(htmlspecialchars($recipe['description'])); ?>
                </p>
            <?php endif; ?>
            
            <h2>Ингредиенты</h2>
            <ul style="list-style: none; padding: 0; margin-bottom: 30px;">
                <?php foreach ($ingredients as $ing): ?>
                    <li style="padding: 10px; background: var(--bg-color); margin-bottom: 5px; border-radius: 5px;">
                        <strong><?php echo htmlspecialchars($ing['name']); ?></strong> - 
                        <?php echo $ing['quantity']; ?> <?php echo htmlspecialchars($ing['unit']); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            
            <h2>Инструкции</h2>
            <div style="white-space: pre-wrap; line-height: 1.8;">
                <?php echo nl2br(htmlspecialchars($recipe['instructions'])); ?>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


