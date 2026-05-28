<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $birth_date = $_POST['birth_date'] ?? null;
    $password = $_POST['password'];
    
    // التحقق من وجود البريد
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'البريد الإلكتروني مستخدم بالفعل']);
        exit;
    }
    
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, birth_date, password_hash, role) VALUES (?, ?, ?, ?, ?, 'patient')");
    if ($stmt->execute([$name, $email, $phone, $birth_date, $hash])) {
        echo json_encode(['success' => true, 'message' => 'تم إنشاء الحساب بنجاح. يمكنك تسجيل الدخول الآن.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ، حاول مرة أخرى']);
    }
    exit;
}
?>