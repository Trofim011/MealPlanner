<?php
require_once '../config/config.php';
requireAdmin();

$conn = getDBConnection();

// Статистика пользователей
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$active_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")->fetch_assoc()['count'];
$new_users_today = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];
$new_users_week = $conn->query("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['count'];

// Статистика рецептов
$total_recipes = $conn->query("SELECT COUNT(*) as count FROM recipes")->fetch_assoc()['count'];
$recipes_today = $conn->query("SELECT COUNT(*) as count FROM recipes WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];
$avg_recipes_per_user = $total_users > 0 ? round($total_recipes / $total_users, 1) : 0;

// Статистика планов питания
$total_meal_plans = $conn->query("SELECT COUNT(*) as count FROM meal_plans")->fetch_assoc()['count'];
$plans_today = $conn->query("SELECT COUNT(*) as count FROM meal_plans WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];
$plans_this_week = $conn->query("SELECT COUNT(*) as count FROM meal_plans WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['count'];

// Статистика списков покупок
$total_shopping_lists = $conn->query("SELECT COUNT(*) as count FROM shopping_lists")->fetch_assoc()['count'];
$lists_today = $conn->query("SELECT COUNT(*) as count FROM shopping_lists WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

// Топ рецептов по популярности
$top_recipes = [];
$result = $conn->query("SELECT r.id, r.title, r.user_id, u.username, 
                        COUNT(mp.id) as usage_count,
                        r.created_at
                        FROM recipes r
                        LEFT JOIN meal_plans mp ON r.id = mp.recipe_id
                        LEFT JOIN users u ON r.user_id = u.id
                        GROUP BY r.id
                        ORDER BY COUNT(mp.id) DESC, r.created_at DESC
                        LIMIT 10");
while ($row = $result->fetch_assoc()) {
    $top_recipes[] = $row;
}

// Топ пользователей по активности
$top_users = [];
$result = $conn->query("SELECT u.id, u.username, u.email, u.created_at,
                        COUNT(DISTINCT r.id) as recipes_count,
                        COUNT(DISTINCT mp.id) as plans_count,
                        COUNT(DISTINCT sl.id) as lists_count
                        FROM users u
                        LEFT JOIN recipes r ON u.id = r.user_id
                        LEFT JOIN meal_plans mp ON u.id = mp.user_id
                        LEFT JOIN shopping_lists sl ON u.id = sl.user_id
                        GROUP BY u.id
                        ORDER BY (COUNT(DISTINCT r.id) + COUNT(DISTINCT mp.id) + COUNT(DISTINCT sl.id)) DESC
                        LIMIT 10");
while ($row = $result->fetch_assoc()) {
    $top_users[] = $row;
}

// Статистика по дням (последние 7 дней)
$daily_stats = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $users_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = '$date'")->fetch_assoc()['count'];
    $recipes_count = $conn->query("SELECT COUNT(*) as count FROM recipes WHERE DATE(created_at) = '$date'")->fetch_assoc()['count'];
    $plans_count = $conn->query("SELECT COUNT(*) as count FROM meal_plans WHERE DATE(created_at) = '$date'")->fetch_assoc()['count'];
    
    $daily_stats[] = [
        'date' => $date,
        'date_formatted' => date('d.m', strtotime($date)),
        'users' => $users_count,
        'recipes' => $recipes_count,
        'plans' => $plans_count
    ];
}

// Последние действия админов
$recent_logs = [];
$result = $conn->query("SELECT al.*, u.username as admin_username
                        FROM admin_logs al
                        JOIN users u ON al.admin_id = u.id
                        ORDER BY al.created_at DESC
                        LIMIT 10");
while ($row = $result->fetch_assoc()) {
    $recent_logs[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .chart-bars {
            display: flex;
            align-items: flex-end;
            height: 200px;
            gap: 10px;
            margin-top: 20px;
        }
        .chart-bar {
            flex: 1;
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: var(--radius) var(--radius) 0 0;
            position: relative;
            min-height: 10px;
            transition: var(--transition);
        }
        .chart-bar:hover {
            opacity: 0.85;
            transform: scaleY(1.05);
        }
        .chart-label {
            text-align: center;
            margin-top: 10px;
            font-size: 12px;
            color: var(--text-light);
        }
        .table-responsive {
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="admin-header">
            <h1>⚙️ Админ-панель</h1>
            <p>Добро пожаловать, <?php echo htmlspecialchars(getCurrentUsername()); ?>!</p>
            <div class="admin-nav">
                <a href="index.php">📊 Дашборд</a>
                <a href="users.php">👥 Пользователи</a>
                <a href="recipes.php">📝 Рецепты</a>
                <a href="analytics.php">📈 Аналитика</a>
                <a href="categories.php">🏷️ Категории</a>
                <a href="logs.php">📋 Логи</a>
                <a href="export.php">💾 Экспорт данных</a>
            </div>
        </div>

        <!-- Основная статистика -->
        <div class="stat-grid">
            <div class="stat-box">
                <p>Всего пользователей</p>
                <h3><?php echo $total_users; ?></h3>
                <p style="font-size: 12px; color: var(--success-color);">
                    +<?php echo $new_users_today; ?> сегодня | +<?php echo $new_users_week; ?> за неделю
                </p>
            </div>
            <div class="stat-box">
                <p>Активных пользователей</p>
                <h3><?php echo $active_users; ?></h3>
                <p style="font-size: 12px;"><?php echo round(($active_users / max($total_users, 1)) * 100, 1); ?>% от общего числа</p>
            </div>
            <div class="stat-box">
                <p>Всего рецептов</p>
                <h3><?php echo $total_recipes; ?></h3>
                <p style="font-size: 12px;">+<?php echo $recipes_today; ?> сегодня | ~<?php echo $avg_recipes_per_user; ?> на пользователя</p>
            </div>
            <div class="stat-box">
                <p>Планов питания</p>
                <h3><?php echo $total_meal_plans; ?></h3>
                <p style="font-size: 12px;">+<?php echo $plans_today; ?> сегодня | +<?php echo $plans_this_week; ?> за неделю</p>
            </div>
            <div class="stat-box">
                <p>Списков покупок</p>
                <h3><?php echo $total_shopping_lists; ?></h3>
                <p style="font-size: 12px;">+<?php echo $lists_today; ?> сегодня</p>
            </div>
        </div>

        <!-- График активности за неделю -->
        <div class="chart-container">
            <h2>Активность за последние 7 дней</h2>
            <div class="chart-bars">
                <?php 
                $max_value = max(array_merge(
                    array_column($daily_stats, 'users'),
                    array_column($daily_stats, 'recipes'),
                    array_column($daily_stats, 'plans')
                ));
                foreach ($daily_stats as $stat): 
                    $users_height = $max_value > 0 ? ($stat['users'] / $max_value * 100) : 0;
                    $recipes_height = $max_value > 0 ? ($stat['recipes'] / $max_value * 100) : 0;
                    $plans_height = $max_value > 0 ? ($stat['plans'] / $max_value * 100) : 0;
                ?>
                <div style="flex: 1; display: flex; flex-direction: column; align-items: center;">
                    <div style="display: flex; align-items: flex-end; height: 150px; gap: 3px; width: 100%;">
                        <div class="chart-bar" style="height: <?php echo $users_height; ?>%; background: var(--primary);" title="Пользователи: <?php echo $stat['users']; ?>"></div>
                        <div class="chart-bar" style="height: <?php echo $recipes_height; ?>%; background: var(--success);" title="Рецепты: <?php echo $stat['recipes']; ?>"></div>
                        <div class="chart-bar" style="height: <?php echo $plans_height; ?>%; background: var(--secondary);" title="Планы: <?php echo $stat['plans']; ?>"></div>
                    </div>
                    <div class="chart-label"><?php echo $stat['date_formatted']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
                        <div style="display: flex; gap: 20px; margin-top: 15px; justify-content: center;">
                            <div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 20px; background: var(--primary); border-radius: 4px;"></div> <strong>Пользователи</strong></div>
                            <div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 20px; background: var(--success); border-radius: 4px;"></div> <strong>Рецепты</strong></div>
                            <div style="display: flex; align-items: center; gap: 8px;"><div style="width: 20px; height: 20px; background: var(--secondary); border-radius: 4px;"></div> <strong>Планы питания</strong></div>
                        </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <!-- Топ рецептов -->
            <div class="card">
                <h2>🔥 Топ рецептов</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Рецепт</th>
                                <th>Автор</th>
                                <th>Использований</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_recipes as $recipe): ?>
                            <tr>
                                <td>
                                    <a href="../recipes/view.php?id=<?php echo $recipe['id']; ?>" style="color: var(--primary-color); text-decoration: none;">
                                        <?php echo htmlspecialchars($recipe['title']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($recipe['username']); ?></td>
                                <td><strong><?php echo $recipe['usage_count']; ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Топ пользователей -->
            <div class="card">
                <h2>⭐ Топ пользователей</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Пользователь</th>
                                <th>Рецепты</th>
                                <th>Планы</th>
                                <th>Списки</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_users as $user): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['username']); ?></strong><br>
                                    <small style="color: var(--text-light);"><?php echo htmlspecialchars($user['email']); ?></small>
                                </td>
                                <td><?php echo $user['recipes_count']; ?></td>
                                <td><?php echo $user['plans_count']; ?></td>
                                <td><?php echo $user['lists_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Последние действия -->
        <?php if (!empty($recent_logs)): ?>
        <div class="card">
            <h2>📋 Последние действия админов</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Время</th>
                            <th>Админ</th>
                            <th>Действие</th>
                            <th>Описание</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_logs as $log): ?>
                        <tr>
                            <td><?php echo date('d.m.Y H:i', strtotime($log['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($log['admin_username']); ?></td>
                            <td><strong><?php echo htmlspecialchars($log['action']); ?></strong></td>
                            <td><?php echo htmlspecialchars($log['description']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>

