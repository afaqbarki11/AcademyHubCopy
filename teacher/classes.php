
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];

$teacher_query = mysqli_prepare($conn, "
    SELECT id
    FROM teachers
    WHERE user_id = ?
");
mysqli_stmt_bind_param($teacher_query, "i", $user_id);
mysqli_stmt_execute($teacher_query);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($teacher_query));
mysqli_stmt_close($teacher_query);
$teacher_id = (int) ($teacher['id'] ?? 0);

$class_query = mysqli_prepare($conn, "
    SELECT
        sections.id AS section_id,
        classes.id AS class_id,
        classes.class_name,
        sections.section_name,
        COUNT(DISTINCT CASE
            WHEN enrollments.status = 'Active' THEN enrollments.student_id
        END) AS active_student_count
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    LEFT JOIN enrollments ON enrollments.section_id = sections.id
    WHERE sections.teacher_id = ?
    GROUP BY sections.id, classes.id, classes.class_name, sections.section_name
    ORDER BY classes.class_name ASC, sections.section_name ASC
");
mysqli_stmt_bind_param($class_query, "i", $teacher_id);
mysqli_stmt_execute($class_query);
$classes = mysqli_stmt_get_result($class_query);
$page_title = "AcademyHub - My Classes";
$topbar_title = "My Classes";
$topbar_subtitle = "Classes and sections assigned to you";
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

        <div class="student-container">
            <div class="page-actions">
                <h2 style="margin: 0;">Assigned Classes</h2>
                <a href="dashboard.php" class="back-button">Back to Dashboard</a>
            </div>

            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Class Name</th>
                            <th>Section</th>
                            <th>Active Students</th>
                            <th>Students</th>
                            <th>Materials</th>
                            <th>Announcement</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($classes) > 0): ?>
                            <?php $count = 1; ?>
                            <?php while ($class = mysqli_fetch_assoc($classes)): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                    <td><a href="students.php?section_id=<?php echo (int) $class['section_id']; ?>" class="edit-button"><?php echo htmlspecialchars($class['section_name']); ?></a></td>
                                    <td><?php echo (int) $class['active_student_count']; ?></td>
                                    <td>
                                        <a href="students.php?section_id=<?php echo (int) $class['section_id']; ?>" class="edit-button">View Students</a>
                                    </td>
                                    <td>
                                        <a href="materials.php?class_id=<?php echo (int) $class['class_id']; ?>#upload-material" class="edit-button">Add Material</a>
                                    </td>
                                    <td>
                                        <a href="announcements.php?class_id=<?php echo (int) $class['class_id']; ?>#add-student-announcement" class="add-button">Announce</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">No classes assigned yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require_once "../includes/footer.php"; ?>
