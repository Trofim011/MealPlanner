<?php
require_once 'config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();

// Статистика
$stats = [
    'recipes' => 0,
    'meal_plans' => 0,
    'shopping_lists' => 0
];

$result = $conn->query("SELECT COUNT(*) as count FROM recipes WHERE user_id = $user_id");
$stats['recipes'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM meal_plans WHERE user_id = $user_id");
$stats['meal_plans'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM shopping_lists WHERE user_id = $user_id");
$stats['shopping_lists'] = $result->fetch_assoc()['count'];

// Ближайшие планы питания
$upcoming_meals = [];
$stmt = $conn->prepare("SELECT mp.*, r.title as recipe_title, r.image_url, r.servings as recipe_servings
                        FROM meal_plans mp 
                        JOIN recipes r ON mp.recipe_id = r.id 
                        WHERE mp.user_id = ? AND mp.date >= CURDATE() 
                        ORDER BY mp.date ASC, 
                        FIELD(mp.meal_type, 'breakfast', 'lunch', 'dinner', 'snack') 
                        LIMIT 6");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $upcoming_meals[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Главная - Планировщик питания</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="container">
        <div class="welcome-section">
            <h1>Добро пожаловать, <?php echo htmlspecialchars(getCurrentUsername()); ?>!</h1>
            <p>Управляйте своими рецептами, планируйте питание и создавайте списки покупок</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-info">
                    <h3><?php echo $stats['recipes']; ?></h3>
                    <p>Рецептов</p>
                </div>
                <a href="recipes/index.php" class="stat-link">Управление рецептами →</a>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['meal_plans']; ?></h3>
                    <p>Планов питания</p>
                </div>
                <a href="meal-plans/index.php" class="stat-link">Планирование питания →</a>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🛒</div>
                <div class="stat-info">
                    <h3><?php echo $stats['shopping_lists']; ?></h3>
                    <p>Списков покупок</p>
                </div>
                <a href="shopping-lists/index.php" class="stat-link">Списки покупок →</a>
            </div>
        </div>

        <?php if (!empty($upcoming_meals)): ?>
        <section class="upcoming-meals">
            <div class="card" style="padding: 0; overflow: hidden;">
                <div style="background: linear-gradient(135deg, var(--primary) 0%, var(--success) 100%); padding: 24px; color: white;">
                    <h2 style="color: white; margin: 0; font-size: 24px; font-weight: 700;">📅 Ближайшие планы питания</h2>
                    <p style="margin: 8px 0 0 0; opacity: 0.9; font-size: 14px;">Ваши запланированные блюда на ближайшие дни</p>
                </div>
                <div style="padding: 24px;">
                    <div class="meals-grid">
                        <?php foreach ($upcoming_meals as $meal): ?>
                        <div class="meal-card">
                            <?php if ($meal['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($meal['image_url']); ?>" alt="<?php echo htmlspecialchars($meal['recipe_title']); ?>">
                            <?php endif; ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                    <div>
                                        <div class="meal-date">
                                            <?php 
                                            $date = strtotime($meal['date']);
                                            $dayName = ['Воскресенье', 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'][date('w', $date)];
                                            echo $dayName . ', ' . date('d.m.Y', $date);
                                            ?>
                                        </div>
                                        <div class="meal-type">
                                            <?php 
                                            $types = [
                                                'breakfast' => 'Завтрак',
                                                'lunch' => 'Обед',
                                                'dinner' => 'Ужин',
                                                'snack' => 'Перекус'
                                            ];
                                            echo $types[$meal['meal_type']];
                                            ?>
                                        </div>
                                    </div>
                                </div>
                                <h3><?php echo htmlspecialchars($meal['recipe_title']); ?></h3>
                                <?php if (isset($meal['servings']) && $meal['servings'] > 0): ?>
                                    <p style="color: var(--text-secondary); font-size: 14px; margin-top: 8px;">
                                        <strong>Порций:</strong> <?php echo $meal['servings']; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="margin-top: 20px; text-align: center;">
                        <a href="meal-plans/index.php" class="btn btn-primary">Посмотреть все планы питания →</a>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <div class="quick-actions">
            <h2>Быстрые действия</h2>
            <div class="actions-grid">
                <a href="recipes/create.php" class="action-btn">
                    <span class="action-icon">➕</span>
                    <span>Добавить рецепт</span>
                </a>
                <a href="meal-plans/create.php" class="action-btn">
                    <span class="action-icon">📅</span>
                    <span>Запланировать питание</span>
                </a>
                <a href="shopping-lists/create.php" class="action-btn">
                    <span class="action-icon">🛒</span>
                    <span>Создать список покупок</span>
                </a>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>


