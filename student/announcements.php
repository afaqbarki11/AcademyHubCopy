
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
$page_title = "AcademyHub - Announcements";
$topbar_title = "Announcements";
$topbar_subtitle = "Latest notices for students";
$base_path = "../";
$active_nav = "announcements";

require_once "../includes/header.php";
?>

<div class="student-container">
    <div class="page-actions">
        <h2 style="margin: 0;">Announcements</h2>
        <a href="dashboard.php" class="back-button">Back to Dashboard</a>
    </div>

    <?php if (mysqli_num_rows($announcement_query) > 0): ?>
        <?php while ($announcement = mysqli_fetch_assoc($announcement_query)): ?>
            <div class="student-form">
                <h3><?php echo htmlspecialchars($announcement['title']); ?></h3>
                <p><?php echo nl2br(htmlspecialchars($announcement['message'])); ?></p>
                <small>
                    Posted By: <?php echo htmlspecialchars($announcement['posted_by_name']); ?>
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
