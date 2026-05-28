<?php
require_once 'config.php';

// التحقق من أن المستخدم مسجل الدخول ودوره مريض
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: index.html');
    exit;
}

$patient_id = $_SESSION['user_id'];
$message = '';
$error = '';

// التحقق من وجود جدول reviews (إذا لم يكن موجوداً، نعرض رسالة خطأ واضحة)
try {
    $pdo->query("SELECT 1 FROM reviews LIMIT 1");
} catch (PDOException $e) {
    if ($e->getCode() == '42S02') {
        die('خطأ في قاعدة البيانات: جدول التقييمات غير موجود. يرجى تشغيل أمر SQL لإضافة الجدول.');
    } else {
        die('خطأ في قاعدة البيانات: ' . $e->getMessage());
    }
}

// جلب الأطباء الذين حجز معهم المريض سابقاً (حالة مكتملة) ولم يقيمهم بعد
$stmt = $pdo->prepare("
    SELECT DISTINCT d.id, u.full_name, d.specialization
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    LEFT JOIN reviews r ON r.doctor_id = d.id AND r.patient_id = ?
    WHERE a.patient_id = ? AND a.status = 'completed' AND r.id IS NULL
");
$stmt->execute([$patient_id, $patient_id]);
$doctors = $stmt->fetchAll();

// معالجة إرسال التقييم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = intval($_POST['doctor_id']);
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    
    if ($rating < 1 || $rating > 5) {
        $error = 'التقييم يجب أن يكون بين 1 و 5';
    } else {
        // التحقق من عدم وجود تقييم مسبق من نفس المريض لنفس الطبيب
        $check = $pdo->prepare("SELECT id FROM reviews WHERE doctor_id = ? AND patient_id = ?");
        $check->execute([$doctor_id, $patient_id]);
        if ($check->fetch()) {
            $error = 'لقد قمت بتقييم هذا الطبيب بالفعل';
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (doctor_id, patient_id, rating, comment) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$doctor_id, $patient_id, $rating, $comment])) {
                $message = '✅ تم إضافة تقييمك بنجاح. شكراً لك!';
                // تحديث الصفحة لإزالة الطبيب من قائمة الانتظار
                header("Refresh:2; url=add_review.php");
            } else {
                $error = '❌ حدث خطأ أثناء حفظ التقييم، حاول مرة أخرى';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>تقييم الأطباء - نظام حجز العيادات</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .review-form-container { margin-top: 20px; }
        .review-card { margin-bottom: 30px; }
        .star-rating select { width: auto; display: inline-block; margin-right: 10px; }
        .message { padding: 12px; border-radius: 20px; margin-bottom: 20px; }
        .success { background: #dcfce7; color: #166534; }
        .error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <header class="dashboard-header">
        <h1>⭐ تقييم الأطباء</h1>
        <div>
            <a href="dashboard.php" class="logout-btn" style="background:#0284c7; margin-left:10px;">← العودة للوحة</a>
            <a href="logout.php" class="logout-btn">تسجيل خروج</a>
        </div>
    </header>

    <div class="dashboard-content">
        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (count($doctors) == 0): ?>
            <div class="appointment-card">
                <p>📭 لا يوجد أطباء متاحون للتقييم حالياً.</p>
                <p>يمكنك تقييم الأطباء بعد إتمام الموعد (عندما يقوم الطبيب بتغيير حالة الموعد إلى "مكتمل").</p>
            </div>
        <?php else: ?>
            <h2>اختر الطبيب الذي تريد تقييمه</h2>
            <?php foreach ($doctors as $doc): ?>
                <div class="appointment-card review-card">
                    <h3>👨‍⚕️ د. <?php echo htmlspecialchars($doc['full_name']); ?></h3>
                    <p><strong>التخصص:</strong> <?php echo htmlspecialchars($doc['specialization']); ?></p>
                    <form method="post" class="review-form-container">
                        <input type="hidden" name="doctor_id" value="<?php echo $doc['id']; ?>">
                        <div class="form-group">
                            <label>التقييم:</label>
                            <select name="rating" required class="star-rating">
                                <option value="5">🌟🌟🌟🌟🌟 ممتاز</option>
                                <option value="4">🌟🌟🌟🌟 جيد جداً</option>
                                <option value="3">🌟🌟🌟 جيد</option>
                                <option value="2">🌟🌟 مقبول</option>
                                <option value="1">🌟 ضعيف</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>تعليقك (اختياري):</label>
                            <textarea name="comment" rows="3" placeholder="اكتب تجربتك مع الطبيب..." style="width:100%; border-radius:16px; border:1px solid #cbd5e1; padding:10px;"></textarea>
                        </div>
                        <button type="submit" class="btn-primary" style="background:#10b981;">إرسال التقييم</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>