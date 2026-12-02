
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$name = htmlspecialchars($_SESSION['name'] ?? 'Teacher');

// Get teacher ID
$teacher_query = mysqli_prepare($conn, "
    SELECT id
    FROM teachers
    WHERE user_id = ?
");

mysqli_stmt_bind_param($teacher_query, "i", $user_id);
mysqli_stmt_execute($teacher_query);

$teacher_result = mysqli_stmt_get_result($teacher_query);
$teacher = mysqli_fetch_assoc($teacher_result);

$teacher_id = (int) ($teacher['id'] ?? 0);

// Get attendance records for assigned classes
$attendance_query = mysqli_prepare($conn, "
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
    INNER JOIN enrollments
        ON enrollments.student_id = attendance.student_id
        AND enrollments.class_id = attendance.class_id
    INNER JOIN sections ON enrollments.section_id = sections.id
    WHERE sections.teacher_id = ?
    ORDER BY attendance.attendance_date DESC, users.name ASC
");

mysqli_stmt_bind_param($attendance_query, "i", $teacher_id);
mysqli_stmt_execute($attendance_query);

$attendance_records = mysqli_stmt_get_result($attendance_query);
$page_title = "AcademyHub - Class Attendance";
$topbar_title = "Attendance Records";
$topbar_subtitle = "Attendance records for your assigned sections";
$base_path = "../";
$active_nav = "attendance";

require_once "../includes/header.php";
?>

        <div class="student-container">
            <div class="page-actions">
                <h2 style="margin: 0;">My Students' Attendance</h2>
                <a href="dashboard.php" class="back-button">Back to Dashboard</a>
            </div>

            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Code</th>
                            <th>Student Name</th>
                            <th>Class</th>
                            <th>Section</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($attendance_records) > 0): ?>
                            <?php $count = 1; ?>
                            <?php while ($record = mysqli_fetch_assoc($attendance_records)): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><?php echo htmlspecialchars($record['student_code']); ?></td>
                                    <td><?php echo htmlspecialchars($record['name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['section_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['attendance_date']); ?></td>
                                    <td><?php echo htmlspecialchars($record['status']); ?></td>
                                    <td><?php echo htmlspecialchars($record['remarks'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">No attendance records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require_once "../includes/footer.php"; ?>
