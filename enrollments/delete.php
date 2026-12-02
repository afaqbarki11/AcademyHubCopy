<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$enrollment_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enrollment_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$enrollment_id) {
    header("Location: view.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del_stmt = mysqli_prepare($conn, "DELETE FROM enrollments WHERE id = ?");
    mysqli_stmt_bind_param($del_stmt, "i", $enrollment_id);
    mysqli_stmt_execute($del_stmt);
    mysqli_stmt_close($del_stmt);

    header("Location: view.php?deleted=1");
    exit();
}

$check_stmt = mysqli_prepare($conn, "
    SELECT enrollments.id, users.name AS student_name, students.student_code, classes.class_name, sections.section_name
    FROM enrollments
    INNER JOIN students ON enrollments.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON enrollments.class_id = classes.id
    INNER JOIN sections ON enrollments.section_id = sections.id
    WHERE enrollments.id = ?
");
mysqli_stmt_bind_param($check_stmt, "i", $enrollment_id);
mysqli_stmt_execute($check_stmt);
$enrollment = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt));
mysqli_stmt_close($check_stmt);

if (!$enrollment) {
    header("Location: view.php");
    exit();
}

$page_title = "AcademyHub - Remove Enrollment";
$topbar_title = "Remove Enrollment";
$topbar_subtitle = "Confirm removing student from class";
$base_path = "../";
$active_nav = "enrollments";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <h2 class="form-title">Remove Enrollment</h2>
        <p>
            Are you sure you want to remove
            <strong><?php echo htmlspecialchars($enrollment['student_name'] . ' (' . $enrollment['student_code'] . ')'); ?></strong>
            from <strong><?php echo htmlspecialchars($enrollment['class_name'] . ' - ' . $enrollment['section_name']); ?></strong>?
        </p>

        <form method="POST" class="form-actions">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="id" value="<?php echo (int) $enrollment['id']; ?>">
            <button type="submit" class="confirm-delete-button">Yes, Remove</button>
            <a href="view.php" class="cancel-button">Cancel</a>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
