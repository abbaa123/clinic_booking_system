<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: index.html');
    exit;
}
$user_name = $_SESSION['full_name'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة المريض - نظام حجز العيادات</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="dashboard-container">
    <header class="dashboard-header">
        <h1>مرحباً <?php echo htmlspecialchars($user_name); ?></h1>
        <div>
            <a href="add_review.php" class="logout-btn" style="background:#10b981; margin-left:10px;">⭐ تقييم الأطباء</a>
            <a href="logout.php" class="logout-btn">تسجيل خروج</a>
        </div>
    </header>
    <div class="dashboard-content">
        <section class="doctors-section">
            <h2>الأطباء المتاحون</h2>
            <div id="doctorsList" class="doctors-grid"></div>
        </section>
        
        <section id="booking-section" style="display:none;">
            <h2>حجز موعد مع: <span id="selectedDoctorName"></span></h2>
            <input type="date" id="appointmentDate" class="date-input" min="<?php echo date('Y-m-d'); ?>">
            <button id="bookBtn" class="btn-primary" style="margin-top:10px;">حجز موعد</button>
            <div id="bookingMessage"></div>
        </section>
        
        <section class="my-appointments">
            <h2>مواعيدي القادمة</h2>
            <div id="myAppointmentsList"></div>
        </section>
    </div>
</div>

<script src="script.js"></script>
<script>
    loadDoctors();
    loadMyAppointments();

    async function loadDoctors() {
        const res = await fetch('get_doctors.php');
        const doctors = await res.json();
        const container = document.getElementById('doctorsList');
        container.innerHTML = doctors.map(doc => `
            <div class="doctor-card">
                <h3>${doc.full_name}</h3>
                <p>${doc.specialization}</p>
                <p>⭐ ${parseFloat(doc.avg_rating).toFixed(1)} (${doc.reviews_count} تقييم)</p>
                <button onclick="selectDoctor(${doc.id}, '${doc.full_name}')">حجز موعد</button>
            </div>
        `).join('');
    }

    let selectedDoctorId = null;
    function selectDoctor(id, name) {
        selectedDoctorId = id;
        document.getElementById('selectedDoctorName').innerText = name;
        document.getElementById('booking-section').style.display = 'block';
    }

    document.getElementById('bookBtn').addEventListener('click', async () => {
        const date = document.getElementById('appointmentDate').value;
        if (!date) {
            alert('يرجى اختيار التاريخ');
            return;
        }
        const msgDiv = document.getElementById('bookingMessage');
        const res = await fetch('book_appointment.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `doctor_id=${selectedDoctorId}&date=${date}`
        });
        const data = await res.json();
        if (data.success) {
            msgDiv.innerHTML = `<div class="message success">${data.message}</div>`;
            loadMyAppointments();
        } else {
            msgDiv.innerHTML = `<div class="message error">${data.message}</div>`;
        }
    });

    async function loadMyAppointments() {
        const res = await fetch('get_my_appointments.php');
        const appointments = await res.json();
        const container = document.getElementById('myAppointmentsList');
        if (appointments.length === 0) {
            container.innerHTML = '<p>لا توجد مواعيد حالية</p>';
            return;
        }
        container.innerHTML = appointments.map(app => `
            <div class="appointment-card">
                <div><strong>الطبيب:</strong> ${app.doctor_name}</div>
                <div><strong>التخصص:</strong> ${app.specialization}</div>
                <div><strong>التاريخ:</strong> ${new Date(app.appointment_time).toLocaleDateString('ar')}</div>
                <div><strong>رقم الدور:</strong> ${app.queue_number}</div>
                <div><strong>الحالة:</strong> ${app.status === 'waiting' ? 'في انتظار الكشف' : 'تم الكشف'}</div>
                <button onclick="cancelAppointment(${app.id})">إلغاء الموعد</button>
            </div>
        `).join('');
    }

    async function cancelAppointment(appId) {
        if (confirm('هل أنت متأكد من إلغاء هذا الموعد؟')) {
            const res = await fetch('cancel_appointment.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `appointment_id=${appId}`
            });
            const data = await res.json();
            alert(data.message);
            if (data.success) loadMyAppointments();
        }
    }
</script>
</body>
</html>