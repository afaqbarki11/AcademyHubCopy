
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
$page_title = "AcademyHub - Announcements";
$topbar_title = "Announcements";
$topbar_subtitle = "Latest notices for faculty";
$base_path = "../";
$active_nav = "announcements";

require_once "../includes/header.php";
?>

        <div class="student-container">
            <div class="page-actions">
                <h2 style="margin: 0;">Latest Announcements</h2>
                <a href="dashboard.php" class="back-button">Back to Dashboard</a>
            </div>

            <?php if (mysqli_num_rows($announcements) > 0): ?>
                <?php while ($announcement = mysqli_fetch_assoc($announcements)): ?>
                    <div class="student-form">
                        <h3><?php echo htmlspecialchars($announcement['title']); ?></h3>
                        <p><?php echo nl2br(htmlspecialchars($announcement['message'])); ?></p>
                        <small>
                            Posted by: <?php echo htmlspecialchars($announcement['posted_by']); ?>
                            &middot;
                            <?php echo htmlspecialchars($announcement['created_at']); ?>
                        </small>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="info-message">No announcements available.</p>
            <?php endif; ?>
        </div>

<?php require_once "../includes/footer.php"; ?>
