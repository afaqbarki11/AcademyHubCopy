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
    INSERT INTO announcement_reads (user_id, announcement_id, notification_read_at)
    SELECT ?, id, CURRENT_TIMESTAMP
    FROM announcements
    WHERE target_role IN ('all', ?)
    AND teacher_deleted_at IS NULL
    AND (
        target_class_id IS NULL
        OR EXISTS (
            SELECT 1
            FROM enrollments
            INNER JOIN students ON enrollments.student_id = students.id
            WHERE students.user_id = ?
            AND enrollments.class_id = announcements.target_class_id
            AND enrollments.status = 'Active'
        )
    )
    ON DUPLICATE KEY UPDATE
        notification_read_at = COALESCE(announcement_reads.notification_read_at, CURRENT_TIMESTAMP)
");
mysqli_stmt_bind_param($stmt, 'isi', $user_id, $role, $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($role === 'student') {
    $material_stmt = mysqli_prepare($conn, "
        INSERT INTO class_material_reads (user_id, material_id)
        SELECT ?, class_materials.id
        FROM class_materials
        WHERE class_materials.category = 'assignment'
        AND EXISTS (
            SELECT 1
            FROM students
            INNER JOIN enrollments ON enrollments.student_id = students.id
            WHERE students.user_id = ?
            AND enrollments.class_id = class_materials.class_id
            AND enrollments.status = 'Active'
        )
        ON DUPLICATE KEY UPDATE
            read_at = COALESCE(class_material_reads.read_at, CURRENT_TIMESTAMP)
    ");
    mysqli_stmt_bind_param($material_stmt, 'ii', $user_id, $user_id);
    mysqli_stmt_execute($material_stmt);
    mysqli_stmt_close($material_stmt);
}

header('Location: ../dashboard.php');
exit();
