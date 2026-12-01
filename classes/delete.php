
<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$class_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$class_id) {
    die("Invalid Class ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $class_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!$class_id) {
        die("Invalid Class ID.");
    }

    $delete_query = mysqli_prepare($conn, "
        DELETE FROM classes
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($delete_query, "i", $class_id);
    mysqli_stmt_execute($delete_query);

    header("Location: view.php?deleted=1");
    exit();
}

$check_query = mysqli_prepare($conn, "
    SELECT *
    FROM classes
    WHERE id = ?
");

mysqli_stmt_bind_param($check_query, "i", $class_id);
mysqli_stmt_execute($check_query);

$result = mysqli_stmt_get_result($check_query);
$class = mysqli_fetch_assoc($result);

if (!$class) {
    die("Class not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Class - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <h2 class="form-title">Delete Class</h2>

        <p>
            Are you sure you want to delete
            <strong><?php echo htmlspecialchars($class['class_name']); ?></strong>?
        </p>

        <form method="POST">
           <?php echo csrf_input(); ?>
            <input type="hidden" name="id"
                   value="<?php echo $class['id']; ?>">

            <button type="submit" class="confirm-delete-button">
                Yes, Delete
            </button>

            <a href="view.php" class="cancel-button">Cancel</a>
        </form>

    </div>

</body>
</html>
