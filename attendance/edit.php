
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$attendance_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendance_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    $status = $_POST['status'];
    $remarks = trim($_POST['remarks']);

    if (!in_array($status, ['Present', 'Absent', 'Late'], true)) {
        die("Invalid attendance status.");
    }

    $stmt = mysqli_prepare($conn, "
        UPDATE attendance
        SET status = ?, remarks = ?
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($stmt, "ssi", $status, $remarks, $attendance_id);
    mysqli_stmt_execute($stmt);

    header("Location: view.php");
    exit();
}

if (!$attendance_id) {
    header("Location: view.php");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT
        attendance.id,
        users.name,
        students.student_code,
        classes.class_name,
        attendance.attendance_date,
        attendance.status,
        attendance.remarks
    FROM attendance
    INNER JOIN students ON attendance.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON attendance.class_id = classes.id
    WHERE attendance.id = ?
");

mysqli_stmt_bind_param($stmt, "i", $attendance_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$attendance = mysqli_fetch_assoc($result);

if (!$attendance) {
    header("Location: view.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Attendance</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Edit Attendance</h2>

    <form method="POST" class="student-form">
       <?php echo csrf_input(); ?>

        <input type="hidden" name="id"
               value="<?php echo $attendance['id']; ?>">

        <label>Student Name</label>
        <input type="text"
               value="<?php echo htmlspecialchars($attendance['name']); ?>"
               readonly>

        <label>Student Code</label>
        <input type="text"
               value="<?php echo htmlspecialchars($attendance['student_code']); ?>"
               readonly>

        <label>Class</label>
        <input type="text"
               value="<?php echo htmlspecialchars($attendance['class_name']); ?>"
               readonly>

        <label>Attendance Date</label>
        <input type="date"
               value="<?php echo htmlspecialchars($attendance['attendance_date']); ?>"
               readonly>

        <label>Attendance Status</label>
        <select name="status" required>
            <option value="Present" <?php echo $attendance['status'] === 'Present' ? 'selected' : ''; ?>>Present</option>
            <option value="Absent" <?php echo $attendance['status'] === 'Absent' ? 'selected' : ''; ?>>Absent</option>
            <option value="Late" <?php echo $attendance['status'] === 'Late' ? 'selected' : ''; ?>>Late</option>
        </select>

        <label>Remarks</label>
        <textarea name="remarks"><?php echo htmlspecialchars($attendance['remarks'] ?? ''); ?></textarea>

        <button type="submit" class="add-button">Update Attendance</button>

        <a href="view.php" class="cancel-button">Cancel</a>

    </form>

</div>

</body>
</html>
