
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
$page_title = "AcademyHub - My Attendance";
$topbar_title = "My Attendance";
$topbar_subtitle = "Detailed attendance history across your classes";
$base_path = "../";
$active_nav = "attendance";

require_once "../includes/header.php";
?>

<div class="student-container">
    <div class="page-actions">
        <h2 style="margin: 0;">My Attendance Records</h2>
        <a href="dashboard.php" class="back-button">Back to Dashboard</a>
    </div>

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
                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['attendance_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td><?php echo htmlspecialchars($row['remarks'] ?? ''); ?></td>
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
</div>

<?php require_once "../includes/footer.php"; ?>
