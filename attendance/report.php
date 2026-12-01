
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$total_query = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Present') AS present_count,
        SUM(status = 'Absent') AS absent_count,
        SUM(status = 'Late') AS late_count
    FROM attendance
");

$total_data = mysqli_fetch_assoc($total_query);

$student_query = mysqli_query($conn, "
    SELECT
        students.student_code,
        users.name,
        COUNT(attendance.id) AS total_days,
        SUM(attendance.status = 'Present') AS present_days,
        SUM(attendance.status = 'Absent') AS absent_days,
        SUM(attendance.status = 'Late') AS late_days
    FROM attendance
    INNER JOIN students ON attendance.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    GROUP BY students.id, students.student_code, users.name
    ORDER BY users.name ASC
");

$attendance_error = !$total_query || !$student_query;
if ($attendance_error) {
    error_log("Attendance report query failed: " . mysqli_error($conn));
}

$total_data = $total_query ? mysqli_fetch_assoc($total_query) : [
    'total' => 0,
    'present_count' => 0,
    'absent_count' => 0,
    'late_count' => 0
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Attendance Report</h2>

    <div class="student-form">

        <h3>Total Records: <?php echo $total_data['total'] ?? 0; ?></h3>

        <p>Present: <?php echo $total_data['present_count'] ?? 0; ?></p>

        <p>Absent: <?php echo $total_data['absent_count'] ?? 0; ?></p>

        <p>Late: <?php echo $total_data['late_count'] ?? 0; ?></p>

    </div>

    <br>

    <h3>Student-wise Attendance</h3>

    <div class="table-wrapper">

        <table class="student-table">

            <thead>
                <tr>
                    <th>Student Code</th>
                    <th>Student Name</th>
                    <th>Total Days</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Late</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!$attendance_error && mysqli_num_rows($student_query) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($student_query)): ?>

                        <tr>
                            <td><?php echo htmlspecialchars($row['student_code']); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo $row['total_days']; ?></td>
                            <td><?php echo $row['present_days'] ?? 0; ?></td>
                            <td><?php echo $row['absent_days'] ?? 0; ?></td>
                            <td><?php echo $row['late_days'] ?? 0; ?></td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">
                            <?php echo $attendance_error ? 'Attendance report is temporarily unavailable.' : 'No attendance records found.'; ?>
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <br>

    <a href="view.php" class="back-button">Back to Attendance Records</a>

</div>

</body>
</html>
