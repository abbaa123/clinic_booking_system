<?php
require_once 'config.php';
require_once 'PhpSpreadsheet/vendor/autoload.php'; // إذا استخدمت Composer، أو المسار اليدوي

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'doctor')) {
    die('غير مصرح');
}

// جلب الحجوزات (للمسؤول: كل الحجوزات، للطبيب: حجوزاته فقط)
if ($_SESSION['role'] === 'admin') {
    $stmt = $pdo->query("
        SELECT a.id, u.full_name as patient_name, doc.full_name as doctor_name, a.appointment_time, a.status
        FROM appointments a
        JOIN users u ON a.patient_id = u.id
        JOIN doctors d ON a.doctor_id = d.id
        JOIN users doc ON d.user_id = doc.id
        ORDER BY a.appointment_time DESC
    ");
} else {
    // طبيب
    $stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $doc = $stmt->fetch();
    if (!$doc) die('خطأ');
    $doctor_id = $doc['id'];
    $stmt = $pdo->prepare("
        SELECT a.id, u.full_name as patient_name, a.appointment_time, a.status
        FROM appointments a
        JOIN users u ON a.patient_id = u.id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_time DESC
    ");
    $stmt->execute([$doctor_id]);
}
$appointments = $stmt->fetchAll();

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setCellValue('A1', 'ID');
$sheet->setCellValue('B1', 'اسم المريض');
$sheet->setCellValue('C1', 'اسم الطبيب');
$sheet->setCellValue('D1', 'موعد الحجز');
$sheet->setCellValue('E1', 'الحالة');

$row = 2;
foreach ($appointments as $app) {
    $sheet->setCellValue('A'.$row, $app['id']);
    $sheet->setCellValue('B'.$row, $app['patient_name']);
    $sheet->setCellValue('C'.$row, $_SESSION['role'] === 'admin' ? $app['doctor_name'] : '');
    $sheet->setCellValue('D'.$row, $app['appointment_time']);
    $sheet->setCellValue('E'.$row, $app['status']);
    $row++;
}

$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="appointments.xlsx"');
$writer->save('php://output');
exit;
?>