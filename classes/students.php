<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

$class_id = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
if (!$class_id || $class_id < 1) {
    header("Location: view.php");
    exit();
}

$class_query = mysqli_prepare($conn, "
    SELECT class_name
    FROM classes
    WHERE id = ?
");
mysqli_stmt_bind_param($class_query, "i", $class_id);
mysqli_stmt_execute($class_query);
$class = mysqli_fetch_assoc(mysqli_stmt_get_result($class_query));
mysqli_stmt_close($class_query);

if (!$class) {
    header("Location: view.php");
    exit();
}

$students_query = mysqli_prepare($conn, "
    SELECT
        students.student_code,
        users.name AS student_name,
        users.email,
        sections.section_name,
        enrollments.enrollment_date,
        enrollments.status
    FROM enrollments
    INNER JOIN sections ON enrollments.section_id = sections.id
    INNER JOIN students ON enrollments.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    WHERE enrollments.class_id = ?
    ORDER BY sections.section_name ASC, users.name ASC
");
mysqli_stmt_bind_param($students_query, "i", $class_id);
mysqli_stmt_execute($students_query);
$students = mysqli_stmt_get_result($students_query);

$class_label = $class['class_name'];
$page_title = "AcademyHub - Class Students";
$topbar_title = "Class Students";
$topbar_subtitle = "Students enrolled in class " . $class_label;
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Class: <?php echo htmlspecialchars($class_label); ?> Students</h2>
            <a href="view.php" class="back-button">Back to Classes</a>
        </div>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>Section</th>
                        <th>Student Code</th>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Enrollment Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($students) > 0): ?>
                        <?php while ($student = mysqli_fetch_assoc($students)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['section_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                                <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['enrollment_date']); ?></td>
                                <td><?php echo htmlspecialchars($student['status']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No students are enrolled in this class.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
