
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

// Get students from teacher's assigned classes
$student_query = mysqli_prepare($conn, "
    SELECT DISTINCT
        students.id,
        students.student_code,
        users.name,
        users.email,
        classes.class_name
    FROM enrollments
    INNER JOIN students ON enrollments.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON enrollments.class_id = classes.id
    WHERE classes.teacher_id = ?
    AND enrollments.status = 'Active'
    ORDER BY users.name ASC
");

mysqli_stmt_bind_param($student_query, "i", $teacher_id);
mysqli_stmt_execute($student_query);

$students = mysqli_stmt_get_result($student_query);
$page_title = "AcademyHub - My Students";
$topbar_title = "My Students";
$topbar_subtitle = "Active students enrolled in your assigned classes";
$base_path = "../";
$active_nav = "students";

require_once "../includes/header.php";
?>

        <div class="student-container">
            <div class="page-actions">
                <h2 style="margin: 0;">Students in My Classes</h2>
                <a href="dashboard.php" class="back-button">Back to Dashboard</a>
            </div>

            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Code</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Class</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($students) > 0): ?>
                            <?php $count = 1; ?>
                            <?php while ($student = mysqli_fetch_assoc($students)): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">No students found in your assigned classes.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require_once "../includes/footer.php"; ?>
