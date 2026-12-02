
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
        sections.section_name,
        attendance.attendance_date,
        attendance.status,
        attendance.remarks
    FROM attendance
    INNER JOIN students ON attendance.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON attendance.class_id = classes.id
    LEFT JOIN enrollments
        ON enrollments.student_id = attendance.student_id
        AND enrollments.class_id = attendance.class_id
    LEFT JOIN sections ON enrollments.section_id = sections.id
    ORDER BY attendance.attendance_date DESC, attendance.id DESC
");

$attendance_error = false;
if (!$attendance_query) {
    $attendance_error = true;
    error_log("Attendance records query failed: " . mysqli_error($conn));
}
$page_title = "AcademyHub - Attendance Records";
$topbar_title = "Attendance Records";
$topbar_subtitle = "Review and edit marked student attendance";
$base_path = "../";
$active_nav = "attendance_view";

require_once "../includes/header.php";
?>

<div class="student-container">
    <div class="page-actions">
        <h2 style="margin: 0;">Attendance Records</h2>
        <div class="page-actions-group">
            <a href="mark.php" class="add-button">+ Mark Attendance</a>
            <a href="report.php" class="back-button">View Report</a>
            <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="student-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student Code</th>
                    <th>Student Name</th>
                    <th>Class</th>
                    <th>Section</th>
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
                            <td><?php echo htmlspecialchars($row['section_name'] ?? ''); ?></td>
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
                        <td colspan="9">
                            <?php echo $attendance_error ? 'Attendance records are temporarily unavailable.' : 'No attendance records found.'; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
