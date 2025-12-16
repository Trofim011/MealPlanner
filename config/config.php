<?php
// Общие настройки приложения
session_start();

// Пути
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'http://localhost/MealPlanner');

// Настройки безопасности
define('PASSWORD_MIN_LENGTH', 6);

// Включение отображения ошибок (для разработки)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Подключение к базе данных
require_once BASE_PATH . '/config/database.php';

// Функции безопасности
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit();
    }
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

function getCurrentUserRole() {
    return $_SESSION['role'] ?? 'user';
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }
}

function logAdminAction($action, $description = '', $target_type = null, $target_id = null) {
    if (!isAdmin()) return;
    
    $conn = getDBConnection();
    $admin_id = getCurrentUserId();
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, description, target_type, target_id, ip_address) 
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssis", $admin_id, $action, $description, $target_type, $target_id, $ip_address);
    $stmt->execute();
    $stmt->close();
}
?>

