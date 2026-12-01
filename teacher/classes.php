
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];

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

// Get assigned classes
$class_query = mysqli_prepare($conn, "
    SELECT id, class_name
    FROM classes
    WHERE teacher_id = ?
    ORDER BY class_name ASC
");

mysqli_stmt_bind_param($class_query, "i", $teacher_id);
mysqli_stmt_execute($class_query);

$classes = mysqli_stmt_get_result($class_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Classes - AcademyHub</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>

<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <h2>AcademyHub</h2>

        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="classes.php" class="active">My Classes</a></li>
            <li><a href="students.php">My Students</a></li>
            <li><a href="attendance.php">Attendance</a></li>
            <li><a href="exams.php">Exams & Results</a></li>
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

    <main class="main-content">

        <div class="topbar">
            <h2>My Classes</h2>
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Teacher'); ?></span>
        </div>

        <div class="dashboard-card">

            <h3>Assigned Classes</h3>

            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Class Name</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($classes) > 0): ?>

                            <?php $count = 1; ?>

                            <?php while ($class = mysqli_fetch_assoc($classes)): ?>

                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="2">No classes assigned yet.</td>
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
