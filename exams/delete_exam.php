
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$exam_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exam_id = filter_input(INPUT_POST, 'exam_id', FILTER_VALIDATE_INT);
}

if (!$exam_id) {
    die("Invalid Exam ID.");
}

// Check whether exam exists
$stmt = mysqli_prepare($conn, "SELECT exam_name FROM exams WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $exam_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$exam = mysqli_fetch_assoc($result);

if (!$exam) {
    die("Exam not found.");
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check whether results exist for this exam
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM results WHERE exam_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $exam_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    if ($data['total'] > 0) {

        $error = "This exam cannot be deleted because student results already exist.";

    } else {

        $stmt = mysqli_prepare($conn, "DELETE FROM exams WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $exam_id);
        mysqli_stmt_execute($stmt);

        header("Location: view_exams.php?deleted=1");
        exit();
    }
}
$page_title = "AcademyHub - Delete Exam";
$topbar_title = "Delete Exam";
$topbar_subtitle = "Confirm exam deletion";
$base_path = "../";
$active_nav = "exams_view";

require_once "../includes/header.php";
?>

<div class="student-container">
    <h2 class="form-title">Delete Exam</h2>

    <?php if ($error !== ''): ?>
        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <a href="view_exams.php" class="back-button">Back to Exams</a>
    <?php else: ?>
        <p>Are you sure you want to delete this exam?</p>
        <h3><?php echo htmlspecialchars($exam['exam_name']); ?></h3>

        <form method="POST" class="form-actions">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">
            <button type="submit" class="confirm-delete-button">Confirm Delete</button>
            <a href="view_exams.php" class="cancel-button">Cancel</a>
        </form>
    <?php endif; ?>
</div>

<?php require_once "../includes/footer.php"; ?>
