<?php
require_once '../config/config.php';
requireAdmin();
require_once '../includes/ExcelExporter.php';

$conn = getDBConnection();

// Обработка экспорта
if (isset($_GET['export'])) {
    $type = $_GET['export'];
    $format = $_GET['format'] ?? 'xlsx';
    
    $data = [];
    $headers = [];
    
    switch ($type) {
        case 'users':
            $headers = ['ID', 'Имя пользователя', 'Email', 'Роль', 'Статус', 'Регистрация', 'Последний вход'];
            $result = $conn->query("SELECT id, username, email, role, is_active, created_at, last_login FROM users ORDER BY id");
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['id'],
                    $row['username'],
                    $row['email'],
                    $row['role'] ?? 'user',
                    $row['is_active'] ? 'Активен' : 'Заблокирован',
                    $row['created_at'],
                    $row['last_login'] ?: 'Никогда'
                ];
            }
            break;
            
        case 'recipes':
            $headers = ['ID', 'Название', 'Автор', 'Категория', 'Время приготовления', 'Порций', 'Создан'];
            $result = $conn->query("SELECT r.id, r.title, u.username, c.name as category, r.cooking_time, r.servings, r.created_at
                                    FROM recipes r
                                    LEFT JOIN users u ON r.user_id = u.id
                                    LEFT JOIN categories c ON r.category_id = c.id
                                    ORDER BY r.id");
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['id'],
                    $row['title'],
                    $row['username'],
                    $row['category'] ?: 'Без категории',
                    $row['cooking_time'],
                    $row['servings'],
                    $row['created_at']
                ];
            }
            break;
            
        case 'meal_plans':
            $headers = ['ID', 'Пользователь', 'Дата', 'Тип приёма пищи', 'Рецепт', 'Порций', 'Создан'];
            $result = $conn->query("SELECT mp.id, u.username, mp.date, mp.meal_type, r.title as recipe, mp.servings, mp.created_at
                                    FROM meal_plans mp
                                    JOIN users u ON mp.user_id = u.id
                                    JOIN recipes r ON mp.recipe_id = r.id
                                    ORDER BY mp.date DESC, mp.id");
            $meal_types = [
                'breakfast' => 'Завтрак',
                'lunch' => 'Обед',
                'dinner' => 'Ужин',
                'snack' => 'Перекус'
            ];
            while ($row = $result->fetch_assoc()) {
                $data[] = [
                    $row['id'],
                    $row['username'],
                    $row['date'],
                    $meal_types[$row['meal_type']] ?? $row['meal_type'],
                    $row['recipe'],
                    $row['servings'],
                    $row['created_at']
                ];
            }
            break;
            
        case 'statistics':
            $headers = ['Метрика', 'Значение'];
            $stats = [
                'Всего пользователей' => $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0],
                'Активных пользователей' => $conn->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetch_row()[0],
                'Всего рецептов' => $conn->query("SELECT COUNT(*) FROM recipes")->fetch_row()[0],
                'Всего планов питания' => $conn->query("SELECT COUNT(*) FROM meal_plans")->fetch_row()[0],
                'Всего списков покупок' => $conn->query("SELECT COUNT(*) FROM shopping_lists")->fetch_row()[0],
                'Всего ингредиентов' => $conn->query("SELECT COUNT(*) FROM ingredients")->fetch_row()[0],
            ];
            foreach ($stats as $key => $value) {
                $data[] = [$key, $value];
            }
            break;
    }
    
    $filename = 'export_' . $type . '_' . date('Y-m-d');
    ExcelExporter::exportToXLSX($data, $filename, $headers);
    logAdminAction('export_data', "Экспортированы данные: $type в формате XLSX", null, null);
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Экспорт данных - Админ-панель</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>💾 Экспорт данных</h1>
            <a href="index.php" class="btn btn-secondary">← Назад к дашборду</a>
        </div>

        <div class="card">
            <h2>Выберите тип данных для экспорта</h2>
            <p style="color: var(--text-light); margin-bottom: 20px;">
                Данные будут экспортированы в формате <strong>XLSX</strong> (Excel), который можно открыть в Microsoft Excel, Google Sheets или LibreOffice Calc.
            </p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <div class="card" style="text-align: center; padding: 30px;">
                    <div style="font-size: 48px; margin-bottom: 15px;">👥</div>
                    <h3>Пользователи</h3>
                    <p style="color: var(--text-light); font-size: 14px; margin: 10px 0;">
                        Экспорт всех пользователей с их данными
                    </p>
                    <a href="?export=users&format=xlsx" class="btn btn-primary">📊 Экспортировать XLSX</a>
                </div>
                
                <div class="card" style="text-align: center; padding: 30px;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📝</div>
                    <h3>Рецепты</h3>
                    <p style="color: var(--text-light); font-size: 14px; margin: 10px 0;">
                        Экспорт всех рецептов с информацией об авторах
                    </p>
                    <a href="?export=recipes&format=xlsx" class="btn btn-primary">📊 Экспортировать XLSX</a>
                </div>
                
                <div class="card" style="text-align: center; padding: 30px;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📅</div>
                    <h3>Планы питания</h3>
                    <p style="color: var(--text-light); font-size: 14px; margin: 10px 0;">
                        Экспорт всех планов питания пользователей
                    </p>
                    <a href="?export=meal_plans&format=xlsx" class="btn btn-primary">📊 Экспортировать XLSX</a>
                </div>
                
                <div class="card" style="text-align: center; padding: 30px;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📊</div>
                    <h3>Статистика</h3>
                    <p style="color: var(--text-light); font-size: 14px; margin: 10px 0;">
                        Экспорт общей статистики системы
                    </p>
                    <a href="?export=statistics&format=xlsx" class="btn btn-primary">📊 Экспортировать XLSX</a>
                </div>
            </div>
        </div>

        
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


