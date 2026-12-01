
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$name = htmlspecialchars($_SESSION['name'] ?? 'Teacher');

// Get announcements for teachers
$announcement_query = mysqli_prepare($conn, "
    SELECT
        announcements.id,
        announcements.title,
        announcements.message,
        announcements.created_at,
        users.name AS posted_by
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    WHERE announcements.target_role IN ('all', 'teacher')
    ORDER BY announcements.created_at DESC
");

mysqli_stmt_execute($announcement_query);

$announcements = mysqli_stmt_get_result($announcement_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Announcements - AcademyHub</title>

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

            <li><a href="exams.php">Exams & Results</a></li>

            <li><a href="announcements.php" class="active">Announcements</a></li>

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
            <h2>Announcements</h2>
            <span>Welcome, <?php echo $name; ?></span>
        </div>

        <div class="dashboard-card">

            <h3>Latest Announcements</h3>

            <?php if (mysqli_num_rows($announcements) > 0): ?>

                <?php while ($announcement = mysqli_fetch_assoc($announcements)): ?>

                    <div class="dashboard-card" style="margin-top: 15px;">

                        <h3>
                            <?php echo htmlspecialchars($announcement['title']); ?>
                        </h3>

                        <p>
                            <?php echo nl2br(htmlspecialchars($announcement['message'])); ?>
                        </p>

                        <p style="margin-top: 12px; color: #666; font-size: 13px;">
                            Posted by:
                            <?php echo htmlspecialchars($announcement['posted_by']); ?>
                        </p>

                        <p style="color: #666; font-size: 13px;">
                            Date:
                            <?php echo htmlspecialchars($announcement['created_at']); ?>
                        </p>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p>No announcements available.</p>

            <?php endif; ?>

        </div>

    </main>

</div>

</body>
</html>
