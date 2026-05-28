<?php
require_once 'config.php';

$admin_password = 'admin123';
$auth_error = '';
$is_admin = false;

if (isset($_POST['admin_key'])) {
    if ($_POST['admin_key'] === $admin_password) {
        $_SESSION['doctor_admin'] = true;
        $is_admin = true;
    } else {
        $auth_error = 'كلمة مرور المسؤول غير صحيحة';
    }
} elseif (isset($_SESSION['doctor_admin']) && $_SESSION['doctor_admin'] === true) {
    $is_admin = true;
}

if (!$is_admin) {
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head><meta charset="UTF-8"><title>دخول المسؤول</title><link href="https://fonts.googleapis.com/css2?family=Cairo&display=swap" rel="stylesheet"><style>body{font-family:Cairo;background:#f0f9ff;display:flex;justify-content:center;align-items:center;height:100vh;}.box{background:white;padding:30px;border-radius:32px;width:350px;text-align:center;}</style></head>
    <body><div class="box"><h2>🔐 دخول المسؤول</h2><?php if($auth_error) echo "<p style='color:red'>$auth_error</p>"; ?><form method="post"><input type="password" name="admin_key" placeholder="كلمة مرور المسؤول" style="width:100%;padding:10px;margin:10px 0;border-radius:20px;" required><button type="submit" style="background:#0284c7;color:white;padding:10px;border:none;border-radius:40px;width:100%;">دخول</button></form></div></body></html>
    <?php
    exit;
}

$message = '';
$error = '';
$edit_mode = false;
$edit_data = null;

if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("
        SELECT u.id as user_id, u.full_name, u.email, u.phone,
               d.id as doctor_id, d.specialization, d.bio, d.consultation_fee,
               d.start_time, d.end_time, d.slot_duration_minutes, d.days_of_week
        FROM users u
        JOIN doctors d ON u.id = d.user_id
        WHERE d.id = ?
    ");
    $stmt->execute([$edit_id]);
    $edit_data = $stmt->fetch();
    if ($edit_data) {
        $edit_mode = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $specialization = trim($_POST['specialization']);
    $bio = trim($_POST['bio']);
    $consultation_fee = floatval($_POST['consultation_fee']);
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $slot_duration = intval($_POST['slot_duration']);
    $days = isset($_POST['days_of_week']) ? implode(',', $_POST['days_of_week']) : '1,2,3,4,5';
    
    try {
        if ($action === 'add') {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = "البريد الإلكتروني موجود بالفعل.";
            } else {
                $pdo->beginTransaction();
                $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'doctor')");
                $stmt->execute([$full_name, $email, $phone, $hash]);
                $user_id = $pdo->lastInsertId();
                $stmt2 = $pdo->prepare("INSERT INTO doctors (user_id, specialization, bio, consultation_fee, start_time, end_time, slot_duration_minutes, days_of_week) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt2->execute([$user_id, $specialization, $bio, $consultation_fee, $start_time, $end_time, $slot_duration, $days]);
                $pdo->commit();
                $message = "✅ تم إضافة الطبيب بنجاح!<br>البريد: $email <br>كلمة المرور: {$_POST['password']}";
            }
        } elseif ($action === 'update' && isset($_POST['doctor_id'])) {
            $doctor_id = intval($_POST['doctor_id']);
            $user_id = intval($_POST['user_id']);
            $pdo->beginTransaction();
            $stmt_u = $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=? WHERE id=?");
            $stmt_u->execute([$full_name, $email, $phone, $user_id]);
            $stmt_d = $pdo->prepare("UPDATE doctors SET specialization=?, bio=?, consultation_fee=?, start_time=?, end_time=?, slot_duration_minutes=?, days_of_week=? WHERE id=?");
            $stmt_d->execute([$specialization, $bio, $consultation_fee, $start_time, $end_time, $slot_duration, $days, $doctor_id]);
            if (!empty($_POST['new_password'])) {
                $new_hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$new_hash, $user_id]);
                $message = "✅ تم تحديث البيانات وتغيير كلمة المرور.";
            } else {
                $message = "✅ تم تحديث بيانات الطبيب بنجاح.";
            }
            $pdo->commit();
            $edit_mode = false;
        }
    } catch (PDOException $e) {
        $error = "خطأ: " . $e->getMessage();
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}

if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("SELECT user_id FROM doctors WHERE id = ?");
    $stmt->execute([$del_id]);
    $user = $stmt->fetch();
    if ($user) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user['user_id']]);
        header("Location: add_doctor.php?msg=deleted");
        exit;
    }
}

$doctors_list = $pdo->query("
    SELECT d.id as doctor_id, u.full_name, u.email, u.phone, d.specialization, d.consultation_fee
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    ORDER BY u.full_name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة الأطباء - نظام حجز العيادات</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; font-family: 'Cairo', sans-serif; }
        body { background: #f0f9ff; padding: 20px; direction: rtl; }
        .container { max-width: 1100px; margin: auto; background: white; border-radius: 32px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        h1, h2 { color: #0f172a; margin-bottom: 20px; text-align: center; }
        .form-box { background: #f8fafc; padding: 20px; border-radius: 24px; margin-bottom: 30px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .form-group { margin-bottom: 15px; }
        label { font-weight: 600; display: block; margin-bottom: 5px; }
        input, textarea, select { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 16px; }
        .full-width { grid-column: span 2; }
        button { background: #0284c7; color: white; border: none; padding: 12px; border-radius: 40px; font-size: 1rem; cursor: pointer; width: 100%; margin-top: 10px; }
        .btn-danger { background: #ef4444; }
        .message { padding: 12px; border-radius: 20px; margin-bottom: 20px; }
        .success { background: #dcfce7; color: #166534; }
        .error { background: #fee2e2; color: #991b1b; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #e2e8f0; padding: 12px; text-align: center; }
        th { background: #e0f2fe; }
        .actions a { text-decoration: none; padding: 5px 12px; border-radius: 20px; margin: 0 3px; display: inline-block; }
        .edit-btn { background: #f59e0b; color: white; }
        .delete-btn { background: #ef4444; color: white; }
        .small-note { font-size: 0.8rem; color: gray; text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
<div class="container">
    <h1>👨‍⚕️ إدارة الأطباء (إضافة / تعديل / حذف)</h1>
    <?php if ($message): ?><div class="message success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="message error"><?php echo $error; ?></div><?php endif; ?>
    
    <div class="form-box">
        <h2><?php echo $edit_mode ? '✏️ تعديل بيانات الطبيب' : '➕ إضافة طبيب جديد'; ?></h2>
        <form method="post">
            <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update' : 'add'; ?>">
            <?php if ($edit_mode): ?>
                <input type="hidden" name="doctor_id" value="<?php echo $edit_data['doctor_id']; ?>">
                <input type="hidden" name="user_id" value="<?php echo $edit_data['user_id']; ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group"><label>الاسم الكامل</label><input type="text" name="full_name" value="<?php echo $edit_mode ? htmlspecialchars($edit_data['full_name']) : ''; ?>" required></div>
                <div class="form-group"><label>البريد الإلكتروني</label><input type="email" name="email" value="<?php echo $edit_mode ? htmlspecialchars($edit_data['email']) : ''; ?>" required></div>
                <div class="form-group"><label>رقم الهاتف</label><input type="text" name="phone" value="<?php echo $edit_mode ? htmlspecialchars($edit_data['phone']) : ''; ?>"></div>
                <div class="form-group"><label>التخصص</label><input type="text" name="specialization" value="<?php echo $edit_mode ? htmlspecialchars($edit_data['specialization']) : ''; ?>" required></div>
                <div class="form-group full-width"><label>نبذة تعريفية (اختياري)</label><textarea name="bio" rows="3"><?php echo $edit_mode ? htmlspecialchars($edit_data['bio']) : ''; ?></textarea></div>
                <div class="form-group"><label>رسوم الكشف (₪)</label><input type="number" step="0.01" name="consultation_fee" value="<?php echo $edit_mode ? $edit_data['consultation_fee'] : '0'; ?>"></div>
                <div class="form-group"><label>بداية الدوام</label><input type="time" name="start_time" value="<?php echo $edit_mode ? $edit_data['start_time'] : '09:00'; ?>" required></div>
                <div class="form-group"><label>نهاية الدوام</label><input type="time" name="end_time" value="<?php echo $edit_mode ? $edit_data['end_time'] : '17:00'; ?>" required></div>
                <div class="form-group"><label>مدة الموعد (دقائق)</label><input type="number" name="slot_duration" value="<?php echo $edit_mode ? $edit_data['slot_duration_minutes'] : '30'; ?>" required></div>
                <div class="form-group full-width">
                    <label>أيام العمل</label>
                    <?php
                    $selected_days = $edit_mode ? explode(',', $edit_data['days_of_week']) : ['1','2','3','4','5'];
                    $days_names = [1=>'الإثنين',2=>'الثلاثاء',3=>'الأربعاء',4=>'الخميس',5=>'الجمعة',6=>'السبت',7=>'الأحد'];
                    foreach ($days_names as $num=>$name): 
                        $checked = in_array($num, $selected_days) ? 'checked' : '';
                    ?>
                        <label style="display:inline-block; margin-left:15px;"><input type="checkbox" name="days_of_week[]" value="<?php echo $num; ?>" <?php echo $checked; ?>> <?php echo $name; ?></label>
                    <?php endforeach; ?>
                </div>
                <?php if (!$edit_mode): ?>
                    <div class="form-group"><label>كلمة المرور</label><input type="text" name="password" value="123456" required></div>
                <?php else: ?>
                    <div class="form-group"><label>كلمة مرور جديدة (اتركه فارغاً إن لم ترد التغيير)</label><input type="text" name="new_password" placeholder="اختياري"></div>
                <?php endif; ?>
            </div>
            <button type="submit"><?php echo $edit_mode ? '💾 تحديث البيانات' : '➕ إضافة الطبيب'; ?></button>
            <?php if ($edit_mode): ?>
                <button type="button" onclick="window.location.href='add_doctor.php'" class="btn-danger" style="margin-top:5px;">❌ إلغاء التعديل</button>
            <?php endif; ?>
        </form>
    </div>
    
    <h2>📋 قائمة الأطباء المسجلين</h2>
    <?php if (count($doctors_list) > 0): ?>
    <table>
        <thead><tr><th>#</th><th>الاسم</th><th>البريد الإلكتروني</th><th>التخصص</th><th>الرسوم</th><th>إجراءات</th></tr></thead>
        <tbody>
        <?php foreach ($doctors_list as $i => $doc): ?>
            <tr>
                <td><?php echo $i+1; ?></td>
                <td><?php echo htmlspecialchars($doc['full_name']); ?></td>
                <td><?php echo htmlspecialchars($doc['email']); ?></td>
                <td><?php echo htmlspecialchars($doc['specialization']); ?></td>
                <td><?php echo $doc['consultation_fee']; ?> ₪</td>
                <td class="actions">
                    <a href="?edit=<?php echo $doc['doctor_id']; ?>" class="edit-btn">✏️ تعديل</a>
                    <a href="?delete=<?php echo $doc['doctor_id']; ?>" class="delete-btn" onclick="return confirm('هل أنت متأكد من حذف هذا الطبيب؟');">🗑️ حذف</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p style="text-align:center">لا يوجد أطباء مسجلون بعد. قم بإضافة طبيب باستخدام النموذج أعلاه.</p>
    <?php endif; ?>
    <div class="small-note">
        🔐 كلمة مرور المسؤول: <strong>admin123</strong> (يمكنك تغييرها داخل الملف).<br>
        📌 لا يتم رفع صور – تم إلغاء خاصية الصورة بناءً على طلبك.
    </div>
</div>
</body>
</html>