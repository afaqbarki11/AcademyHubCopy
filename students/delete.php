<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$student_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
}

if (!$student_id) {
    die("Invalid Student ID.");
}

$success = false;
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    try {
        $conn->begin_transaction();

        $query = mysqli_prepare($conn, "SELECT user_id FROM students WHERE id = ?");
        mysqli_stmt_bind_param($query, "i", $student_id);
        mysqli_stmt_execute($query);
        $student = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
        mysqli_stmt_close($query);

        if (!$student) {
            throw new Exception("Student not found.");
        }

        $user_id = $student['user_id'];

        $delete_student = mysqli_prepare($conn, "DELETE FROM students WHERE id = ?");
        mysqli_stmt_bind_param($delete_student, "i", $student_id);
        mysqli_stmt_execute($delete_student);
        mysqli_stmt_close($delete_student);

        $delete_user = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($delete_user, "i", $user_id);
        mysqli_stmt_execute($delete_user);
        mysqli_stmt_close($delete_user);

        $conn->commit();
        $success = true;
    } catch (Throwable $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}

$page_title = "AcademyHub - Delete Student";
$topbar_title = "Delete Student";
$topbar_subtitle = "Confirm student account removal";
$base_path = "../";
$active_nav = "students";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success) { ?>
            <div class="delete-success-message">Student deleted successfully!</div>
            <a href="view.php" class="back-button">Back to Student Management</a>
        <?php } else { ?>
            <h2 class="form-title">Delete Student</h2>
            <?php if ($error !== ""): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <p>Are you sure you want to delete this student and all associated records?</p>

            <form method="POST" action="" class="form-actions">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="student_id" value="<?php echo htmlspecialchars((string) $student_id); ?>">
                <button type="submit" name="confirm_delete" class="confirm-delete-button">Yes, Delete Student</button>
                <a href="view.php" class="cancel-button">Cancel</a>
            </form>
        <?php } ?>
    </div>

<?php require_once "../includes/footer.php"; ?>
