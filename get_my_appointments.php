<?php
require_once 'config.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') exit(json_encode([]));

$stmt = $pdo->prepare("
    SELECT a.id, a.appointment_time, a.queue_number, a.status,
           u.full_name as doctor_name, d.specialization
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    WHERE a.patient_id = ? AND a.status IN ('waiting', 'booked') AND a.appointment_time >= CURDATE()
    ORDER BY a.appointment_time ASC, a.queue_number ASC
");
$stmt->execute([$_SESSION['user_id']]);
echo json_encode($stmt->fetchAll());
?>