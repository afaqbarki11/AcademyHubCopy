
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$teacher_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = filter_input(INPUT_POST, 'teacher_id', FILTER_VALIDATE_INT);
}

if (!$teacher_id) {
    die("Invalid Teacher ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {

    try {
        $conn->begin_transaction();

        $query = mysqli_prepare($conn, "
            SELECT user_id FROM teachers WHERE id = ?
        ");

        mysqli_stmt_bind_param($query, "i", $teacher_id);
        mysqli_stmt_execute($query);

        $result = mysqli_stmt_get_result($query);
        $teacher = mysqli_fetch_assoc($result);

        if (!$teacher) {
            throw new Exception("Teacher not found.");
        }

        $user_id = $teacher['user_id'];

        $delete_teacher = mysqli_prepare($conn, "
            DELETE FROM teachers WHERE id = ?
        ");

        mysqli_stmt_bind_param($delete_teacher, "i", $teacher_id);
        mysqli_stmt_execute($delete_teacher);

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
    <title>Delete Teacher - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <?php if (isset($success)) { ?>

            <div class="delete-success-message">
                Teacher deleted successfully!
            </div>

            <a href="view.php" class="back-button">
                Back to Teacher Management
            </a>

        <?php } else { ?>

            <h2>Delete Teacher</h2>

            <p>Are you sure you want to delete this teacher?</p>

            <form method="POST" action="">
               <?php echo csrf_input(); ?>

                <input type="hidden" name="teacher_id"
                value="<?php echo htmlspecialchars((string)$teacher_id); ?>">

                <button type="submit" name="confirm_delete" class="confirm-delete-button">
                    Yes, Delete Teacher
                </button>

                <a href="view.php" class="cancel-button">Cancel</a>

            </form>

        <?php } ?>

    </div>

</body>
</html>
