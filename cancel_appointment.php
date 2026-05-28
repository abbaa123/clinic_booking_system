<?php
require_once 'config.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'غير مصرح']));

$appointment_id = $_POST['appointment_id'];
$patient_id = $_SESSION['user_id'];

// التأكد أن الموعد يخص المريض وأنه لم يمض
$stmt = $pdo->prepare("SELECT appointment_time FROM appointments WHERE id = ? AND patient_id = ? AND status = 'booked'");
$stmt->execute([$appointment_id, $patient_id]);
$appt = $stmt->fetch();
if (!$appt) {
    echo json_encode(['success'=>false,'message'=>'الموعد غير موجود']);
    exit;
}
if (strtotime($appt['appointment_time']) < time()) {
    echo json_encode(['success'=>false,'message'=>'لا يمكن إلغاء موعد مضى']);
    exit;
}

$stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
$stmt->execute([$appointment_id]);
echo json_encode(['success'=>true,'message'=>'تم إلغاء الموعد']);
?>