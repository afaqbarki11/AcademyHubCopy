
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = "";
$error = "";

$class_query = mysqli_query($conn, "
    SELECT id, class_name, batch_name
    FROM classes
    ORDER BY class_name ASC
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
    $exam_name = trim($_POST['exam_name']);
    $exam_date = $_POST['exam_date'];
    $total_marks = $_POST['total_marks'];
    $passing_marks = $_POST['passing_marks'];
    $description = trim($_POST['description']);

    if (!$class_id || empty($exam_name) || empty($exam_date)
        || !is_numeric($total_marks) || !is_numeric($passing_marks)) {

        $error = "Please fill all required fields correctly.";

    } elseif (
        (float)$total_marks <= 0 ||
        (float)$passing_marks < 0 ||
        (float)$passing_marks > (float)$total_marks
    ) {

        $error = "Passing marks must be between 0 and total marks.";

    } else {

        $stmt = mysqli_prepare($conn, "
            INSERT INTO exams
            (class_id, exam_name, exam_date, total_marks, passing_marks, description)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "issdds",
            $class_id,
            $exam_name,
            $exam_date,
            $total_marks,
            $passing_marks,
            $description
        );

        mysqli_stmt_execute($stmt);

        $success = "Exam added successfully!";
    }
}
$page_title = "AcademyHub - Add Exam";
$topbar_title = "Add Exam";
$topbar_subtitle = "Schedule a new examination for a class";
$base_path = "../";
$active_nav = "exams_add";

require_once "../includes/header.php";
?>

<div class="student-container">
    <h2 class="form-title">Add New Exam</h2>

    <?php if ($success): ?>
        <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" class="student-form">
        <?php echo csrf_input(); ?>

        <label>Select Class</label>
        <select name="class_id" required>
            <option value="">Select Class</option>
            <?php while ($class = mysqli_fetch_assoc($class_query)): ?>
                <option value="<?php echo $class['id']; ?>"
                    <?php echo isset($class_id) && $class_id == $class['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($class['class_name'] . " - " . $class['batch_name']); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Exam Name</label>
        <input type="text" name="exam_name" required
               value="<?php echo htmlspecialchars($_POST['exam_name'] ?? ''); ?>">

        <label>Exam Date</label>
        <input type="date" name="exam_date" required
               value="<?php echo htmlspecialchars($_POST['exam_date'] ?? ''); ?>">

        <label>Total Marks</label>
        <input type="number" name="total_marks" step="0.01" min="0.01" required
               value="<?php echo htmlspecialchars($_POST['total_marks'] ?? ''); ?>">

        <label>Passing Marks</label>
        <input type="number" name="passing_marks" step="0.01" min="0" required
               value="<?php echo htmlspecialchars($_POST['passing_marks'] ?? ''); ?>">

        <label>Description</label>
        <textarea name="description"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

        <div class="form-actions">
            <button type="submit" class="add-button">Add Exam</button>
            <a href="view_exams.php" class="cancel-button">Cancel</a>
        </div>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>
