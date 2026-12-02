<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$classes_query = mysqli_prepare($conn, "
    SELECT
        classes.class_name,
        sections.section_name,
        classes.start_date,
        classes.end_date,
        enrollments.enrollment_date,
        users.name AS teacher_name
    FROM students
    INNER JOIN enrollments ON enrollments.student_id = students.id
    INNER JOIN classes ON enrollments.class_id = classes.id
    INNER JOIN sections ON enrollments.section_id = sections.id
    LEFT JOIN teachers ON sections.teacher_id = teachers.id
    LEFT JOIN users ON teachers.user_id = users.id
    WHERE students.user_id = ?
    AND enrollments.status = 'Active'
    ORDER BY classes.class_name ASC, sections.section_name ASC
");
mysqli_stmt_bind_param($classes_query, "i", $user_id);
mysqli_stmt_execute($classes_query);
$classes = mysqli_stmt_get_result($classes_query);

$page_title = "AcademyHub - My Classes";
$topbar_title = "My Classes";
$topbar_subtitle = "Classes and sections assigned to you";
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">My Classes and Sections</h2>
            <a href="dashboard.php" class="back-button">Back to Dashboard</a>
        </div>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Section</th>
                        <th>Teacher</th>
                        <th>Enrollment Date</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($classes) > 0): ?>
                        <?php while ($class = mysqli_fetch_assoc($classes)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['section_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['teacher_name'] ?? 'Unassigned'); ?></td>
                                <td><?php echo htmlspecialchars($class['enrollment_date']); ?></td>
                                <td><?php echo htmlspecialchars($class['start_date'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($class['end_date'] ?? ''); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">You are not enrolled in an active class.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
