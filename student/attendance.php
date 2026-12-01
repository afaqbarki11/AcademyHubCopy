
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];

$attendance_query = mysqli_prepare($conn, "
    SELECT
        attendance.id,
        classes.class_name,
        attendance.attendance_date,
        attendance.status,
        attendance.remarks
    FROM attendance
    INNER JOIN students ON attendance.student_id = students.id
    INNER JOIN classes ON attendance.class_id = classes.id
    WHERE students.user_id = ?
    ORDER BY attendance.attendance_date DESC, attendance.id DESC
");

mysqli_stmt_bind_param($attendance_query, "i", $user_id);
mysqli_stmt_execute($attendance_query);

$result = mysqli_stmt_get_result($attendance_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - My Attendance</title>

    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">My Attendance Records</h2>

    <div class="table-wrapper">

        <table class="student-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Class</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <tr>
                            <td><?php echo $row['id']; ?></td>

                            <td>
                                <?php echo htmlspecialchars($row['class_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['attendance_date']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['status']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['remarks'] ?? ''); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No attendance records found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <br>

    <a href="dashboard.php" class="back-button">Back to Dashboard</a>

</div>

</body>
</html>
