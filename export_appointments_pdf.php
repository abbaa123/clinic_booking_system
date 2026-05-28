<?php
require_once 'config.php';
require_once 'dompdf/autoload.inc.php';

use Dompdf\Dompdf;

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'doctor')) {
    die('غير مصرح');
}

// نفس منطق جلب البيانات أعلاه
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

$html = '<html dir="rtl"><head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans, sans-serif;}</style></head><body>';
$html .= '<h2 style="text-align:center">تقرير الحجوزات</h2>';
$html .= '<table border="1" cellpadding="8" style="width:100%; border-collapse:collapse;">';
$html .= '<thead><tr><th>#</th><th>المريض</th><th>الطبيب</th><th>الموعد</th><th>الحالة</th></tr></thead><tbody>';
foreach ($appointments as $i => $app) {
    $html .= '<tr>';
    $html .= '<td>'.($i+1).'</td>';
    $html .= '<td>'.$app['patient_name'].'</td>';
    $html .= '<td>'.($_SESSION['role'] === 'admin' ? $app['doctor_name'] : 'د. '.$_SESSION['full_name']).'</td>';
    $html .= '<td>'.$app['appointment_time'].'</td>';
    $html .= '<td>'.$app['status'].'</td>';
    $html .= '</tr>';
}
$html .= '</tbody></table></body></html>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("appointments.pdf", array("Attachment" => true));
exit;
?>