<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();

// Получение выбранной даты
$selected_date = $_GET['date'] ?? date('Y-m-d');
$date_obj = new DateTime($selected_date);

// Получение планов питания на выбранную дату
$meal_plans = [];
$stmt = $conn->prepare("SELECT mp.*, r.title as recipe_title, r.image_url, r.servings as recipe_servings
                        FROM meal_plans mp
                        JOIN recipes r ON mp.recipe_id = r.id
                        WHERE mp.user_id = ? AND mp.date = ?
                        ORDER BY FIELD(mp.meal_type, 'breakfast', 'lunch', 'dinner', 'snack')");
$stmt->bind_param("is", $user_id, $selected_date);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $meal_plans[] = $row;
}
$stmt->close();

// Группировка по типам приёмов пищи
$meals_by_type = [
    'breakfast' => [],
    'lunch' => [],
    'dinner' => [],
    'snack' => []
];

foreach ($meal_plans as $meal) {
    $meals_by_type[$meal['meal_type']][] = $meal;
}

$meal_types = [
    'breakfast' => 'Завтрак',
    'lunch' => 'Обед',
    'dinner' => 'Ужин',
    'snack' => 'Перекус'
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Планы питания - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>Планы питания</h1>
            <a href="create.php" class="btn btn-primary">➕ Добавить план питания</a>
        </div>

        <div class="card">
            <form method="GET" action="" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <label for="date">Выберите дату:</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>" 
                       style="width: auto;">
                <button type="submit" class="btn btn-primary">Показать</button>
                <a href="?date=<?php echo date('Y-m-d'); ?>" class="btn btn-secondary">Сегодня</a>
            </form>
        </div>

        <div style="margin-top: 20px;">
            <h2><?php echo date('d.m.Y', strtotime($selected_date)); ?></h2>
            
            <?php foreach ($meal_types as $type => $type_name): ?>
                <div class="card" style="margin-bottom: 20px;">
                    <h3><?php echo $type_name; ?></h3>
                    <?php if (empty($meals_by_type[$type])): ?>
                        <p style="color: var(--text-light);">Нет запланированных блюд</p>
                    <?php else: ?>
                        <div class="meals-grid">
                            <?php foreach ($meals_by_type[$type] as $meal): ?>
                                <div class="meal-card">
                                    <?php if ($meal['image_url']): ?>
                                        <img src="<?php echo htmlspecialchars($meal['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($meal['recipe_title']); ?>">
                                    <?php endif; ?>
                                    <h4><?php echo htmlspecialchars($meal['recipe_title']); ?></h4>
                                    <p style="font-size: 14px; color: var(--text-light);">
                                        Порций: <?php echo $meal['servings']; ?>
                                    </p>
                                    <?php if ($meal['notes']): ?>
                                        <p style="font-size: 14px; margin-top: 10px;">
                                            <?php echo htmlspecialchars($meal['notes']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <div style="margin-top: 15px;">
                                        <a href="edit.php?id=<?php echo $meal['id']; ?>" 
                                           class="btn btn-secondary btn-small">Редактировать</a>
                                        <a href="delete.php?id=<?php echo $meal['id']; ?>" 
                                           class="btn btn-danger btn-small"
                                           onclick="return confirm('Удалить этот план питания?')">Удалить</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div style="margin-top: 15px;">
                        <a href="create.php?date=<?php echo $selected_date; ?>&type=<?php echo $type; ?>" 
                           class="btn btn-primary btn-small">Добавить <?php echo mb_strtolower($type_name); ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


