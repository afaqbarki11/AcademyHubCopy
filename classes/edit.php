<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$class_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$class_id) {
    die("Invalid Class ID.");
}

$success = false;
$error = "";

if (isset($_POST['update_class'])) {
    $class_name = trim($_POST['class_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;

    if ($class_name === '') {
        $error = "Class Name is required.";
    } else {
        $update_query = mysqli_prepare($conn, "
            UPDATE classes
            SET
                class_name = ?,
                description = ?,
                start_date = ?,
                end_date = ?
            WHERE id = ?
        ");
        mysqli_stmt_bind_param(
            $update_query,
            "ssssi",
            $class_name,
            $description,
            $start_date,
            $end_date,
            $class_id
        );
        mysqli_stmt_execute($update_query);
        mysqli_stmt_close($update_query);
        $success = true;
    }
}

$query = mysqli_prepare($conn, "SELECT * FROM classes WHERE id = ?");
mysqli_stmt_bind_param($query, "i", $class_id);
mysqli_stmt_execute($query);
$class = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
mysqli_stmt_close($query);

if (!$class) {
    die("Class not found.");
}

$page_title = "AcademyHub - Edit Class";
$topbar_title = "Edit Class";
$topbar_subtitle = "Update class details; manage sections and teachers separately";
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success): ?>
            <div class="success-message">Class updated successfully!</div>
        <?php endif; ?>
        <?php if ($error !== ""): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <h2 class="form-title">Edit Class</h2>

        <form method="POST" action="" class="student-form">
            <?php echo csrf_input(); ?>

            <label for="class_name">Class Name:</label>
            <input type="text" id="class_name" name="class_name" value="<?php echo htmlspecialchars($class['class_name']); ?>" required>

            <label>Description:</label>
            <textarea name="description"><?php echo htmlspecialchars($class['description'] ?? ''); ?></textarea>

            <label>Start Date:</label>
            <input type="date" name="start_date" value="<?php echo htmlspecialchars($class['start_date'] ?? ''); ?>">

            <label>End Date:</label>
            <input type="date" name="end_date" value="<?php echo htmlspecialchars($class['end_date'] ?? ''); ?>">

            <div class="form-actions">
                <button type="submit" name="update_class">Update Class</button>
                <a href="view.php" class="back-button">Back to Classes</a>
            </div>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
