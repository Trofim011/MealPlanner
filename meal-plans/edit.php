<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$meal_plan_id = intval($_GET['id'] ?? 0);

if ($meal_plan_id === 0) {
    header('Location: index.php');
    exit();
}

// Получение плана питания
$stmt = $conn->prepare("SELECT * FROM meal_plans WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $meal_plan_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$meal_plan = $result->fetch_assoc();
$stmt->close();

if (!$meal_plan) {
    header('Location: index.php');
    exit();
}

// Получение рецептов пользователя
$recipes = [];
$result = $conn->query("SELECT id, title FROM recipes WHERE user_id = $user_id ORDER BY title");
while ($row = $result->fetch_assoc()) {
    $recipes[] = $row;
}

$meal_types = [
    'breakfast' => 'Завтрак',
    'lunch' => 'Обед',
    'dinner' => 'Ужин',
    'snack' => 'Перекус'
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = sanitizeInput($_POST['date'] ?? '');
    $meal_type = sanitizeInput($_POST['meal_type'] ?? '');
    $recipe_id = intval($_POST['recipe_id'] ?? 0);
    $servings = intval($_POST['servings'] ?? 1);
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    if (empty($date) || empty($meal_type) || $recipe_id === 0) {
        $error = 'Заполните все обязательные поля';
    } else {
        $stmt = $conn->prepare("UPDATE meal_plans SET date = ?, meal_type = ?, recipe_id = ?, servings = ?, notes = ? 
                                WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ssiisi", $date, $meal_type, $recipe_id, $servings, $notes, $meal_plan_id, $user_id);
        
        if ($stmt->execute()) {
            header('Location: index.php?date=' . $date);
            exit();
        } else {
            $error = 'Ошибка при обновлении плана питания';
        }
        
        $stmt->close();
    }
} else {
    $_POST = $meal_plan;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать план питания - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>Редактировать план питания</h1>
            <a href="index.php?date=<?php echo htmlspecialchars($meal_plan['date']); ?>" class="btn btn-secondary">← Назад</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="date">Дата *</label>
                    <input type="date" id="date" name="date" required 
                           value="<?php echo htmlspecialchars($_POST['date'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="meal_type">Тип приёма пищи *</label>
                    <select id="meal_type" name="meal_type" required>
                        <?php foreach ($meal_types as $type => $name): ?>
                            <option value="<?php echo $type; ?>" 
                                    <?php echo ($_POST['meal_type'] ?? '') === $type ? 'selected' : ''; ?>>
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
                            <option value="<?php echo $recipe['id']; ?>" 
                                    <?php echo ($_POST['recipe_id'] ?? 0) == $recipe['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($recipe['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="servings">Количество порций</label>
                    <input type="number" id="servings" name="servings" min="1" 
                           value="<?php echo $_POST['servings'] ?? 1; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="notes">Заметки</label>
                    <textarea id="notes" name="notes" rows="3"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
            </form>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


