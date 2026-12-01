
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];

$result_query = mysqli_prepare($conn, "
    SELECT
        results.id,
        exams.exam_name,
        exams.exam_date,
        exams.total_marks,
        results.marks_obtained,
        results.grade,
        results.remarks
    FROM results
    INNER JOIN exams ON results.exam_id = exams.id
    INNER JOIN students ON results.student_id = students.id
    WHERE students.user_id = ?
    ORDER BY exams.exam_date DESC, results.id DESC
");

mysqli_stmt_bind_param($result_query, "i", $user_id);
mysqli_stmt_execute($result_query);

$result = mysqli_stmt_get_result($result_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - My Exam Results</title>

    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">My Exam Results</h2>

    <div class="table-wrapper">

        <table class="student-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Exam Name</th>
                    <th>Exam Date</th>
                    <th>Total Marks</th>
                    <th>Obtained Marks</th>
                    <th>Grade</th>
                    <th>Remarks</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <tr>
                            <td><?php echo $row['id']; ?></td>

                            <td>
                                <?php echo htmlspecialchars($row['exam_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['exam_date']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['total_marks']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['marks_obtained']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['grade']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['remarks'] ?? ''); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No exam results found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <br>

    <a href="dashboard.php" class="back-button">Back to Dashboard</a>

</div>

</body>
</html>
