
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$announcement_query = mysqli_query($conn, "
    SELECT
        announcements.id,
        announcements.title,
        announcements.message,
        announcements.target_role,
        announcements.target_class_id,
        announcements.teacher_deleted_at,
        announcements.created_at,
        classes.class_name AS target_class_name,
        users.name AS posted_by_name
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    LEFT JOIN classes ON announcements.target_class_id = classes.id
    ORDER BY announcements.id DESC
");
$page_title = "AcademyHub - Announcements";
$topbar_title = "Announcements";
$topbar_subtitle = "Publish and manage notices for teachers and students";
$base_path = "../";
$active_nav = "announcements";

require_once "../includes/header.php";
?>

<div class="student-container">
    <div class="page-actions">
        <h2 style="margin: 0;">Announcements</h2>
        <div class="page-actions-group">
            <a href="add.php" class="add-button">+ Add New Announcement</a>
            <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
        </div>
    </div>

    <?php if (($_GET['updated'] ?? '') === '1'): ?>
        <div class="success-message">Announcement updated successfully!</div>
    <?php elseif (($_GET['deleted'] ?? '') === '1'): ?>
        <div class="delete-success-message">Announcement deleted successfully!</div>
    <?php endif; ?>

    <div class="table-wrapper">
        <table class="student-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Message</th>
                    <th>Target Audience</th>
                    <th>Status</th>
                    <th>Posted By</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($announcement_query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($announcement_query)): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($row['message'])); ?></td>
                            <td>
                                <span class="role-badge badge-neutral">
                                    <?php
                                    $audience = $row['target_role'] === 'all'
                                        ? 'Everyone'
                                        : ucfirst($row['target_role']);
                                    if ($row['target_role'] === 'student' && $row['target_class_name']) {
                                        $audience .= ' - ' . $row['target_class_name'];
                                    }
                                    echo htmlspecialchars($audience);
                                    ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $row['teacher_deleted_at'] === null ? 'Visible to audience' : 'Removed from students by teacher'; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['posted_by_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                            <td>
                                <a href="edit.php?id=<?php echo $row['id']; ?>" class="edit-button">Edit</a>
                                <a href="delete.php?id=<?php echo $row['id']; ?>" class="delete-button">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">No announcements found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
