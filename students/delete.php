
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$student_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
}

if (!$student_id) {
    die("Invalid Student ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {

    try {
        $conn->begin_transaction();

        $query = mysqli_prepare($conn, "
            SELECT user_id FROM students WHERE id = ?
        ");

        mysqli_stmt_bind_param($query, "i", $student_id);
        mysqli_stmt_execute($query);

        $result = mysqli_stmt_get_result($query);
        $student = mysqli_fetch_assoc($result);

        if (!$student) {
            throw new Exception("Student not found.");
        }

        $user_id = $student['user_id'];

        $delete_student = mysqli_prepare($conn, "
            DELETE FROM students WHERE id = ?
        ");

        mysqli_stmt_bind_param($delete_student, "i", $student_id);
        mysqli_stmt_execute($delete_student);

        $delete_user = mysqli_prepare($conn, "
            DELETE FROM users WHERE id = ?
        ");

        mysqli_stmt_bind_param($delete_user, "i", $user_id);
        mysqli_stmt_execute($delete_user);

        $conn->commit();

        $success = true;

    } catch (Throwable $e) {
        $conn->rollback();
        echo "Error: " . htmlspecialchars($e->getMessage());
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Student - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

    <?php if (isset($success)) { ?>
        <div class="delete-success-message">
            Student deleted successfully!
        </div>

        <a href="view.php" class="back-button">
    Back to Student Management
</a>
    <?php } else { ?>

        <h2>Delete Student</h2>

    <p>Are you sure you want to delete this student?</p>

    <form method="POST" action="">
       <?php echo csrf_input(); ?>
        <input type="hidden" name="student_id"
        value="<?php echo htmlspecialchars((string)$student_id); ?>">

<button type="submit" name="confirm_delete" class="confirm-delete-button">
    Yes, Delete Student
</button>

<a href="view.php" class="cancel-button">Cancel</a>

    </form>
        <?php } ?>

    </div>

</body>
</html>
