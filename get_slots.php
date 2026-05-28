<?php
require_once 'config.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) exit(json_encode([]));

$doctor_id = $_GET['doctor_id'];
$date = $_GET['date']; // YYYY-MM-DD

// استعلام عن ساعات عمل الطبيب
$stmt = $pdo->prepare("SELECT start_time, end_time, slot_duration_minutes FROM doctors WHERE id = ?");
$stmt->execute([$doctor_id]);
$doctor = $stmt->fetch();
if (!$doctor) exit(json_encode([]));

$start = new DateTime("$date " . $doctor['start_time']);
$end = new DateTime("$date " . $doctor['end_time']);
$duration = $doctor['slot_duration_minutes'];
$interval = new DateInterval("PT{$duration}M");
$slots = [];
$current = clone $start;
while ($current < $end) {
    $slots[] = $current->format('Y-m-d H:i:s');
    $current->add($interval);
}

// جلب المواعيد المحجوزة في ذلك اليوم
$stmt = $pdo->prepare("
    SELECT appointment_time FROM appointments 
    WHERE doctor_id = ? AND DATE(appointment_time) = ? AND status = 'booked'
");
$stmt->execute([$doctor_id, $date]);
$booked = $stmt->fetchAll(PDO::FETCH_COLUMN);
$bookedTimes = array_map(function($t) { return substr($t, 0, 19); }, $booked);

$available = array_diff($slots, $bookedTimes);
echo json_encode(array_values($available));
?>