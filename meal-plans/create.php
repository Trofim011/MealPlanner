<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$error = '';

// Получение рецептов пользователя
$recipes = [];
$result = $conn->query("SELECT id, title FROM recipes WHERE user_id = $user_id ORDER BY title");
while ($row = $result->fetch_assoc()) {
    $recipes[] = $row;
}

$selected_date = $_GET['date'] ?? date('Y-m-d');
$selected_type = $_GET['type'] ?? 'breakfast';

$meal_types = [
    'breakfast' => 'Завтрак',
    'lunch' => 'Обед',
    'dinner' => 'Ужин',
    'snack' => 'Перекус'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = sanitizeInput($_POST['date'] ?? '');
    $meal_type = sanitizeInput($_POST['meal_type'] ?? '');
    $recipe_id = intval($_POST['recipe_id'] ?? 0);
    $servings = intval($_POST['servings'] ?? 1);
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    if (empty($date) || empty($meal_type) || $recipe_id === 0) {
        $error = 'Заполните все обязательные поля';
    } else {
        $stmt = $conn->prepare("INSERT INTO meal_plans (user_id, date, meal_type, recipe_id, servings, notes) 
                                VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issiis", $user_id, $date, $meal_type, $recipe_id, $servings, $notes);
        
        if ($stmt->execute()) {
            header('Location: index.php?date=' . $date);
            exit();
        } else {
            $error = 'Ошибка при создании плана питания';
        }
        
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать план питания - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>Создать план питания</h1>
            <a href="index.php" class="btn btn-secondary">← Назад</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (empty($recipes)): ?>
            <div class="alert alert-error">
                У вас нет рецептов. <a href="../recipes/create.php">Создайте рецепт</a> перед планированием питания.
            </div>
        <?php else: ?>
            <div class="card">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="date">Дата *</label>
                        <input type="date" id="date" name="date" required 
                               value="<?php echo htmlspecialchars($selected_date); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="meal_type">Тип приёма пищи *</label>
                        <select id="meal_type" name="meal_type" required>
                            <?php foreach ($meal_types as $type => $name): ?>
                                <option value="<?php echo $type; ?>" 
                                        <?php echo $selected_type === $type ? 'selected' : ''; ?>>
                                    <?php echo $name; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="recipe_id">Рецепт *</label>
                        <select id="recipe_id" name="recipe_id" required>
                            <option value="">Выберите рецепт</option>
                            <?php foreach ($recipes as $recipe): ?>
                                <option value="<?php echo $recipe['id']; ?>">
                                    <?php echo htmlspecialchars($recipe['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="servings">Количество порций</label>
                        <input type="number" id="servings" name="servings" min="1" value="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Заметки</label>
                        <textarea id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Создать план питания</button>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


