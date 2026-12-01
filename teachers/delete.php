<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$teacher_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = filter_input(INPUT_POST, 'teacher_id', FILTER_VALIDATE_INT);
}

if (!$teacher_id) {
    die("Invalid Teacher ID.");
}

$success = false;
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    try {
        $conn->begin_transaction();

        $query = mysqli_prepare($conn, "SELECT user_id FROM teachers WHERE id = ?");
        mysqli_stmt_bind_param($query, "i", $teacher_id);
        mysqli_stmt_execute($query);
        $teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
        mysqli_stmt_close($query);

        if (!$teacher) {
            throw new Exception("Teacher not found.");
        }

        $user_id = $teacher['user_id'];

        $delete_teacher = mysqli_prepare($conn, "DELETE FROM teachers WHERE id = ?");
        mysqli_stmt_bind_param($delete_teacher, "i", $teacher_id);
        mysqli_stmt_execute($delete_teacher);
        mysqli_stmt_close($delete_teacher);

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

$page_title = "AcademyHub - Delete Teacher";
$topbar_title = "Delete Teacher";
$topbar_subtitle = "Confirm faculty account removal";
$base_path = "../";
$active_nav = "teachers";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success) { ?>
            <div class="delete-success-message">Teacher deleted successfully!</div>
            <a href="view.php" class="back-button">Back to Teacher Management</a>
        <?php } else { ?>
            <h2 class="form-title">Delete Teacher</h2>
            <?php if ($error !== ""): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <p>Are you sure you want to delete this teacher?</p>

            <form method="POST" action="" class="form-actions">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="teacher_id" value="<?php echo htmlspecialchars((string) $teacher_id); ?>">
                <button type="submit" name="confirm_delete" class="confirm-delete-button">Yes, Delete Teacher</button>
                <a href="view.php" class="cancel-button">Cancel</a>
            </form>
        <?php } ?>
    </div>

<?php require_once "../includes/footer.php"; ?>
