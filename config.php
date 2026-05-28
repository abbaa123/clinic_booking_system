<?php
// config.php - إعدادات الاتصال بقاعدة البيانات
$host = 'localhost';
$dbname = 'clinic_booking';
$username = 'root';     // حسب إعدادات XAMPP
$password = '';         // عادة فارغ في XAMPP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// بدء الجلسة
session_start();
?>