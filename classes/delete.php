<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$class_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$class_id) {
    die("Invalid Class ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delete_query = mysqli_prepare($conn, "DELETE FROM classes WHERE id = ?");
    mysqli_stmt_bind_param($delete_query, "i", $class_id);
    mysqli_stmt_execute($delete_query);
    mysqli_stmt_close($delete_query);

    header("Location: view.php?deleted=1");
    exit();
}

$check_query = mysqli_prepare($conn, "SELECT * FROM classes WHERE id = ?");
mysqli_stmt_bind_param($check_query, "i", $class_id);
mysqli_stmt_execute($check_query);
$class = mysqli_fetch_assoc(mysqli_stmt_get_result($check_query));
mysqli_stmt_close($check_query);

if (!$class) {
    die("Class not found.");
}

$page_title = "AcademyHub - Delete Class";
$topbar_title = "Delete Class";
$topbar_subtitle = "Confirm class removal";
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <h2 class="form-title">Delete Class</h2>
        <p>
            Are you sure you want to delete
            <strong><?php echo htmlspecialchars($class['class_name']); ?></strong>?
        </p>

        <form method="POST" class="form-actions">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="id" value="<?php echo (int) $class['id']; ?>">
            <button type="submit" class="confirm-delete-button">Yes, Delete</button>
            <a href="view.php" class="cancel-button">Cancel</a>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
