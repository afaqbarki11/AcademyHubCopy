
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$exam_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$exam_id) {
    die("Invalid Exam ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $exam_name = trim($_POST['exam_name']);
    $exam_date = $_POST['exam_date'];
    $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
    $total_marks = filter_input(INPUT_POST, 'total_marks', FILTER_VALIDATE_FLOAT);
    $passing_marks = filter_input(INPUT_POST, 'passing_marks', FILTER_VALIDATE_FLOAT);
    $description = trim($_POST['description']);

    if (
        $exam_name === '' ||
        !$class_id ||
        $total_marks === false ||
        $passing_marks === false ||
        $total_marks === null ||
        $passing_marks === null ||
        $total_marks <= 0 ||
        $passing_marks < 0 ||
        $passing_marks > $total_marks
    ) {
        $error = "Please enter valid exam details.";
    } else {

        $stmt = mysqli_prepare($conn, "
            UPDATE exams
            SET class_id = ?, exam_name = ?, exam_date = ?,
                total_marks = ?, passing_marks = ?, description = ?
            WHERE id = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "issddsi",
            $class_id,
            $exam_name,
            $exam_date,
            $total_marks,
            $passing_marks,
            $description,
            $exam_id
        );

        mysqli_stmt_execute($stmt);

        header("Location: view_exams.php?updated=1");
        exit();
    }
}

$stmt = mysqli_prepare($conn, "SELECT * FROM exams WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $exam_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$exam = mysqli_fetch_assoc($result);

if (!$exam) {
    die("Exam not found.");
}

$class_query = mysqli_query($conn, "
    SELECT id, class_name
    FROM classes
    ORDER BY class_name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Exam - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
    <style>
    .student-form {
        display: block;
    }

    .student-form label {
        display: block;
        margin: 12px 0 6px;
    }

    .student-form input,
    .student-form select,
    .student-form textarea {
        width: 100%;
        display: block;
        margin-bottom: 15px;
    }
</style>
</head>
<body>

<div class="student-container">

    <form method="POST" class="student-form">
       <?php echo csrf_input(); ?>

        <h2 class="form-title">Edit Exam</h2>

        <?php if (isset($error)): ?>
            <p class="delete-success-message">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <label>Exam Name</label>
        <input
            type="text"
            name="exam_name"
            value="<?php echo htmlspecialchars($exam['exam_name']); ?>"
            required
        >

        <label>Class</label>
        <select name="class_id" required>

            <?php while ($class = mysqli_fetch_assoc($class_query)): ?>

                <option
                    value="<?php echo $class['id']; ?>"
                    <?php echo ($class['id'] == $exam['class_id']) ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($class['class_name']); ?>
                </option>

            <?php endwhile; ?>

        </select>

        <label>Exam Date</label>
        <input
            type="date"
            name="exam_date"
            value="<?php echo htmlspecialchars($exam['exam_date']); ?>"
            required
        >

        <label>Total Marks</label>
        <input
            type="number"
            name="total_marks"
            value="<?php echo htmlspecialchars($exam['total_marks']); ?>"
            min="1"
            step="any"
            required
        >

        <label>Passing Marks</label>
        <input
            type="number"
            name="passing_marks"
            value="<?php echo htmlspecialchars($exam['passing_marks']); ?>"
            min="0"
            step="any"
            required
        >

        <label>Description</label>
        <textarea name="description"><?php echo htmlspecialchars($exam['description'] ?? ''); ?></textarea>

        <button type="submit" class="add-button">Update Exam</button>

        <a href="view_exams.php" class="back-button">Back</a>

    </form>

</div>

</body>
</html>
