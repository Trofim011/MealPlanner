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

// Получение всех ингредиентов
$ingredients = [];
$result = $conn->query("SELECT * FROM ingredients ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $ingredients[] = $row;
}

// Получение текущих товаров списка
$current_items = [];
$stmt = $conn->prepare("SELECT sli.*, i.name, i.unit 
                        FROM shopping_list_items sli 
                        JOIN ingredients i ON sli.ingredient_id = i.id 
                        WHERE sli.shopping_list_id = ?");
$stmt->bind_param("i", $shopping_list_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $current_items[] = $row;
}
$stmt->close();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $items = json_decode($_POST['items'] ?? '[]', true);
    
    if (empty($name)) {
        $error = 'Введите название списка';
    } else {
        $conn->begin_transaction();
        
        try {
            // Обновление названия списка
            $stmt = $conn->prepare("UPDATE shopping_lists SET name = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("sii", $name, $shopping_list_id, $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Удаление старых товаров
            $stmt = $conn->prepare("DELETE FROM shopping_list_items WHERE shopping_list_id = ?");
            $stmt->bind_param("i", $shopping_list_id);
            $stmt->execute();
            $stmt->close();
            
            // Добавление новых товаров
            foreach ($items as $item) {
                $ingredient_id = intval($item['ingredient_id']);
                $quantity = floatval($item['quantity']);
                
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
            $error = 'Ошибка при обновлении списка: ' . $e->getMessage();
        }
    }
} else {
    $_POST['name'] = $shopping_list['name'];
    $_POST['items'] = json_encode(array_map(function($item) {
        return [
            'ingredient_id' => $item['ingredient_id'],
            'name' => $item['name'],
            'quantity' => $item['quantity'],
            'unit' => $item['unit']
        ];
    }, $current_items));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать список покупок - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        let items = <?php echo $_POST['items'] ?? '[]'; ?>;
        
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
            <h1>Редактировать список покупок</h1>
            <a href="view.php?id=<?php echo $shopping_list_id; ?>" class="btn btn-secondary">← Назад</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Название списка *</label>
                    <input type="text" id="name" name="name" required 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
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
                        <input type="hidden" id="items_json" name="items" value="<?php echo htmlspecialchars($_POST['items'] ?? '[]'); ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
            </form>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


