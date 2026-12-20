
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$read_stmt = mysqli_prepare($conn, "
    INSERT INTO announcement_reads (user_id, announcement_id, notification_read_at)
    SELECT ?, id, CURRENT_TIMESTAMP
    FROM announcements
    WHERE target_role IN ('all', 'student')
    AND teacher_deleted_at IS NULL
    AND (
        target_class_id IS NULL
        OR EXISTS (
            SELECT 1
            FROM enrollments
            INNER JOIN students ON enrollments.student_id = students.id
            WHERE students.user_id = ?
            AND enrollments.class_id = announcements.target_class_id
            AND enrollments.status = 'Active'
        )
    )
    ON DUPLICATE KEY UPDATE
        notification_read_at = COALESCE(announcement_reads.notification_read_at, CURRENT_TIMESTAMP)
");
mysqli_stmt_bind_param($read_stmt, "ii", $user_id, $user_id);
mysqli_stmt_execute($read_stmt);
mysqli_stmt_close($read_stmt);

$announcement_stmt = mysqli_prepare($conn, "
    SELECT
        announcements.id,
        announcements.title,
        announcements.message,
        announcements.created_at,
        users.name AS posted_by_name
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    LEFT JOIN announcement_reads
        ON announcement_reads.announcement_id = announcements.id
        AND announcement_reads.user_id = ?
    WHERE announcements.target_role IN ('all', 'student')
    AND announcements.teacher_deleted_at IS NULL
    AND (
        announcements.target_class_id IS NULL
        OR EXISTS (
            SELECT 1
            FROM enrollments
            INNER JOIN students ON enrollments.student_id = students.id
            WHERE students.user_id = ?
            AND enrollments.class_id = announcements.target_class_id
            AND enrollments.status = 'Active'
        )
    )
    AND (
        announcement_reads.read_at IS NULL
        OR announcement_reads.read_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
    )
    ORDER BY announcements.id DESC
");
mysqli_stmt_bind_param($announcement_stmt, "ii", $user_id, $user_id);
mysqli_stmt_execute($announcement_stmt);
$announcement_query = mysqli_stmt_get_result($announcement_stmt);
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
