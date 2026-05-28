<?php
require_once 'config.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) exit(json_encode([]));

$stmt = $pdo->query("
    SELECT d.id, u.full_name, d.specialization, 
           COALESCE(AVG(r.rating), 0) as avg_rating, 
           COUNT(r.id) as reviews_count
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    LEFT JOIN reviews r ON d.id = r.doctor_id
    WHERE u.is_active = 1
    GROUP BY d.id
");
$doctors = $stmt->fetchAll();
echo json_encode($doctors);
?>