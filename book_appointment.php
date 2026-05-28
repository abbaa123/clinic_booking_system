<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$doctor_id = $_POST['doctor_id'];
$date = $_POST['date']; // YYYY-MM-DD
$patient_id = $_SESSION['user_id'];

try {
    // التحقق من أن التاريخ ليس ماضياً
    if (strtotime($date) < strtotime(date('Y-m-d'))) {
        echo json_encode(['success' => false, 'message' => 'لا يمكن حجز موعد في تاريخ مضى']);
        exit;
    }

    // التحقق من أن المريض لم يحجز لهذا الطبيب في نفس اليوم (موعد نشط)
    $stmt = $pdo->prepare("
        SELECT id FROM appointments 
        WHERE doctor_id = ? AND patient_id = ? AND DATE(appointment_time) = ? AND status IN ('waiting', 'booked')
    ");
    $stmt->execute([$doctor_id, $patient_id, $date]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'لديك بالفعل حجز نشط لهذا الطبيب في هذا اليوم']);
        exit;
    }

    // جلب أكبر رقم دور (queue_number) لهذا الطبيب في نفس اليوم
    $stmt = $pdo->prepare("
        SELECT COALESCE(MAX(queue_number), 0) as max_queue 
        FROM appointments 
        WHERE doctor_id = ? AND DATE(appointment_time) = ? AND status != 'cancelled'
    ");
    $stmt->execute([$doctor_id, $date]);
    $max = $stmt->fetch();
    $new_queue = $max['max_queue'] + 1;

    // إدراج الحجز مع وقت ثابت 00:00:00
    $appointment_datetime = $date . ' 00:00:00';
    $stmt = $pdo->prepare("
        INSERT INTO appointments (doctor_id, patient_id, appointment_time, queue_number, status) 
        VALUES (?, ?, ?, ?, 'waiting')
    ");
    $stmt->execute([$doctor_id, $patient_id, $appointment_datetime, $new_queue]);

    // (اختياري) إرسال بريد تأكيد - يمكن إضافة الكود هنا إذا رغبت
    echo json_encode(['success' => true, 'message' => "تم الحجز بنجاح. رقم دورك: $new_queue"]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
}
?>