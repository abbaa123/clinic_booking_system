<?php
require_once 'config.php';

// التحقق من أن المستخدم مسجل الدخول ودوره admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.html');
    exit;
}

// جلب الإحصائيات
$total_patients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn();
$total_doctors = $pdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
$total_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'booked'")->fetchColumn();

$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE DATE(appointment_time) = ? AND status = 'booked'");
$stmt->execute([$today]);
$today_appointments = $stmt->fetchColumn();

// إحصائيات شهرية للرسم البياني
$monthly = $pdo->query("
    SELECT DATE_FORMAT(appointment_time, '%Y-%m') as month, COUNT(*) as count
    FROM appointments
    WHERE status = 'booked' AND appointment_time >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY month
    ORDER BY month ASC
")->fetchAll();

$labels = [];
$counts = [];
foreach ($monthly as $row) {
    $labels[] = $row['month'];
    $counts[] = $row['count'];
}

// جلب أحدث 5 حجوزات
$recent = $pdo->query("
    SELECT a.appointment_time, u.full_name as patient_name, doc.full_name as doctor_name
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users doc ON d.user_id = doc.id
    ORDER BY a.created_at DESC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة تحكم المسؤول - نظام حجز العيادات</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        .stat-card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #0284c7;
        }
        canvas {
            max-width: 100%;
            height: auto;
            background: white;
            border-radius: 24px;
            padding: 15px;
            margin: 20px 0;
        }
        .recent-list {
            background: white;
            border-radius: 24px;
            padding: 20px;
            margin-top: 20px;
        }
        .recent-item {
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 0;
        }
        .btn-admin {
            display: inline-block;
            background: #0284c7;
            color: white;
            padding: 10px 20px;
            border-radius: 40px;
            text-decoration: none;
            margin-left: 10px;
        }
        .btn-green {
            background: #10b981;
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <header class="dashboard-header">
        <h1>👑 لوحة تحكم المسؤول</h1>
        <div>
            <a href="add_doctor.php" class="btn-admin btn-green">👨‍⚕️ إدارة الأطباء</a>
            <a href="logout.php" class="logout-btn">تسجيل خروج</a>
        </div>
    </header>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_patients; ?></div>
            <div>👥 إجمالي المرضى</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_doctors; ?></div>
            <div>👨‍⚕️ إجمالي الأطباء</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $total_appointments; ?></div>
            <div>📅 الحجوزات النشطة</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $today_appointments; ?></div>
            <div>✅ حجوزات اليوم</div>
        </div>
    </div>

    <h2>📊 إحصائيات الحجوزات الشهرية</h2>
    <canvas id="appointmentsChart" width="800" height="400"></canvas>

    <div class="recent-list">
        <h2>🕒 أحدث الحجوزات</h2>
        <?php if (count($recent) > 0): ?>
            <?php foreach ($recent as $r): ?>
                <div class="recent-item">
                    <strong><?php echo htmlspecialchars($r['patient_name']); ?></strong> -
                    مع د. <?php echo htmlspecialchars($r['doctor_name']); ?>
                    في <?php echo date('Y-m-d H:i', strtotime($r['appointment_time'])); ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>لا توجد حجوزات حالياً.</p>
        <?php endif; ?>
    </div>

    <div style="margin-top: 20px; text-align: center;">
        <a href="export_appointments.php" class="btn-admin btn-green">📊 تصدير Excel (كل الحجوزات)</a>
        <a href="export_appointments_pdf.php" class="btn-admin" style="background:#ef4444;">📄 تصدير PDF</a>
    </div>
</div>

<script>
    const ctx = document.getElementById('appointmentsChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($labels); ?>,
            datasets: [{
                label: 'عدد الحجوزات',
                data: <?php echo json_encode($counts); ?>,
                borderColor: '#0284c7',
                backgroundColor: 'rgba(2,132,199,0.1)',
                tension: 0.2,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' }
            }
        }
    });
</script>
</body>
</html>