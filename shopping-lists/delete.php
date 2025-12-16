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

// Удаление списка покупок (каскадное удаление товаров)
$stmt = $conn->prepare("DELETE FROM shopping_lists WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $shopping_list_id, $user_id);
$stmt->execute();
$stmt->close();

header('Location: index.php');
exit();
?>


