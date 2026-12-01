
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$attendance_query = mysqli_query($conn, "
    SELECT
        attendance.id,
        students.student_code,
        users.name,
        classes.class_name,
        attendance.attendance_date,
        attendance.status,
        attendance.remarks
    FROM attendance
    INNER JOIN students ON attendance.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON attendance.class_id = classes.id
    ORDER BY attendance.attendance_date DESC, attendance.id DESC
");

$attendance_error = false;
if (!$attendance_query) {
    $attendance_error = true;
    error_log("Attendance records query failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Records</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Attendance Records</h2>

    <div class="table-wrapper">
        <table class="student-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student Code</th>
                    <th>Student Name</th>
                    <th>Class</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Remarks</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$attendance_error && mysqli_num_rows($attendance_query) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($attendance_query)): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['student_code']); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['attendance_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td><?php echo htmlspecialchars($row['remarks'] ?? ''); ?></td>
                            <td>
                                <a href="edit.php?id=<?php echo $row['id']; ?>" class="edit-button">Edit</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">
                            <?php echo $attendance_error ? 'Attendance records are temporarily unavailable.' : 'No attendance records found.'; ?>
                        </td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <br>

    <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>

</div>

</body>
</html>
