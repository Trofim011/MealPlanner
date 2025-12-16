<?php
require_once '../config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = getCurrentUserId();
$recipe_id = intval($_GET['id'] ?? 0);

if ($recipe_id === 0) {
    header('Location: index.php');
    exit();
}

// Получение рецепта
$stmt = $conn->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $recipe_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$recipe = $result->fetch_assoc();
$stmt->close();

if (!$recipe) {
    header('Location: index.php');
    exit();
}

// Получение ингредиентов рецепта
$recipe_ingredients = [];
$stmt = $conn->prepare("SELECT ri.*, i.name, i.unit 
                        FROM recipe_ingredients ri 
                        JOIN ingredients i ON ri.ingredient_id = i.id 
                        WHERE ri.recipe_id = ?");
$stmt->bind_param("i", $recipe_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recipe_ingredients[] = $row;
}
$stmt->close();

// Получение категорий
$categories = [];
$result = $conn->query("SELECT * FROM categories WHERE user_id IS NULL OR user_id = $user_id ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Получение всех ингредиентов
$ingredients = [];
$result = $conn->query("SELECT * FROM ingredients ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $ingredients[] = $row;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $cooking_time = intval($_POST['cooking_time'] ?? 30);
    $servings = intval($_POST['servings'] ?? 4);
    $instructions = sanitizeInput($_POST['instructions'] ?? '');
    $image_url = sanitizeInput($_POST['image_url'] ?? '');
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    
    $new_ingredients = json_decode($_POST['ingredients'] ?? '[]', true);
    
    if (empty($title) || empty($instructions)) {
        $error = 'Заполните обязательные поля';
    } else {
        $conn->begin_transaction();
        
        try {
            // Обновление рецепта
            $stmt = $conn->prepare("UPDATE recipes SET title = ?, description = ?, cooking_time = ?, 
                                    servings = ?, instructions = ?, image_url = ?, category_id = ? 
                                    WHERE id = ? AND user_id = ?");
            $stmt->bind_param("siiissiii", $title, $description, $cooking_time, $servings, 
                            $instructions, $image_url, $category_id, $recipe_id, $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Удаление старых ингредиентов
            $stmt = $conn->prepare("DELETE FROM recipe_ingredients WHERE recipe_id = ?");
            $stmt->bind_param("i", $recipe_id);
            $stmt->execute();
            $stmt->close();
            
            // Добавление новых ингредиентов
            foreach ($new_ingredients as $ing) {
                $ingredient_id = intval($ing['ingredient_id']);
                $quantity = floatval($ing['quantity']);
                
                if ($ingredient_id == 0 && !empty($ing['name'])) {
                    $stmt = $conn->prepare("INSERT INTO ingredients (name, unit) VALUES (?, ?)");
                    $unit = $ing['unit'] ?? 'шт';
                    $stmt->bind_param("ss", $ing['name'], $unit);
                    $stmt->execute();
                    $ingredient_id = $conn->insert_id;
                    $stmt->close();
                }
                
                if ($ingredient_id > 0) {
                    $stmt = $conn->prepare("INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity) 
                                            VALUES (?, ?, ?)");
                    $stmt->bind_param("iid", $recipe_id, $ingredient_id, $quantity);
                    $stmt->execute();
                    $stmt->close();
                }
            }
            
            $conn->commit();
            header('Location: view.php?id=' . $recipe_id);
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Ошибка при обновлении рецепта: ' . $e->getMessage();
        }
    }
} else {
    // Заполнение формы данными рецепта
    $_POST = $recipe;
    $_POST['ingredients'] = json_encode(array_map(function($ing) {
        return [
            'ingredient_id' => $ing['ingredient_id'],
            'name' => $ing['name'],
            'quantity' => $ing['quantity'],
            'unit' => $ing['unit']
        ];
    }, $recipe_ingredients));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать рецепт - Планировщик питания</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        let ingredients = <?php echo $_POST['ingredients'] ?? '[]'; ?>;
        
        function addIngredient() {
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
                alert('Выберите или введите ингредиент');
                return;
            }
            
            const quantity = parseFloat(quantityInput.value) || 0;
            if (quantity <= 0) {
                alert('Введите количество');
                return;
            }
            
            ingredients.push({
                ingredient_id: ingredientId,
                name: ingredientName,
                quantity: quantity,
                unit: unit
            });
            
            updateIngredientsList();
            ingredientSelect.value = '';
            quantityInput.value = '';
            unitInput.value = 'шт';
            newIngredientName.value = '';
        }
        
        function removeIngredient(index) {
            ingredients.splice(index, 1);
            updateIngredientsList();
        }
        
        function updateIngredientsList() {
            const list = document.getElementById('ingredients_list');
            list.innerHTML = '';
            
            ingredients.forEach((ing, index) => {
                const div = document.createElement('div');
                div.className = 'shopping-list-item';
                div.innerHTML = `
                    <span>${ing.name} - ${ing.quantity} ${ing.unit}</span>
                    <button type="button" onclick="removeIngredient(${index})" class="btn btn-danger btn-small">Удалить</button>
                `;
                list.appendChild(div);
            });
            
            document.getElementById('ingredients_json').value = JSON.stringify(ingredients);
        }
        
        function toggleNewIngredient() {
            const useNew = document.getElementById('use_new_ingredient').checked;
            document.getElementById('ingredient_select').disabled = useNew;
            document.getElementById('new_ingredient_name').disabled = !useNew;
        }
        
        // Инициализация при загрузке
        window.onload = function() {
            updateIngredientsList();
        };
    </script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1>Редактировать рецепт</h1>
            <a href="view.php?id=<?php echo $recipe_id; ?>" class="btn btn-secondary">← Назад</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="title">Название рецепта *</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="category_id">Категория</label>
                    <select id="category_id" name="category_id">
                        <option value="">Без категории</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo ($_POST['category_id'] ?? null) == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="cooking_time">Время приготовления (минуты)</label>
                        <input type="number" id="cooking_time" name="cooking_time" min="1" 
                               value="<?php echo $_POST['cooking_time'] ?? 30; ?>">
                    </div>
                    <div class="form-group">
                        <label for="servings">Количество порций</label>
                        <input type="number" id="servings" name="servings" min="1" 
                               value="<?php echo $_POST['servings'] ?? 4; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="image_url">URL изображения</label>
                    <input type="url" id="image_url" name="image_url" 
                           value="<?php echo htmlspecialchars($_POST['image_url'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Ингредиенты *</label>
                    <div class="card" style="background: var(--bg-color);">
                        <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                            <label style="display: flex; align-items: center; gap: 5px;">
                                <input type="checkbox" id="use_new_ingredient" onchange="toggleNewIngredient()">
                                Новый ингредиент
                            </label>
                        </div>
                        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 10px; margin-bottom: 10px;">
                            <select id="ingredient_select">
                                <option value="">Выберите ингредиент</option>
                                <?php foreach ($ingredients as $ing): ?>
                                    <option value="<?php echo $ing['id']; ?>">
                                        <?php echo htmlspecialchars($ing['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" id="new_ingredient_name" placeholder="Название" disabled>
                            <input type="number" id="ingredient_quantity" placeholder="Количество" step="0.01" min="0">
                            <input type="text" id="ingredient_unit" placeholder="Ед." value="шт" style="width: 80px;">
                            <button type="button" onclick="addIngredient()" class="btn btn-primary">Добавить</button>
                        </div>
                        <div id="ingredients_list"></div>
                        <input type="hidden" id="ingredients_json" name="ingredients" value="<?php echo htmlspecialchars($_POST['ingredients'] ?? '[]'); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="instructions">Инструкции приготовления *</label>
                    <textarea id="instructions" name="instructions" rows="10" required><?php echo htmlspecialchars($_POST['instructions'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
            </form>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>


