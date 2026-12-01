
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

// Get students from teacher's assigned classes
$student_query = mysqli_prepare($conn, "
    SELECT DISTINCT
        students.id,
        students.student_code,
        users.name,
        users.email,
        classes.class_name
    FROM enrollments
    INNER JOIN students ON enrollments.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON enrollments.class_id = classes.id
    WHERE classes.teacher_id = ?
    AND enrollments.status = 'Active'
    ORDER BY users.name ASC
");

mysqli_stmt_bind_param($student_query, "i", $teacher_id);
mysqli_stmt_execute($student_query);

$students = mysqli_stmt_get_result($student_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Students - AcademyHub</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>

<body>

<div class="dashboard-container">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>AcademyHub</h2>

        <ul>
            <li>
                <a href="dashboard.php">Dashboard</a>
            </li>

            <li>
                <a href="classes.php">My Classes</a>
            </li>

            <li>
                <a href="students.php" class="active">My Students</a>
            </li>

            <li>
                <a href="attendance.php">Attendance</a>
            </li>

            <li>
                <a href="exams.php">Exams & Results</a>
            </li>

            <li>
                <a href="announcements.php">Announcements</a>
            </li>

            <li>
                <a href="../change_password.php">Change Password</a>
            </li>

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
            <h2>My Students</h2>
            <span>Welcome, <?php echo $name; ?></span>
        </div>

        <div class="dashboard-card">

            <h3>Students in My Classes</h3>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Code</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Class</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($students) > 0): ?>

                            <?php $count = 1; ?>

                            <?php while ($student = mysqli_fetch_assoc($students)): ?>

                                <tr>
                                    <td><?php echo $count++; ?></td>

                                    <td>
                                        <?php echo htmlspecialchars($student['student_code']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['email']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student['class_name']); ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5">No students found in your assigned classes.</td>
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
