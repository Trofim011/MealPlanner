<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$error = '';
$success = '';

// Получение всех ингредиентов
$ingredients = [];
$result = $conn->query("SELECT * FROM ingredients ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $ingredients[] = $row;
}

// Получение планов питания для генерации списка
$meal_plans = [];
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d', strtotime('+7 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $items = json_decode($_POST['items'] ?? '[]', true);
    
    if (empty($name)) {
        $error = 'Введите название списка';
    } elseif (empty($items)) {
        $error = 'Добавьте хотя бы один товар';
    } else {
        $conn->begin_transaction();
        
        try {
            // Создание списка покупок
            $stmt = $conn->prepare("INSERT INTO shopping_lists (user_id, name) VALUES (?, ?)");
            $stmt->bind_param("is", $user_id, $name);
            $stmt->execute();
            $shopping_list_id = $conn->insert_id;
            $stmt->close();
            
            // Добавление товаров
            foreach ($items as $item) {
                $ingredient_id = intval($item['ingredient_id']);
                $quantity = floatval($item['quantity']);
                
                // Если ингредиент новый, создаем его
                if ($ingredient_id == 0 && !empty($item['name'])) {
                    $stmt = $conn->prepare("INSERT INTO ingredients (name, unit) VALUES (?, ?)");
                    $unit = $item['unit'] ?? 'шт';
                    $stmt->bind_param("ss", $item['name'], $unit);
                    $stmt->execute();
                    $ingredient_id = $conn->insert_id;
                    $stmt->close();
                }
                
                if ($ingredient_id > 0 && $quantity > 0) {
                    $stmt = $conn->prepare("INSERT INTO shopping_list_items (shopping_list_id, ingredient_id, quantity) 
                                            VALUES (?, ?, ?)");
                    $stmt->bind_param("iid", $shopping_list_id, $ingredient_id, $quantity);
                    $stmt->execute();
                    $stmt->close();
                }
            }
            
            $conn->commit();
            header('Location: view.php?id=' . $shopping_list_id);
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Ошибка при создании списка: ' . $e->getMessage();
        }
    }
}

// Генерация списка из планов питания
if (isset($_GET['generate']) && $_GET['generate'] == '1') {
    $stmt = $conn->prepare("SELECT mp.*, r.id as recipe_id 
                            FROM meal_plans mp 
                            JOIN recipes r ON mp.recipe_id = r.id 
                            WHERE mp.user_id = ? AND mp.date >= ? AND mp.date <= ?");
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $meal_plans[] = $row;
    }
    $stmt->close();
    
    // Сбор ингредиентов
    $ingredients_map = [];
    foreach ($meal_plans as $plan) {
        $stmt = $conn->prepare("SELECT ri.*, i.name, i.unit 
                                FROM recipe_ingredients ri 
                                JOIN ingredients i ON ri.ingredient_id = i.id 
                                WHERE ri.recipe_id = ?");
        $stmt->bind_param("i", $plan['recipe_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($ing = $result->fetch_assoc()) {
            $key = $ing['ingredient_id'];
            if (!isset($ingredients_map[$key])) {
                $ingredients_map[$key] = [
                    'ingredient_id' => $ing['ingredient_id'],
                    'name' => $ing['name'],
                    'quantity' => 0,
                    'unit' => $ing['unit']
                ];
            }
            // Учитываем количество порций
            $ingredients_map[$key]['quantity'] += $ing['quantity'] * $plan['servings'];
        }
        $stmt->close();
    }
    
    // Преобразование в массив для JavaScript
    $generated_items = array_values($ingredients_map);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать список покупок - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        let items = <?php echo isset($generated_items) ? json_encode($generated_items) : '[]'; ?>;
        
        function addItem() {
            const ingredientSelect = document.getElementById('ingredient_select');
            const quantityInput = document.getElementById('ingredient_quantity');
            const unitInput = document.getElementById('ingredient_unit');
            const newIngredientName = document.getElementById('new_ingredient_name');
            const useNew = document.getElementById('use_new_ingredient').checked;
            
            let ingredientId = 0;
            let ingredientName = '';
            let unit = unitInput.value || 'шт';
            
            if (useNew && newIngredientName.value.trim()) {
                ingredientName = newIngredientName.value.trim();
            } else if (!useNew && ingredientSelect.value) {
                ingredientId = parseInt(ingredientSelect.value);
                ingredientName = ingredientSelect.options[ingredientSelect.selectedIndex].text;
            } else {
                alert('Выберите или введите товар');
                return;
            }
            
            const quantity = parseFloat(quantityInput.value) || 0;
            if (quantity <= 0) {
                alert('Введите количество');
                return;
            }
            
            // Проверка на дубликаты
            const existingIndex = items.findIndex(item => 
                (item.ingredient_id > 0 && item.ingredient_id === ingredientId) ||
                (item.ingredient_id === 0 && item.name.toLowerCase() === ingredientName.toLowerCase())
            );
            
            if (existingIndex >= 0) {
                items[existingIndex].quantity += quantity;
            } else {
                items.push({
                    ingredient_id: ingredientId,
                    name: ingredientName,
                    quantity: quantity,
                    unit: unit
                });
            }
            
            updateItemsList();
            ingredientSelect.value = '';
            quantityInput.value = '';
            unitInput.value = 'шт';
            newIngredientName.value = '';
        }
        
        function removeItem(index) {
            items.splice(index, 1);
            updateItemsList();
        }
        
        function togglePurchased(index) {
            // Это будет обработано на сервере при сохранении
        }
        
        function updateItemsList() {
            const list = document.getElementById('items_list');
            list.innerHTML = '';
            
            items.forEach((item, index) => {
                const div = document.createElement('div');
                div.className = 'shopping-list-item';
                div.innerHTML = `
                    <span><strong>${item.name}</strong> - ${item.quantity} ${item.unit}</span>
                    <button type="button" onclick="removeItem(${index})" class="btn btn-danger btn-small">Удалить</button>
                `;
                list.appendChild(div);
            });
            
            document.getElementById('items_json').value = JSON.stringify(items);
        }
        
        function toggleNewIngredient() {
            const useNew = document.getElementById('use_new_ingredient').checked;
            document.getElementById('ingredient_select').disabled = useNew;
            document.getElementById('new_ingredient_name').disabled = !useNew;
        }
        
        window.onload = function() {
            updateItemsList();
        };
    </script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>Создать список покупок</h1>
            <a href="index.php" class="btn btn-secondary">← Назад</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="card" style="margin-bottom: 20px;">
            <h3>Сгенерировать из планов питания</h3>
            <form method="GET" action="" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 10px; align-items: end;">
                <div class="form-group">
                    <label for="start_date">Начало периода</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                </div>
                <div class="form-group">
                    <label for="end_date">Конец периода</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                </div>
                <div>
                    <input type="hidden" name="generate" value="1">
                    <button type="submit" class="btn btn-primary">Сгенерировать</button>
                </div>
            </form>
        </div>

        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Название списка *</label>
                    <input type="text" id="name" name="name" required 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                           placeholder="Например: Покупки на неделю">
                </div>
                
                <div class="form-group">
                    <label>Товары *</label>
                    <div class="card" style="background: var(--bg-color);">
                        <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                            <label style="display: flex; align-items: center; gap: 5px;">
                                <input type="checkbox" id="use_new_ingredient" onchange="toggleNewIngredient()">
                                Новый товар
                            </label>
                        </div>
                        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 10px; margin-bottom: 10px;">
                            <select id="ingredient_select">
                                <option value="">Выберите товар</option>
                                <?php foreach ($ingredients as $ing): ?>
                                    <option value="<?php echo $ing['id']; ?>">
                                        <?php echo htmlspecialchars($ing['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" id="new_ingredient_name" placeholder="Название" disabled>
                            <input type="number" id="ingredient_quantity" placeholder="Количество" step="0.01" min="0">
                            <input type="text" id="ingredient_unit" placeholder="Ед." value="шт" style="width: 80px;">
                            <button type="button" onclick="addItem()" class="btn btn-primary">Добавить</button>
                        </div>
                        <div id="items_list"></div>
                        <input type="hidden" id="items_json" name="items" value="[]">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Создать список</button>
            </form>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


