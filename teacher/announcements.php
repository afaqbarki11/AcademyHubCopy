
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$name = htmlspecialchars($_SESSION['name'] ?? 'Teacher');
$success_message = '';
$error_message = '';
$title = '';
$announcement_text = '';
$user_id = (int) $_SESSION['user_id'];
$request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$assigned_classes_query = mysqli_prepare($conn, "
    SELECT DISTINCT classes.id, classes.class_name
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    WHERE sections.teacher_id = (
        SELECT id FROM teachers WHERE user_id = ?
    )
    ORDER BY classes.class_name ASC
");
mysqli_stmt_bind_param($assigned_classes_query, "i", $user_id);
mysqli_stmt_execute($assigned_classes_query);
$assigned_classes_result = mysqli_stmt_get_result($assigned_classes_query);
$assigned_classes = [];
while ($assigned_class = mysqli_fetch_assoc($assigned_classes_result)) {
    $assigned_classes[(int) $assigned_class['id']] = $assigned_class['class_name'];
}
mysqli_stmt_close($assigned_classes_query);

$requested_class_input = $request_method === 'POST'
    ? ($_POST['class_id'] ?? '')
    : ($_GET['class_id'] ?? '');
$requested_class_id = filter_var($requested_class_input, FILTER_VALIDATE_INT);
$selected_class_id = $requested_class_id && isset($assigned_classes[$requested_class_id])
    ? (int) $requested_class_id
    : null;

if (isset($_SESSION['teacher_announcement_success'])) {
    $success_message = (string) $_SESSION['teacher_announcement_success'];
    unset($_SESSION['teacher_announcement_success']);
}

if ($request_method === 'POST' && isset($_POST['add_student_announcement'])) {
    $title_input = $_POST['title'] ?? '';
    $message_input = $_POST['message'] ?? '';
    $class_id_input = $_POST['class_id'] ?? '';
    $title = is_string($title_input) ? trim($title_input) : '';
    $announcement_text = is_string($message_input) ? trim($message_input) : '';
    $target_class_id = filter_var($class_id_input, FILTER_VALIDATE_INT);

    if (!$target_class_id || !isset($assigned_classes[$target_class_id])) {
        $error_message = "Please select one of your assigned classes.";
    } elseif ($title === '' || $announcement_text === '') {
        $error_message = "Please enter both an announcement title and message.";
    } elseif (strlen($title) > 150) {
        $error_message = "Title cannot exceed 150 characters.";
    } else {
        try {
            $posted_by = $user_id;
            $target_role = 'student';
            $insert_query = mysqli_prepare($conn, "
                INSERT INTO announcements (title, message, posted_by, target_role, target_class_id)
                VALUES (?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param($insert_query, "ssisi", $title, $announcement_text, $posted_by, $target_role, $target_class_id);
            mysqli_stmt_execute($insert_query);
            mysqli_stmt_close($insert_query);

            $_SESSION['teacher_announcement_success'] = "Announcement sent to " . $assigned_classes[$target_class_id] . ". Admins can view it in Announcements.";
            header("Location: announcements.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            error_log("Unable to create student announcement: " . $e->getMessage());
            $error_message = "Unable to send the announcement. Please try again.";
        }
    }
}

if ($request_method === 'POST' && isset($_POST['delete_student_announcement'])) {
    $announcement_id = filter_input(INPUT_POST, 'announcement_id', FILTER_VALIDATE_INT);

    if (!$announcement_id || $announcement_id < 1) {
        $error_message = "Invalid announcement.";
    } else {
        try {
            $delete_query = mysqli_prepare($conn, "
                UPDATE announcements
                SET teacher_deleted_at = CURRENT_TIMESTAMP
                WHERE id = ? AND posted_by = ? AND target_role = 'student'
                AND teacher_deleted_at IS NULL
            ");
            mysqli_stmt_bind_param($delete_query, "ii", $announcement_id, $user_id);
            mysqli_stmt_execute($delete_query);
            $deleted = mysqli_stmt_affected_rows($delete_query) === 1;
            mysqli_stmt_close($delete_query);

            if ($deleted) {
                $_SESSION['teacher_announcement_success'] = "Announcement removed from student views. Admins retain its record.";
                header("Location: announcements.php");
                exit();
            }

            $error_message = "Announcement not found or you do not have permission to remove it.";
        } catch (mysqli_sql_exception $e) {
            error_log("Unable to remove student announcement: " . $e->getMessage());
            $error_message = "Unable to remove the announcement. Please try again.";
        }
    }
}

// Get announcements for teachers
$read_stmt = mysqli_prepare($conn, "
    INSERT INTO announcement_reads (user_id, announcement_id, notification_read_at)
    SELECT ?, id, CURRENT_TIMESTAMP
    FROM announcements
    WHERE target_role IN ('all', 'teacher')
    AND teacher_deleted_at IS NULL
    ON DUPLICATE KEY UPDATE
        notification_read_at = COALESCE(announcement_reads.notification_read_at, CURRENT_TIMESTAMP)
");
mysqli_stmt_bind_param($read_stmt, "i", $user_id);
mysqli_stmt_execute($read_stmt);
mysqli_stmt_close($read_stmt);

$my_announcements_query = mysqli_prepare($conn, "
    SELECT announcements.id, announcements.title, announcements.message,
        announcements.created_at, classes.class_name
    FROM announcements
    LEFT JOIN classes ON announcements.target_class_id = classes.id
    WHERE announcements.posted_by = ? AND announcements.target_role = 'student'
    AND announcements.teacher_deleted_at IS NULL
    ORDER BY announcements.created_at DESC
");
mysqli_stmt_bind_param($my_announcements_query, "i", $user_id);
mysqli_stmt_execute($my_announcements_query);
$my_announcements = mysqli_stmt_get_result($my_announcements_query);

$announcement_query = mysqli_prepare($conn, "
    SELECT
        announcements.id,
        announcements.title,
        announcements.message,
        announcements.created_at,
        users.name AS posted_by
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    LEFT JOIN announcement_reads
        ON announcement_reads.announcement_id = announcements.id
        AND announcement_reads.user_id = ?
    WHERE announcements.target_role IN ('all', 'teacher')
    AND announcements.teacher_deleted_at IS NULL
    AND (
        announcement_reads.read_at IS NULL
        OR announcement_reads.read_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
    )
    ORDER BY announcements.created_at DESC
");

mysqli_stmt_bind_param($announcement_query, "i", $user_id);
mysqli_stmt_execute($announcement_query);

$announcements = mysqli_stmt_get_result($announcement_query);
$page_title = "AcademyHub - Announcements";
$topbar_title = "Announcements";
$topbar_subtitle = "Latest notices for faculty and announcements for students";
$base_path = "../";
$active_nav = "announcements";

require_once "../includes/header.php";
?>

        <div class="student-container">
            <div class="page-actions">
                <h2 style="margin: 0;">Latest Announcements</h2>
                <a href="dashboard.php" class="back-button">Back to Dashboard</a>
            </div>

            <section id="add-student-announcement">
                <h3 class="form-title">Send an Announcement to Students</h3>
                <?php if ($success_message !== ''): ?>
                    <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
                <?php endif; ?>
                <?php if ($error_message !== ''): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>

                <form method="POST" class="student-form">
                    <?php echo csrf_input(); ?>
                    <label for="announcement-title">Announcement Title</label>
                    <input
                        id="announcement-title"
                        type="text"
                        name="title"
                        maxlength="150"
                        value="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
                        required
                    >

                    <label for="announcement-message">Announcement Message</label>
                    <textarea id="announcement-message" name="message" rows="5" required><?php echo htmlspecialchars($announcement_text, ENT_QUOTES, 'UTF-8'); ?></textarea>

                    <label for="announcement-class">Send to Class</label>
                    <select id="announcement-class" name="class_id" required>
                        <option value="">Select an assigned class</option>
                        <?php foreach ($assigned_classes as $class_id => $class_name): ?>
                            <option value="<?php echo $class_id; ?>" <?php echo $selected_class_id === $class_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class_name, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="form-actions">
                        <button type="submit" name="add_student_announcement" class="add-button" <?php echo count($assigned_classes) === 0 ? 'disabled' : ''; ?>>Send to Class</button>
                    </div>
                </form>
            </section>

            <section>
                <h3 class="form-title">My Student Announcements</h3>
                <?php if (mysqli_num_rows($my_announcements) > 0): ?>
                    <?php while ($announcement = mysqli_fetch_assoc($my_announcements)): ?>
                        <div class="student-form">
                            <h3><?php echo htmlspecialchars($announcement['title']); ?></h3>
                            <p><?php echo nl2br(htmlspecialchars($announcement['message'])); ?></p>
                            <small>
                                Posted by you &middot; <?php echo htmlspecialchars($announcement['created_at']); ?>
                                &middot; To: <?php echo htmlspecialchars($announcement['class_name'] ?? 'All students'); ?>
                            </small>
                            <form method="POST" class="form-actions">
                                <?php echo csrf_input(); ?>
                                <input type="hidden" name="announcement_id" value="<?php echo (int) $announcement['id']; ?>">
                                <button type="submit" name="delete_student_announcement" class="delete-button">Remove from Students</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="info-message">You have not posted any student announcements.</p>
                <?php endif; ?>
            </section>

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
