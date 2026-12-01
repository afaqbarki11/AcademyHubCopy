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
    $batch_name = trim($_POST['batch_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $teacher_id = filter_input(INPUT_POST, 'teacher_id', FILTER_VALIDATE_INT);
    $teacher_id = $teacher_id ?: null;

    if ($class_name === '' || $batch_name === '') {
        $error = "Class Name and Batch Name are required.";
    } else {
        $update_query = mysqli_prepare($conn, "
            UPDATE classes
            SET
                class_name = ?,
                batch_name = ?,
                description = ?,
                start_date = ?,
                end_date = ?,
                teacher_id = ?
            WHERE id = ?
        ");
        mysqli_stmt_bind_param(
            $update_query,
            "sssssii",
            $class_name,
            $batch_name,
            $description,
            $start_date,
            $end_date,
            $teacher_id,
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

$teachers_query = mysqli_query($conn, "
    SELECT teachers.id, teachers.teacher_code, users.name
    FROM teachers
    INNER JOIN users ON teachers.user_id = users.id
    ORDER BY users.name ASC
");

$page_title = "AcademyHub - Edit Class";
$topbar_title = "Edit Class";
$topbar_subtitle = "Update class schedule and teacher assignment";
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

            <label>Class Name:</label>
            <input type="text" name="class_name" value="<?php echo htmlspecialchars($class['class_name']); ?>" required>

            <label>Batch Name:</label>
            <input type="text" name="batch_name" value="<?php echo htmlspecialchars($class['batch_name']); ?>" required>

            <label>Assigned Teacher:</label>
            <select name="teacher_id">
                <option value="">Unassigned</option>
                <?php while ($teacher = mysqli_fetch_assoc($teachers_query)): ?>
                    <option value="<?php echo (int) $teacher['id']; ?>" <?php echo ((string) ($class['teacher_id'] ?? '') === (string) $teacher['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($teacher['name'] . ' (' . $teacher['teacher_code'] . ')'); ?>
                    </option>
                <?php endwhile; ?>
            </select>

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
