
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$announcement_query = mysqli_query($conn, "
    SELECT
        announcements.id,
        announcements.title,
        announcements.message,
        announcements.created_at,
        users.name AS posted_by_name
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    WHERE announcements.target_role IN ('all', 'student')
    ORDER BY announcements.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Announcements</title>

    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Announcements</h2>

    <?php if (mysqli_num_rows($announcement_query) > 0): ?>

        <?php while ($announcement = mysqli_fetch_assoc($announcement_query)): ?>

            <div class="student-form">

                <h3>
                    <?php echo htmlspecialchars($announcement['title']); ?>
                </h3>

                <p>
                    <?php echo nl2br(htmlspecialchars($announcement['message'])); ?>
                </p>

                <br>

                <small>
                    Posted By:
                    <?php echo htmlspecialchars($announcement['posted_by_name']); ?>
                </small>

                <br>

                <small>
                    Date:
                    <?php echo htmlspecialchars($announcement['created_at']); ?>
                </small>

            </div>

            <br>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No announcements available.</p>

    <?php endif; ?>

    <br>

    <a href="dashboard.php" class="back-button">Back to Dashboard</a>

</div>

</body>
</html>
