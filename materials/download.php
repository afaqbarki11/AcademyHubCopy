<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['role']) || !in_array($_SESSION['role'], ['student', 'teacher'], true)) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/class_materials.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$material_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$material_id || $material_id < 1) {
    http_response_code(404);
    exit('Material not found.');
}

$user_id = (int) $_SESSION['user_id'];
if ($_SESSION['role'] === 'student') {
    $material_query = mysqli_prepare($conn, "
        SELECT class_materials.class_id, class_materials.category, class_materials.original_file_name,
            class_materials.stored_file_name, class_materials.file_size
        FROM class_materials
        WHERE class_materials.id = ?
        AND EXISTS (
            SELECT 1
            FROM students
            INNER JOIN enrollments ON enrollments.student_id = students.id
            WHERE students.user_id = ?
            AND enrollments.class_id = class_materials.class_id
            AND enrollments.status = 'Active'
        )
    ");
} else {
    $material_query = mysqli_prepare($conn, "
        SELECT class_materials.class_id, class_materials.category, class_materials.original_file_name,
            class_materials.stored_file_name, class_materials.file_size
        FROM class_materials
        INNER JOIN teachers ON teachers.id = class_materials.teacher_id
        WHERE class_materials.id = ?
        AND teachers.user_id = ?
    ");
}
mysqli_stmt_bind_param($material_query, "ii", $material_id, $user_id);
mysqli_stmt_execute($material_query);
$material = mysqli_fetch_assoc(mysqli_stmt_get_result($material_query));
mysqli_stmt_close($material_query);

if (!$material || !class_materials_stored_name_is_valid($material['stored_file_name'])) {
    http_response_code(404);
    exit('Material not found.');
}

if ($_SESSION['role'] === 'student' && $material['category'] === 'assignment') {
    $read_stmt = mysqli_prepare($conn, "
        INSERT INTO class_material_reads (user_id, material_id)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE
            read_at = COALESCE(class_material_reads.read_at, CURRENT_TIMESTAMP)
    ");
    mysqli_stmt_bind_param($read_stmt, "ii", $user_id, $material_id);
    mysqli_stmt_execute($read_stmt);
    mysqli_stmt_close($read_stmt);
}

$file_path = class_materials_storage_directory() . DIRECTORY_SEPARATOR . $material['stored_file_name'];
if (!is_file($file_path) || !is_readable($file_path)) {
    error_log("Class material file is missing or unreadable: " . $material['stored_file_name']);
    http_response_code(404);
    exit('The file is no longer available.');
}

$download_name = str_replace(["\r", "\n", '"', '\\'], '_', $material['original_file_name']);
$ascii_download_name = preg_replace('/[^A-Za-z0-9._-]/', '_', $download_name);
if ($ascii_download_name === '') {
    $ascii_download_name = 'class-material';
}

header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($file_path));
header('Content-Disposition: attachment; filename="' . $ascii_download_name . '"; filename*=UTF-8\'\'' . rawurlencode($download_name));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($file_path);
exit();
