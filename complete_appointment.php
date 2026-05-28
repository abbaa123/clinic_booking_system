<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$appointment_id = $_POST['appointment_id'];

// التأكد من أن الموعد يخص هذا الطبيب
$stmt = $pdo->prepare("
    SELECT a.id FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.id = ? AND d.user_id = ?
");
$stmt->execute([$appointment_id, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'هذا الموعد لا يخصك']);
    exit;
}

$stmt = $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
if ($stmt->execute([$appointment_id])) {
    echo json_encode(['success' => true, 'message' => 'تم إتمام الكشف على المريض']);
} else {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ']);
}
?>