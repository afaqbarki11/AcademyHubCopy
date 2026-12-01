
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

$exam_query = mysqli_query($conn, "
    SELECT id, exam_name, total_marks
    FROM exams
    ORDER BY exam_date DESC
");

$student_query = mysqli_query($conn, "
    SELECT students.id, students.student_code, users.name
    FROM students
    INNER JOIN users ON students.user_id = users.id
    ORDER BY users.name ASC
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $exam_id = filter_input(INPUT_POST, 'exam_id', FILTER_VALIDATE_INT);
    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
    $marks_obtained = $_POST['marks_obtained'];
    $grade = trim($_POST['grade']);
    $remarks = trim($_POST['remarks']);

    if (
        !$exam_id ||
        !$student_id ||
        !is_numeric($marks_obtained) ||
        $marks_obtained < 0
    ) {
        $error = "Please enter valid information.";

    } else {

        $check_stmt = mysqli_prepare($conn, "
            SELECT total_marks FROM exams WHERE id = ?
        ");

        mysqli_stmt_bind_param($check_stmt, "i", $exam_id);
        mysqli_stmt_execute($check_stmt);

        $exam_result = mysqli_stmt_get_result($check_stmt);
        $exam_data = mysqli_fetch_assoc($exam_result);

        if (!$exam_data) {
            $error = "Selected exam not found.";

        } elseif ($marks_obtained > $exam_data['total_marks']) {
            $error = "Obtained marks cannot exceed total marks.";

        } else {

            try {
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO results
                    (exam_id, student_id, marks_obtained, grade, remarks)
                    VALUES (?, ?, ?, ?, ?)
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "iidss",
                    $exam_id,
                    $student_id,
                    $marks_obtained,
                    $grade,
                    $remarks
                );

                mysqli_stmt_execute($stmt);

                $success = "Student result added successfully!";

            } catch (mysqli_sql_exception $e) {

                if ($e->getCode() == 1062) {
                    $error = "Result for this student and exam already exists.";
                } else {
                    throw $e;
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student Result</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Add Student Result</h2>

    <?php if ($success): ?>
        <p class="success-message">
            <?php echo htmlspecialchars($success); ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="delete-success-message">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <form method="POST" class="student-form">
        <?php echo csrf_input(); ?>

        <label>Select Exam</label>
        <select name="exam_id" required>
            <option value="">Select Exam</option>

            <?php while ($exam = mysqli_fetch_assoc($exam_query)): ?>
                <option value="<?php echo $exam['id']; ?>"
                    <?php echo isset($exam_id) && $exam_id == $exam['id'] ? 'selected' : ''; ?>>

                    <?php echo htmlspecialchars(
                        $exam['exam_name'] . " (" . $exam['total_marks'] . " Marks)"
                    ); ?>

                </option>
            <?php endwhile; ?>
        </select>

        <label>Select Student</label>
        <select name="student_id" required>
            <option value="">Select Student</option>

            <?php while ($student = mysqli_fetch_assoc($student_query)): ?>
                <option value="<?php echo $student['id']; ?>"
                    <?php echo isset($student_id) && $student_id == $student['id'] ? 'selected' : ''; ?>>

                    <?php echo htmlspecialchars(
                        $student['student_code'] . " - " . $student['name']
                    ); ?>

                </option>
            <?php endwhile; ?>
        </select>

        <label>Marks Obtained</label>
        <input type="number" name="marks_obtained"
               step="0.01" min="0" required
               value="<?php echo htmlspecialchars($_POST['marks_obtained'] ?? ''); ?>">

        <label>Grade</label>
        <input type="text" name="grade"
               value="<?php echo htmlspecialchars($_POST['grade'] ?? ''); ?>">

        <label>Remarks</label>
        <textarea name="remarks"><?php echo htmlspecialchars($_POST['remarks'] ?? ''); ?></textarea>

        <button type="submit" class="add-button">Save Result</button>

        <a href="view_results.php" class="cancel-button">Cancel</a>

    </form>

</div>

</body>
</html>
