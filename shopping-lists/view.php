<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$shopping_list_id = intval($_GET['id'] ?? 0);

if ($shopping_list_id === 0) {
    header('Location: index.php');
    exit();
}

// Получение списка покупок
$stmt = $conn->prepare("SELECT * FROM shopping_lists WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $shopping_list_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$shopping_list = $result->fetch_assoc();
$stmt->close();

if (!$shopping_list) {
    header('Location: index.php');
    exit();
}

// Обработка изменения статуса покупки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_purchased'])) {
    $item_id = intval($_POST['item_id']);
    $purchased = intval($_POST['purchased']);
    
    $stmt = $conn->prepare("UPDATE shopping_list_items SET purchased = ? WHERE id = ? AND shopping_list_id = ?");
    $stmt->bind_param("iii", $purchased, $item_id, $shopping_list_id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: view.php?id=' . $shopping_list_id);
    exit();
}

// Получение товаров списка
$items = [];
$stmt = $conn->prepare("SELECT sli.*, i.name, i.unit 
                        FROM shopping_list_items sli 
                        JOIN ingredients i ON sli.ingredient_id = i.id 
                        WHERE sli.shopping_list_id = ? 
                        ORDER BY sli.purchased ASC, i.name ASC");
$stmt->bind_param("i", $shopping_list_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();

$total_items = count($items);
$purchased_items = count(array_filter($items, function($item) { return $item['purchased']; }));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shopping_list['name']); ?> - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <a href="index.php" class="btn btn-secondary">← Назад к спискам</a>
            <div>
                <a href="edit.php?id=<?php echo $shopping_list_id; ?>" class="btn btn-secondary">Редактировать</a>
            </div>
        </div>

        <div class="card">
            <h1><?php echo htmlspecialchars($shopping_list['name']); ?></h1>
            <p style="color: var(--text-light); margin: 10px 0;">
                Создан: <?php echo date('d.m.Y H:i', strtotime($shopping_list['created_at'])); ?>
            </p>
            
            <?php if ($total_items > 0): ?>
                <div style="margin: 20px 0;">
                    <p>Прогресс: <?php echo $purchased_items; ?> / <?php echo $total_items; ?> товаров</p>
                    <div style="background: var(--bg-color); height: 20px; border-radius: 10px; overflow: hidden; margin-top: 10px;">
                        <div style="background: var(--primary-color); height: 100%; width: <?php echo ($purchased_items / $total_items * 100); ?>%; transition: width 0.3s;"></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($items)): ?>
            <div class="card text-center">
                <p>Список пуст. <a href="edit.php?id=<?php echo $shopping_list_id; ?>">Добавьте товары</a></p>
            </div>
        <?php else: ?>
            <div class="card">
                <h2>Товары</h2>
                <?php foreach ($items as $item): ?>
                    <form method="POST" action="" style="display: inline-block; width: 100%;">
                        <div class="shopping-list-item <?php echo $item['purchased'] ? 'purchased' : ''; ?>">
                            <input type="checkbox" 
                                   <?php echo $item['purchased'] ? 'checked' : ''; ?>
                                   onchange="this.form.submit()">
                            <span style="flex: 1;">
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong> - 
                                <?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?>
                            </span>
                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                            <input type="hidden" name="purchased" value="<?php echo $item['purchased'] ? '0' : '1'; ?>">
                            <input type="hidden" name="toggle_purchased" value="1">
                        </div>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


