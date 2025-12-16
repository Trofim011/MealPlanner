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

// Получение даты перед удалением для редиректа
$stmt = $conn->prepare("SELECT date FROM meal_plans WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $meal_plan_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$meal_plan = $result->fetch_assoc();
$stmt->close();

if ($meal_plan) {
    // Удаление плана питания
    $stmt = $conn->prepare("DELETE FROM meal_plans WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $meal_plan_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: index.php?date=' . $meal_plan['date']);
} else {
    header('Location: index.php');
}
exit();
?>


