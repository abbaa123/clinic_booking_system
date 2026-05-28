<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    exit(json_encode([]));
}

$doctor_id = $_GET['doctor_id'];
$date = $_GET['date'];

$stmt = $pdo->prepare("
    SELECT a.id, a.queue_number, a.status, u.full_name as patient_name, u.phone
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.doctor_id = ? AND DATE(a.appointment_time) = ? AND a.status IN ('waiting', 'booked')
    ORDER BY a.queue_number ASC
");
$stmt->execute([$doctor_id, $date]);
echo json_encode($stmt->fetchAll());
?>