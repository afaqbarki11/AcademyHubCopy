
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$result_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$result_id) {
    die("Invalid Result ID.");
}

// Fetch existing result
$stmt = mysqli_prepare($conn, "SELECT * FROM results WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $result_id);
mysqli_stmt_execute($stmt);

$result_query = mysqli_stmt_get_result($stmt);
$result_data = mysqli_fetch_assoc($result_query);

if (!$result_data) {
    die("Result not found.");
}

$error = "";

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

        // Check exam total marks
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

            // Check duplicate result
            $duplicate_stmt = mysqli_prepare($conn, "
                SELECT id FROM results
                WHERE exam_id = ?
                AND student_id = ?
                AND id != ?
            ");

            mysqli_stmt_bind_param(
                $duplicate_stmt,
                "iii",
                $exam_id,
                $student_id,
                $result_id
            );

            mysqli_stmt_execute($duplicate_stmt);

            $duplicate_result = mysqli_stmt_get_result($duplicate_stmt);

            if (mysqli_num_rows($duplicate_result) > 0) {

                $error = "Result for this student and exam already exists.";

            } else {

                $stmt = mysqli_prepare($conn, "
                    UPDATE results
                    SET exam_id = ?,
                        student_id = ?,
                        marks_obtained = ?,
                        grade = ?,
                        remarks = ?
                    WHERE id = ?
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "iidssi",
                    $exam_id,
                    $student_id,
                    $marks_obtained,
                    $grade,
                    $remarks,
                    $result_id
                );

                mysqli_stmt_execute($stmt);

                header("Location: view_results.php?updated=1");
                exit();
            }
        }
    }
}

// Load exams
$exam_query = mysqli_query($conn, "
    SELECT id, exam_name, total_marks
    FROM exams
    ORDER BY exam_date DESC
");

// Load students
$student_query = mysqli_query($conn, "
    SELECT students.id, students.student_code, users.name
    FROM students
    INNER JOIN users ON students.user_id = users.id
    ORDER BY users.name ASC
");

// Preserve submitted values if validation fails
$current_exam = $_POST['exam_id'] ?? $result_data['exam_id'];
$current_student = $_POST['student_id'] ?? $result_data['student_id'];
$current_marks = $_POST['marks_obtained'] ?? $result_data['marks_obtained'];
$current_grade = $_POST['grade'] ?? $result_data['grade'];
$current_remarks = $_POST['remarks'] ?? $result_data['remarks'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student Result</title>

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

    <h2 class="form-title">Edit Student Result</h2>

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

                <option
                    value="<?php echo $exam['id']; ?>"
                    <?php echo ($current_exam == $exam['id']) ? 'selected' : ''; ?>
                >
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

                <option
                    value="<?php echo $student['id']; ?>"
                    <?php echo ($current_student == $student['id']) ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars(
                        $student['student_code'] . " - " . $student['name']
                    ); ?>
                </option>

            <?php endwhile; ?>
        </select>

        <label>Marks Obtained</label>

        <input
            type="number"
            name="marks_obtained"
            step="0.01"
            min="0"
            value="<?php echo htmlspecialchars($current_marks); ?>"
            required
        >

        <label>Grade</label>

        <input
            type="text"
            name="grade"
            value="<?php echo htmlspecialchars($current_grade ?? ''); ?>"
        >

        <label>Remarks</label>

        <textarea name="remarks"><?php echo htmlspecialchars($current_remarks ?? ''); ?></textarea>

        <button type="submit" class="add-button">
            Update Result
        </button>

        <a href="view_results.php" class="cancel-button">
            Cancel
        </a>

    </form>

</div>

</body>
</html>
