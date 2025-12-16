<?php
/**
 * Скрипт для назначения администратора
 * Откройте этот файл в браузере: http://localhost/MealPlanner/admin/setup_admin.php
 * 
 * ВНИМАНИЕ: После использования удалите этот файл из соображений безопасности!
 */

require_once '../config/config.php';

// Проверка, что скрипт запущен напрямую
if (php_sapi_name() === 'cli') {
    die("Этот скрипт должен быть запущен через браузер\n");
}

$message = '';
$message_type = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $action = $_POST['action'] ?? '';
    
    if (empty($username)) {
        $message = 'Введите имя пользователя';
        $message_type = 'error';
    } else {
        $conn = getDBConnection();
        
        // Проверка существования пользователя
        $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $message = 'Пользователь не найден';
            $message_type = 'error';
        } else {
            $user = $result->fetch_assoc();
            $stmt->close();
            
            if ($action === 'make_admin') {
                // Проверка наличия колонки role
                $check_column = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
                if ($check_column->num_rows === 0) {
                    // Добавляем колонку если её нет
                    $conn->query("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user' AFTER password");
                    $conn->query("ALTER TABLE users ADD COLUMN is_active BOOLEAN DEFAULT TRUE AFTER role");
                    $conn->query("ALTER TABLE users ADD COLUMN last_login TIMESTAMP NULL AFTER is_active");
                }
                
                $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE username = ?");
                $stmt->bind_param("s", $username);
                if ($stmt->execute()) {
                    $message = "Пользователь '$username' успешно назначен администратором!";
                    $message_type = 'success';
                    $success = true;
                } else {
                    $message = 'Ошибка при обновлении';
                    $message_type = 'error';
                }
                $stmt->close();
            } elseif ($action === 'remove_admin') {
                $stmt = $conn->prepare("UPDATE users SET role = 'user' WHERE username = ?");
                $stmt->bind_param("s", $username);
                if ($stmt->execute()) {
                    $message = "Права администратора у пользователя '$username' отозваны";
                    $message_type = 'success';
                } else {
                    $message = 'Ошибка при обновлении';
                    $message_type = 'error';
                }
                $stmt->close();
            }
        }
    }
}

// Получение списка всех пользователей
$conn = getDBConnection();
$users = [];
$check_column = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
$has_role_column = $check_column->num_rows > 0;

if ($has_role_column) {
    $result = $conn->query("SELECT username, email, role FROM users ORDER BY username");
} else {
    $result = $conn->query("SELECT username, email FROM users ORDER BY username");
}

while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройка администратора</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .warning-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid #f59e0b;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .warning-box h2 {
            color: #92400e;
            margin-bottom: 10px;
        }
        .info-box {
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container" style="max-width: 800px; margin-top: 50px;">
        <div class="warning-box">
            <h2>⚠️ ВНИМАНИЕ!</h2>
            <p><strong>Этот файл предназначен для первоначальной настройки.</strong></p>
            <p>После назначения администратора <strong>ОБЯЗАТЕЛЬНО удалите</strong> файл <code>admin/setup_admin.php</code> из соображений безопасности!</p>
        </div>

        <div class="card">
            <h1>🔧 Настройка администратора</h1>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="info-box">
                    <h3>✅ Готово!</h3>
                    <p>Теперь вы можете:</p>
                    <ol>
                        <li>Войти в систему под пользователем <strong><?php echo htmlspecialchars($_POST['username']); ?></strong></li>
                        <li>В меню появится ссылка "⚙️ Админ"</li>
                        <li><strong>Удалите этот файл</strong> <code>admin/setup_admin.php</code> для безопасности</li>
                    </ol>
                </div>
            <?php endif; ?>

            <?php if (!$has_role_column): ?>
                <div class="info-box">
                    <h3>📋 Первый запуск</h3>
                    <p>Обнаружено, что в базе данных нет колонки <code>role</code>. При назначении администратора колонки будут созданы автоматически.</p>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Выберите пользователя или введите имя:</label>
                    <input type="text" id="username" name="username" list="users_list" required 
                           placeholder="Введите имя пользователя" 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    <datalist id="users_list">
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo htmlspecialchars($user['username']); ?>">
                                <?php echo htmlspecialchars($user['username']); ?> 
                                (<?php echo htmlspecialchars($user['email']); ?>)
                                <?php if ($has_role_column && isset($user['role']) && $user['role'] === 'admin'): ?>
                                    [Админ]
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="form-group">
                    <label>Действие:</label>
                    <div style="display: flex; gap: 10px;">
                        <label style="display: flex; align-items: center; gap: 5px;">
                            <input type="radio" name="action" value="make_admin" checked>
                            Назначить администратором
                        </label>
                        <label style="display: flex; align-items: center; gap: 5px;">
                            <input type="radio" name="action" value="remove_admin">
                            Убрать права администратора
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Выполнить</button>
            </form>
        </div>

        <div class="card">
            <h2>📋 Список пользователей</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Имя пользователя</th>
                            <th>Email</th>
                            <?php if ($has_role_column): ?>
                                <th>Роль</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <?php if ($has_role_column): ?>
                                <td>
                                    <?php if (isset($user['role']) && $user['role'] === 'admin'): ?>
                                        <span style="color: var(--primary-color); font-weight: bold;">👑 Админ</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-light);">👤 Пользователь</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="info-box">
            <h3>📖 Инструкция:</h3>
            <ol style="line-height: 2;">
                <li>Выберите пользователя из списка или введите имя вручную</li>
                <li>Выберите действие (назначить или убрать права администратора)</li>
                <li>Нажмите "Выполнить"</li>
                <li>Войдите в систему под этим пользователем</li>
                <li><strong>Удалите этот файл</strong> после использования!</li>
            </ol>
        </div>
    </div>
</body>
</html>


