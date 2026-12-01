
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$name = htmlspecialchars($_SESSION['name'] ?? 'Teacher');

// Get teacher information
$teacher_query = mysqli_query($conn, "
    SELECT id, phone
    FROM teachers
    WHERE user_id = $user_id
");

$teacher = mysqli_fetch_assoc($teacher_query);

$teacher_id = $teacher['id'] ?? 0;

// Count assigned classes
$class_query = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM classes
    WHERE teacher_id = $teacher_id
");

$class_data = mysqli_fetch_assoc($class_query);
$total_classes = $class_data['total'] ?? 0;

// Count students in assigned classes
$student_query = mysqli_query($conn, "
    SELECT COUNT(DISTINCT enrollments.student_id) AS total
    FROM enrollments
    INNER JOIN classes ON enrollments.class_id = classes.id
    WHERE classes.teacher_id = $teacher_id
    AND enrollments.status = 'Active'
");

$student_data = mysqli_fetch_assoc($student_query);
$total_students = $student_data['total'] ?? 0;

// Count exams for assigned classes
$exam_query = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM exams
    WHERE class_id IN (
        SELECT id FROM classes WHERE teacher_id = $teacher_id
    )
");

$exam_data = mysqli_fetch_assoc($exam_query);
$total_exams = $exam_data['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AcademyHub - Teacher Dashboard</title>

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
                <a href="dashboard.php" class="active">Dashboard</a>
            </li>

            <li>
                <a href="classes.php">My Classes</a>
            </li>

            <li>
                <a href="students.php">My Students</a>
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
            <h2>Teacher Dashboard</h2>
            <span>Welcome, <?php echo $name; ?></span>
        </div>

        <div class="dashboard-cards">

            <div class="dashboard-card">
                <h3>My Classes</h3>
                <p><?php echo $total_classes; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>My Students</h3>
                <p><?php echo $total_students; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>My Exams</h3>
                <p><?php echo $total_exams; ?></p>
            </div>

        </div>

    </main>

</div>

</body>
</html>
