<?php
require_once 'config.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') exit(json_encode([]));

// جلب doctor_id من user_id
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doc = $stmt->fetch();
if (!$doc) exit(json_encode([]));
$doctor_id = $doc['id'];

$stmt = $pdo->prepare("
    SELECT a.id, a.appointment_time, a.status, u.full_name as patient_name, u.phone
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.doctor_id = ? AND a.status = 'booked' AND a.appointment_time > NOW()
    ORDER BY a.appointment_time ASC
");
$stmt->execute([$doctor_id]);
echo json_encode($stmt->fetchAll());
?>