
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (isset($_POST['add_class'])) {

    $class_name = $_POST['class_name'];
    $batch_name = $_POST['batch_name'];
    $description = $_POST['description'];
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;

    try {

        $query = mysqli_prepare($conn, "
            INSERT INTO classes (
                class_name,
                batch_name,
                description,
                start_date,
                end_date
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $query,
            "sssss",
            $class_name,
            $batch_name,
            $description,
            $start_date,
            $end_date
        );

        mysqli_stmt_execute($query);

        $success = true;

    } catch (Throwable $e) {

        echo "<p style='color:red;'>Error: "
            . htmlspecialchars($e->getMessage())
            . "</p>";

    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Add Class</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <?php if (isset($success)) { ?>
            <div class="success-message">
                Class added successfully!
            </div>
        <?php } ?>

        <h2 class="form-title">Add New Class</h2>

        <form method="POST" action="" class="student-form">
           <?php echo csrf_input(); ?>

            <label>Class Name:</label>
            <input type="text" name="class_name" required>

            <label>Batch Name:</label>
            <input type="text" name="batch_name" required>

            <label>Description:</label>
            <textarea name="description"></textarea>

            <label>Start Date:</label>
            <input type="date" name="start_date">

            <label>End Date:</label>
            <input type="date" name="end_date">

            <button type="submit" name="add_class">
                Add Class
            </button>

        </form>

    </div>

</body>
</html>
