
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$name = htmlspecialchars($_SESSION['name'] ?? 'Teacher');

// Get teacher ID
$teacher_query = mysqli_prepare($conn, "
    SELECT id
    FROM teachers
    WHERE user_id = ?
");

mysqli_stmt_bind_param($teacher_query, "i", $user_id);
mysqli_stmt_execute($teacher_query);

$teacher_result = mysqli_stmt_get_result($teacher_query);
$teacher = mysqli_fetch_assoc($teacher_result);

$teacher_id = (int) ($teacher['id'] ?? 0);

// Get exams and results for assigned classes
$exam_query = mysqli_prepare($conn, "
    SELECT
        exams.exam_name,
        exams.exam_date,
        exams.total_marks,
        exams.passing_marks,
        classes.class_name,
        students.student_code,
        users.name AS student_name,
        results.marks_obtained,
        results.grade,
        results.remarks
    FROM exams
    INNER JOIN classes ON exams.class_id = classes.id
    LEFT JOIN results ON exams.id = results.exam_id
    LEFT JOIN students ON results.student_id = students.id
    LEFT JOIN users ON students.user_id = users.id
    WHERE classes.teacher_id = ?
    ORDER BY exams.exam_date DESC, exams.exam_name ASC, users.name ASC
");

mysqli_stmt_bind_param($exam_query, "i", $teacher_id);
mysqli_stmt_execute($exam_query);

$exam_records = mysqli_stmt_get_result($exam_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Exams & Results - AcademyHub</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>

<body>

<div class="dashboard-container">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>AcademyHub</h2>

        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>

            <li><a href="classes.php">My Classes</a></li>

            <li><a href="students.php">My Students</a></li>

            <li><a href="attendance.php">Attendance</a></li>

            <li><a href="exams.php" class="active">Exams & Results</a></li>

            <li><a href="announcements.php">Announcements</a></li>

            <li><a href="../change_password.php">Change Password</a></li>

            <li>
                <form action="../logout.php" method="POST" class="logout-form">
                    <?php echo csrf_input(); ?>
                    <button type="submit" class="logout-link">Logout</button>
                </form>
            </li>
        </ul>

    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <div class="topbar">
            <h2>Exams & Results</h2>
            <span>Welcome, <?php echo $name; ?></span>
        </div>

        <div class="dashboard-card">

            <h3>My Classes - Exams & Results</h3>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Exam Name</th>
                            <th>Class</th>
                            <th>Exam Date</th>
                            <th>Total Marks</th>
                            <th>Passing Marks</th>
                            <th>Student Code</th>
                            <th>Student Name</th>
                            <th>Obtained Marks</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($exam_records) > 0): ?>

                            <?php $count = 1; ?>

                            <?php while ($record = mysqli_fetch_assoc($exam_records)): ?>

                                <tr>
                                    <td><?php echo $count++; ?></td>

                                    <td>
                                        <?php echo htmlspecialchars($record['exam_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['class_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['exam_date']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['total_marks']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['passing_marks']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['student_code'] ?? 'N/A'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['student_name'] ?? 'Results Not Added'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['marks_obtained'] ?? 'N/A'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['grade'] ?? 'N/A'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['remarks'] ?? 'N/A'); ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="11">No exams found for your assigned classes.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>

</body>
</html>
