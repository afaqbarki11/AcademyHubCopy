
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$class_query = mysqli_query($conn, "
    SELECT *
    FROM classes
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Classes</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <h2>Class Management</h2>

        <a href="add.php" class="add-button">+ Add New Class</a>

        <div class="table-wrapper">

            <table class="student-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Class Name</th>
                        <th>Batch Name</th>
                        <th>Description</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($class_query) > 0) { ?>

                        <?php while ($class = mysqli_fetch_assoc($class_query)) { ?>

                            <tr>
                                <td><?php echo $class['id']; ?></td>

                                <td><?php echo htmlspecialchars($class['class_name']); ?></td>

                                <td><?php echo htmlspecialchars($class['batch_name']); ?></td>

                                <td><?php echo htmlspecialchars($class['description'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($class['start_date'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($class['end_date'] ?? ''); ?></td>

                                <td>
                                    <a href="edit.php?id=<?php echo $class['id']; ?>" class="edit-button">Edit</a>

                                    <a href="delete.php?id=<?php echo $class['id']; ?>" class="delete-button">Delete</a>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="7">No classes found.</td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</body>
</html>
