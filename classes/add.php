<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = false;
$error = "";

$teachers_query = mysqli_query($conn, "
    SELECT teachers.id, teachers.teacher_code, users.name
    FROM teachers
    INNER JOIN users ON teachers.user_id = users.id
    ORDER BY users.name ASC
");

if (isset($_POST['add_class'])) {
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
        try {
            $query = mysqli_prepare($conn, "
                INSERT INTO classes (
                    class_name,
                    batch_name,
                    description,
                    start_date,
                    end_date,
                    teacher_id
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param(
                $query,
                "sssssi",
                $class_name,
                $batch_name,
                $description,
                $start_date,
                $end_date,
                $teacher_id
            );
            mysqli_stmt_execute($query);
            mysqli_stmt_close($query);
            $success = true;
        } catch (Throwable $e) {
            $error = "Unable to create class: " . $e->getMessage();
        }
    }
}

$page_title = "AcademyHub - Add Class";
$topbar_title = "Add New Class";
$topbar_subtitle = "Create a class batch and optionally assign a teacher";
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success): ?>
            <div class="success-message">Class added successfully!</div>
        <?php endif; ?>
        <?php if ($error !== ""): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <h2 class="form-title">Add New Class</h2>

        <form method="POST" action="" class="student-form">
            <?php echo csrf_input(); ?>

            <label>Class Name:</label>
            <input type="text" name="class_name" required>

            <label>Batch Name:</label>
            <input type="text" name="batch_name" required>

            <label>Assigned Teacher:</label>
            <select name="teacher_id">
                <option value="">Unassigned</option>
                <?php while ($teacher = mysqli_fetch_assoc($teachers_query)): ?>
                    <option value="<?php echo (int) $teacher['id']; ?>">
                        <?php echo htmlspecialchars($teacher['name'] . ' (' . $teacher['teacher_code'] . ')'); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Description:</label>
            <textarea name="description"></textarea>

            <label>Start Date:</label>
            <input type="date" name="start_date">

            <label>End Date:</label>
            <input type="date" name="end_date">

            <div class="form-actions">
                <button type="submit" name="add_class">Add Class</button>
                <a href="view.php" class="back-button">Back to Classes</a>
            </div>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
