<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = false;
$error = "";
$new_class_id = 0;

if (isset($_POST['add_class'])) {
    $class_name = trim($_POST['class_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;

    if ($class_name === '') {
        $error = "Class Name is required.";
    } else {
        try {
            $query = mysqli_prepare($conn, "
                INSERT INTO classes (
                    class_name,
                    description,
                    start_date,
                    end_date
                )
                VALUES (?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param(
                $query,
                "ssss",
                $class_name,
                $description,
                $start_date,
                $end_date
            );
            mysqli_stmt_execute($query);
            $new_class_id = mysqli_insert_id($conn);
            mysqli_stmt_close($query);
            $success = true;
        } catch (Throwable $e) {
            $error = "Unable to create class: " . $e->getMessage();
        }
    }
}

$page_title = "AcademyHub - Add Class";
$topbar_title = "Add New Class";
$topbar_subtitle = "Create a class, then add its sections and assign teachers";
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success): ?>
            <div class="success-message">
                Class added successfully.
                <a href="sections.php?class_id=<?php echo $new_class_id; ?>">Add its sections and teachers</a>
            </div>
        <?php endif; ?>
        <?php if ($error !== ""): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <h2 class="form-title">Add New Class</h2>

        <form method="POST" action="" class="student-form">
            <?php echo csrf_input(); ?>

            <label for="class_name">Class Name:</label>
            <input type="text" id="class_name" name="class_name" placeholder="e.g. Class 1" required>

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
