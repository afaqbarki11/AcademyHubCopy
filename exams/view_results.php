
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$result_query = mysqli_query($conn, "
    SELECT
        results.id,
        exams.exam_name,
        students.student_code,
        users.name,
        classes.class_name,
        results.marks_obtained,
        exams.total_marks,
        results.grade,
        results.remarks
    FROM results
    INNER JOIN exams ON results.exam_id = exams.id
    INNER JOIN students ON results.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON exams.class_id = classes.id
    ORDER BY results.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Results</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Student Results</h2>

    <a href="add_result.php" class="add-button">Add New Result</a>

    <br><br>

    <div class="table-wrapper">

        <table class="student-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student Code</th>
                    <th>Student Name</th>
                    <th>Class</th>
                    <th>Exam</th>
                    <th>Obtained Marks</th>
                    <th>Total Marks</th>
                    <th>Grade</th>
                    <th>Remarks</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($result_query) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result_query)): ?>

                        <tr>
                            <td><?php echo $row['id']; ?></td>

                            <td><?php echo htmlspecialchars($row['student_code']); ?></td>

                            <td><?php echo htmlspecialchars($row['name']); ?></td>

                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>

                            <td><?php echo htmlspecialchars($row['exam_name']); ?></td>

                            <td><?php echo htmlspecialchars($row['marks_obtained']); ?></td>

                            <td><?php echo htmlspecialchars($row['total_marks']); ?></td>

                            <td><?php echo htmlspecialchars($row['grade']); ?></td>

                            <td><?php echo htmlspecialchars($row['remarks'] ?? ''); ?></td>

                            <td>
                                <a href="edit_result.php?id=<?php echo $row['id']; ?>" class="edit-button">
                                    Edit
                                </a>

                                <a href="delete_result.php?id=<?php echo $row['id']; ?>" class="delete-button">
                                    Delete
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10">No results found.</td>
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
