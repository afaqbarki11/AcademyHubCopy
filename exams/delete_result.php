
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$result_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result_id = filter_input(INPUT_POST, 'result_id', FILTER_VALIDATE_INT);
}

if (!$result_id || $result_id <= 0) {
    die("Invalid result ID.");
}

$result_query = mysqli_prepare($conn, "
    SELECT results.id, exams.exam_name, users.name
    FROM results
    INNER JOIN exams ON results.exam_id = exams.id
    INNER JOIN students ON results.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    WHERE results.id = ?
");

mysqli_stmt_bind_param($result_query, "i", $result_id);
mysqli_stmt_execute($result_query);

$result_data = mysqli_fetch_assoc(mysqli_stmt_get_result($result_query));

if (!$result_data) {
    die("Result not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $delete_query = mysqli_prepare($conn, "
        DELETE FROM results WHERE id = ?
    ");

    mysqli_stmt_bind_param($delete_query, "i", $result_id);
    mysqli_stmt_execute($delete_query);

    header("Location: view_results.php?deleted=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Result</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Delete Result</h2>

    <p>
        Are you sure you want to delete this result?
    </p>

    <br>

    <p>
        <strong>Student Name:</strong>
        <?php echo htmlspecialchars($result_data['name']); ?>
    </p>

    <p>
        <strong>Exam:</strong>
        <?php echo htmlspecialchars($result_data['exam_name']); ?>
    </p>

    <br>

    <form method="POST">
        <?php echo csrf_input(); ?>

        <input type="hidden" name="result_id"
               value="<?php echo $result_id; ?>">

        <button type="submit" class="confirm-delete-button">
            Confirm Delete
        </button>

        <a href="view_results.php" class="cancel-button">
            Cancel
        </a>

    </form>

</div>

</body>
</html>
