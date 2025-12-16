<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();

// Статистика по категориям
$category_stats = [];
$result = $conn->query("SELECT c.name, COUNT(r.id) as recipe_count
                        FROM categories c
                        LEFT JOIN recipes r ON c.id = r.category_id
                        GROUP BY c.id
                        ORDER BY recipe_count DESC");
while ($row = $result->fetch_assoc()) {
    $category_stats[] = $row;
}

// Статистика по типам приёмов пищи
$meal_type_stats = [];
$result = $conn->query("SELECT meal_type, COUNT(*) as count
                        FROM meal_plans
                        GROUP BY meal_type
                        ORDER BY count DESC");
$meal_types_ru = [
    'breakfast' => 'Завтрак',
    'lunch' => 'Обед',
    'dinner' => 'Ужин',
    'snack' => 'Перекус'
];
while ($row = $result->fetch_assoc()) {
    $meal_type_stats[] = [
        'type' => $meal_types_ru[$row['meal_type']] ?? $row['meal_type'],
        'count' => $row['count']
    ];
}

// Топ ингредиентов
$top_ingredients = [];
$result = $conn->query("SELECT i.name, COUNT(ri.recipe_id) as usage_count
                        FROM ingredients i
                        JOIN recipe_ingredients ri ON i.id = ri.ingredient_id
                        GROUP BY i.id
                        ORDER BY COUNT(ri.recipe_id) DESC
                        LIMIT 20");
while ($row = $result->fetch_assoc()) {
    $top_ingredients[] = $row;
}

// Статистика активности по часам
$hourly_stats = [];
for ($h = 0; $h < 24; $h++) {
    $hour_start = sprintf('%02d:00', $h);
    $hour_end = sprintf('%02d:59', $h);
    $count = $conn->query("SELECT COUNT(*) as count FROM meal_plans WHERE HOUR(created_at) = $h")->fetch_assoc()['count'];
    $hourly_stats[] = [
        'hour' => $hour_start,
        'count' => $count
    ];
}

// Средние значения
$avg_cooking_time = $conn->query("SELECT AVG(cooking_time) as avg FROM recipes")->fetch_assoc()['avg'];
$avg_servings = $conn->query("SELECT AVG(servings) as avg FROM recipes")->fetch_assoc()['avg'];
$avg_ingredients_per_recipe = $conn->query("SELECT AVG(cnt) as avg FROM (SELECT COUNT(*) as cnt FROM recipe_ingredients GROUP BY recipe_id) as t")->fetch_assoc()['avg'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Аналитика - Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .analytics-card {
            background: var(--bg-surface);
            padding: 20px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
        }
        .analytics-card h3 {
            margin-bottom: 15px;
            color: var(--text-primary);
        }
        .bar-chart {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .bar-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .bar-label {
            min-width: 100px;
            font-size: 14px;
        }
        .bar {
            flex: 1;
            height: 32px;
            background: var(--primary);
            border-radius: var(--radius-sm);
            color: white;
            font-weight: 600;
            display: flex;
            align-items: center;
            padding: 0 12px;
            font-size: 13px;
            display: flex;
            align-items: center;
            padding: 0 10px;
            color: white;
            font-weight: 600;
            font-size: 12px;
        }
        .stat-value {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 800;
            color: var(--primary);
            margin: 12px 0;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>📈 Аналитика</h1>
            <a href="index.php" class="btn btn-secondary">← Назад к дашборду</a>
        </div>

        <!-- Средние значения -->
        <div class="analytics-grid">
            <div class="analytics-card">
                <h3>⏱️ Среднее время приготовления</h3>
                <div class="stat-value"><?php echo round($avg_cooking_time, 1); ?> мин</div>
            </div>
            <div class="analytics-card">
                <h3>👥 Среднее количество порций</h3>
                <div class="stat-value"><?php echo round($avg_servings, 1); ?></div>
            </div>
            <div class="analytics-card">
                <h3>🥘 Среднее ингредиентов в рецепте</h3>
                <div class="stat-value"><?php echo round($avg_ingredients_per_recipe, 1); ?></div>
            </div>
        </div>

        <!-- Статистика по категориям -->
        <div class="card">
            <h2>📊 Рецепты по категориям</h2>
            <div class="bar-chart">
                <?php 
                $max_cat = max(array_column($category_stats, 'recipe_count'));
                foreach ($category_stats as $cat): 
                    $width = $max_cat > 0 ? ($cat['recipe_count'] / $max_cat * 100) : 0;
                ?>
                <div class="bar-item">
                    <div class="bar-label"><?php echo htmlspecialchars($cat['name']); ?></div>
                    <div class="bar" style="width: <?php echo $width; ?>%;">
                        <?php echo $cat['recipe_count']; ?> рецептов
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Статистика по типам приёмов пищи -->
        <div class="card">
            <h2>🍽️ Планы питания по типам</h2>
            <div class="bar-chart">
                <?php 
                $max_meal = max(array_column($meal_type_stats, 'count'));
                foreach ($meal_type_stats as $meal): 
                    $width = $max_meal > 0 ? ($meal['count'] / $max_meal * 100) : 0;
                ?>
                <div class="bar-item">
                    <div class="bar-label"><?php echo htmlspecialchars($meal['type']); ?></div>
                    <div class="bar" style="width: <?php echo $width; ?>%; background: var(--success);">
                        <?php echo $meal['count']; ?> планов
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Топ ингредиентов -->
        <div class="card">
            <h2>🥕 Топ-20 самых популярных ингредиентов</h2>
            <div class="bar-chart">
                <?php 
                $max_ing = max(array_column($top_ingredients, 'usage_count'));
                foreach ($top_ingredients as $ing): 
                    $width = $max_ing > 0 ? ($ing['usage_count'] / $max_ing * 100) : 0;
                ?>
                <div class="bar-item">
                    <div class="bar-label"><?php echo htmlspecialchars($ing['name']); ?></div>
                    <div class="bar" style="width: <?php echo $width; ?>%; background: var(--secondary);">
                        <?php echo $ing['usage_count']; ?> использований
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Активность по часам -->
        <div class="card">
            <h2>🕐 Активность создания планов питания по часам</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(80px, 1fr)); gap: 10px; margin-top: 20px;">
                <?php 
                $max_hour = max(array_column($hourly_stats, 'count'));
                foreach ($hourly_stats as $stat): 
                    $height = $max_hour > 0 ? ($stat['count'] / $max_hour * 150) : 0;
                ?>
                <div style="display: flex; flex-direction: column; align-items: center;">
                    <div style="width: 100%; height: 150px; display: flex; align-items: flex-end;">
                        <div style="width: 100%; height: <?php echo $height; ?>px; background: var(--primary); border-radius: 4px 4px 0 0; position: relative;">
                            <?php if ($stat['count'] > 0): ?>
                                <div style="position: absolute; top: -20px; left: 50%; transform: translateX(-50%); font-size: 11px; font-weight: bold; color: var(--text-color);">
                                    <?php echo $stat['count']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="margin-top: 5px; font-size: 11px; color: var(--text-light);"><?php echo $stat['hour']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

