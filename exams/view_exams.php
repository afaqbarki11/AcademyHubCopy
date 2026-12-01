
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$exam_query = mysqli_query($conn, "
    SELECT
        exams.id,
        exams.exam_name,
        exams.exam_date,
        exams.total_marks,
        exams.passing_marks,
        exams.description,
        classes.class_name,
        classes.batch_name
    FROM exams
    INNER JOIN classes ON exams.class_id = classes.id
    ORDER BY exams.exam_date DESC, exams.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Exams</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Exam Records</h2>

    <a href="add_exam.php" class="add-button">Add New Exam</a>

    <br><br>

    <div class="table-wrapper">

        <table class="student-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Exam Name</th>
                    <th>Class</th>
                    <th>Batch</th>
                    <th>Exam Date</th>
                    <th>Total Marks</th>
                    <th>Passing Marks</th>
                    <th>Description</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($exam_query) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($exam_query)): ?>

                        <tr>
                            <td><?php echo $row['id']; ?></td>

                            <td><?php echo htmlspecialchars($row['exam_name']); ?></td>

                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>

                            <td><?php echo htmlspecialchars($row['batch_name']); ?></td>

                            <td><?php echo htmlspecialchars($row['exam_date']); ?></td>

                            <td><?php echo htmlspecialchars($row['total_marks']); ?></td>

                            <td><?php echo htmlspecialchars($row['passing_marks']); ?></td>

                            <td><?php echo htmlspecialchars($row['description'] ?? ''); ?></td>

                           <td>
    <a href="edit_exam.php?id=<?php echo $row['id']; ?>" class="edit-button">
        Edit
    </a>

    <a href="delete_exam.php?id=<?php echo $row['id']; ?>" class="delete-button">
        Delete
    </a>
</td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9">No exams found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <br>

    <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>

</div>

</body>
</html>
