
<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

if (isset($_POST['update_class'])) {

    $class_name = $_POST['class_name'];
    $batch_name = $_POST['batch_name'];
    $description = $_POST['description'];
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;

    $class_id = $_GET['id'];

    $update_query = mysqli_prepare($conn, "
        UPDATE classes
        SET
            class_name = ?,
            batch_name = ?,
            description = ?,
            start_date = ?,
            end_date = ?
        WHERE id = ?
    ");

    mysqli_stmt_bind_param(
        $update_query,
        "sssssi",
        $class_name,
        $batch_name,
        $description,
        $start_date,
        $end_date,
        $class_id
    );

    mysqli_stmt_execute($update_query);

    $success = true;
}

if (isset($_GET['id'])) {

    $class_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$class_id) {
        die("Invalid Class ID.");
    }

    $query = mysqli_prepare($conn, "
        SELECT *
        FROM classes
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($query, "i", $class_id);
    mysqli_stmt_execute($query);

    $result = mysqli_stmt_get_result($query);
    $class = mysqli_fetch_assoc($result);

    if (!$class) {
        die("Class not found.");
    }

} else {
    die("Class ID is missing.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Class - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <?php if (isset($success)) { ?>
            <div class="success-message">
                Class updated successfully!
            </div>
        <?php } ?>

        <h2 class="form-title">Edit Class</h2>

        <form method="POST" action="" class="student-form">
           <?php echo csrf_input(); ?>

            <label>Class Name:</label>
            <input type="text" name="class_name"
            value="<?php echo htmlspecialchars($class['class_name']); ?>" required>

            <label>Batch Name:</label>
            <input type="text" name="batch_name"
            value="<?php echo htmlspecialchars($class['batch_name']); ?>" required>

            <label>Description:</label>
            <textarea name="description"><?php echo htmlspecialchars($class['description'] ?? ''); ?></textarea>

            <label>Start Date:</label>
            <input type="date" name="start_date"
            value="<?php echo htmlspecialchars($class['start_date'] ?? ''); ?>">

            <label>End Date:</label>
            <input type="date" name="end_date"
            value="<?php echo htmlspecialchars($class['end_date'] ?? ''); ?>">

            <button type="submit" name="update_class">
                Update Class
            </button>

        </form>

    </div>

</body>
</html>
