<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();

// Получение списков покупок пользователя
$shopping_lists = [];
$stmt = $conn->prepare("SELECT sl.*, 
                        (SELECT COUNT(*) FROM shopping_list_items WHERE shopping_list_id = sl.id) as item_count,
                        (SELECT COUNT(*) FROM shopping_list_items WHERE shopping_list_id = sl.id AND purchased = 1) as purchased_count
                        FROM shopping_lists sl 
                        WHERE sl.user_id = ? 
                        ORDER BY sl.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $shopping_lists[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Списки покупок - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>Списки покупок</h1>
            <a href="create.php" class="btn btn-primary">➕ Создать список</a>
        </div>

        <?php if (empty($shopping_lists)): ?>
            <div class="card text-center">
                <p>У вас нет списков покупок. <a href="create.php">Создайте первый список</a></p>
            </div>
        <?php else: ?>
            <div class="recipes-grid">
                <?php foreach ($shopping_lists as $list): ?>
                    <div class="card">
                        <h3><?php echo htmlspecialchars($list['name']); ?></h3>
                        <p style="color: var(--text-light); margin: 10px 0;">
                            Создан: <?php echo date('d.m.Y H:i', strtotime($list['created_at'])); ?>
                        </p>
                        <p style="margin: 10px 0;">
                            Товаров: <?php echo $list['item_count']; ?> | 
                            Куплено: <?php echo $list['purchased_count']; ?>
                        </p>
                        <?php if ($list['item_count'] > 0): ?>
                            <div style="margin: 15px 0;">
                                <div style="background: var(--bg-color); height: 10px; border-radius: 5px; overflow: hidden;">
                                    <div style="background: var(--primary-color); height: 100%; width: <?php echo $list['item_count'] > 0 ? ($list['purchased_count'] / $list['item_count'] * 100) : 0; ?>%;"></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                            <a href="view.php?id=<?php echo $list['id']; ?>" class="btn btn-primary btn-small">
                                Открыть
                            </a>
                            <a href="edit.php?id=<?php echo $list['id']; ?>" class="btn btn-secondary btn-small">
                                Редактировать
                            </a>
                            <a href="delete.php?id=<?php echo $list['id']; ?>" class="btn btn-danger btn-small"
                               onclick="return confirm('Удалить этот список покупок?')">
                                Удалить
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


