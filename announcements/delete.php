
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$announcement_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $announcement_id = filter_input(INPUT_POST, 'announcement_id', FILTER_VALIDATE_INT);
}

if (!$announcement_id || $announcement_id <= 0) {
    die("Invalid announcement ID.");
}

$announcement_query = mysqli_prepare($conn, "
    SELECT id, title
    FROM announcements
    WHERE id = ?
");

mysqli_stmt_bind_param($announcement_query, "i", $announcement_id);
mysqli_stmt_execute($announcement_query);

$announcement = mysqli_fetch_assoc(mysqli_stmt_get_result($announcement_query));

if (!$announcement) {
    die("Announcement not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $delete_query = mysqli_prepare($conn, "
        DELETE FROM announcements
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($delete_query, "i", $announcement_id);
    mysqli_stmt_execute($delete_query);

    header("Location: view.php?deleted=1");
    exit();
}
$page_title = "AcademyHub - Delete Announcement";
$topbar_title = "Delete Announcement";
$topbar_subtitle = "Confirm announcement removal";
$base_path = "../";
$active_nav = "announcements";

require_once "../includes/header.php";
?>

<div class="student-container">
    <h2 class="form-title">Delete Announcement</h2>

    <p>Are you sure you want to delete this announcement?</p>
    <p><strong>Title:</strong> <?php echo htmlspecialchars($announcement['title']); ?></p>

    <form method="POST" class="form-actions">
        <?php echo csrf_input(); ?>
        <input type="hidden" name="announcement_id" value="<?php echo $announcement_id; ?>">
        <button type="submit" class="confirm-delete-button">Confirm Delete</button>
        <a href="view.php" class="cancel-button">Cancel</a>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>
