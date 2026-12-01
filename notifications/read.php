<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['role']) || !in_array($_SESSION['role'], ['student', 'teacher'], true)) {
    http_response_code(403);
    exit('Access denied.');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

require_once __DIR__ . '/../config/db_connect.php';

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];
$stmt = mysqli_prepare($conn, "
    INSERT IGNORE INTO announcement_reads (user_id, announcement_id)
    SELECT ?, id
    FROM announcements
    WHERE target_role IN ('all', ?)
");
mysqli_stmt_bind_param($stmt, 'is', $user_id, $role);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: ../dashboard.php');
exit();
