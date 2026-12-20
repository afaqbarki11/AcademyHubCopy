<?php
$page_title = $page_title ?? 'AcademyHub';
$base_path = $base_path ?? '../';
$profile_name = (string) ($_SESSION['name'] ?? 'User');
$profile_id = (string) ($_SESSION['profile_id'] ?? $_SESSION['user_id'] ?? '');
$notifications = [];
$unread_notification_count = 0;
$notification_role = $_SESSION['role'] ?? '';

if (in_array($notification_role, ['student', 'teacher'], true) && isset($conn) && $conn instanceof mysqli) {
    $notification_user_id = (int) $_SESSION['user_id'];
    $unread_stmt = mysqli_prepare($conn, "
        SELECT COUNT(*) AS unread_count
        FROM announcements a
        LEFT JOIN announcement_reads ar
            ON ar.announcement_id = a.id AND ar.user_id = ?
        WHERE a.target_role IN ('all', ?)
        AND a.teacher_deleted_at IS NULL
        AND (
            a.target_class_id IS NULL
            OR EXISTS (
                SELECT 1
                FROM enrollments
                INNER JOIN students ON enrollments.student_id = students.id
                WHERE students.user_id = ?
                AND enrollments.class_id = a.target_class_id
                AND enrollments.status = 'Active'
            )
        )
        AND (ar.read_at IS NULL OR ar.read_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR))
        AND ar.notification_read_at IS NULL
    ");
    mysqli_stmt_bind_param($unread_stmt, 'isi', $notification_user_id, $notification_role, $notification_user_id);
    mysqli_stmt_execute($unread_stmt);
    $unread_row = mysqli_fetch_assoc(mysqli_stmt_get_result($unread_stmt));
    mysqli_stmt_close($unread_stmt);
    $unread_notification_count = (int) ($unread_row['unread_count'] ?? 0);

    if ($notification_role === 'student') {
        $unread_assignment_stmt = mysqli_prepare($conn, "
            SELECT COUNT(*) AS unread_count
            FROM class_materials
            LEFT JOIN class_material_reads
                ON class_material_reads.material_id = class_materials.id
                AND class_material_reads.user_id = ?
            WHERE class_materials.category = 'assignment'
            AND class_material_reads.material_id IS NULL
            AND EXISTS (
                SELECT 1
                FROM students
                INNER JOIN enrollments ON enrollments.student_id = students.id
                WHERE students.user_id = ?
                AND enrollments.class_id = class_materials.class_id
                AND enrollments.status = 'Active'
            )
        ");
        mysqli_stmt_bind_param($unread_assignment_stmt, 'ii', $notification_user_id, $notification_user_id);
        mysqli_stmt_execute($unread_assignment_stmt);
        $unread_assignment_row = mysqli_fetch_assoc(mysqli_stmt_get_result($unread_assignment_stmt));
        mysqli_stmt_close($unread_assignment_stmt);
        $unread_notification_count += (int) ($unread_assignment_row['unread_count'] ?? 0);
    }

    $notification_stmt = mysqli_prepare($conn, "
        SELECT a.title, a.message, a.created_at, ar.notification_read_at
        FROM announcements a
        LEFT JOIN announcement_reads ar
            ON ar.announcement_id = a.id AND ar.user_id = ?
        WHERE a.target_role IN ('all', ?)
        AND a.teacher_deleted_at IS NULL
        AND (
            a.target_class_id IS NULL
            OR EXISTS (
                SELECT 1
                FROM enrollments
                INNER JOIN students ON enrollments.student_id = students.id
                WHERE students.user_id = ?
                AND enrollments.class_id = a.target_class_id
                AND enrollments.status = 'Active'
            )
        )
        AND (ar.read_at IS NULL OR ar.read_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR))
        ORDER BY a.created_at DESC, a.id DESC
        LIMIT 5
    ");
    mysqli_stmt_bind_param($notification_stmt, 'isi', $notification_user_id, $notification_role, $notification_user_id);
    mysqli_stmt_execute($notification_stmt);
    $notification_result = mysqli_stmt_get_result($notification_stmt);
    while ($notification = mysqli_fetch_assoc($notification_result)) {
        $notification['href'] = $base_path . $notification_role . '/announcements.php';
        $notifications[] = $notification;
    }
    mysqli_stmt_close($notification_stmt);

    if ($notification_role === 'student') {
        $assignment_notification_stmt = mysqli_prepare($conn, "
            SELECT class_materials.id, class_materials.title, class_materials.description,
                class_materials.original_file_name, class_materials.uploaded_at,
                classes.class_name
            FROM class_materials
            INNER JOIN classes ON class_materials.class_id = classes.id
            LEFT JOIN class_material_reads
                ON class_material_reads.material_id = class_materials.id
                AND class_material_reads.user_id = ?
            WHERE class_materials.category = 'assignment'
            AND class_material_reads.material_id IS NULL
            AND EXISTS (
                SELECT 1
                FROM students
                INNER JOIN enrollments ON enrollments.student_id = students.id
                WHERE students.user_id = ?
                AND enrollments.class_id = class_materials.class_id
                AND enrollments.status = 'Active'
            )
            ORDER BY class_materials.uploaded_at DESC, class_materials.id DESC
            LIMIT 5
        ");
        mysqli_stmt_bind_param($assignment_notification_stmt, 'ii', $notification_user_id, $notification_user_id);
        mysqli_stmt_execute($assignment_notification_stmt);
        $assignment_notification_result = mysqli_stmt_get_result($assignment_notification_stmt);
        while ($assignment = mysqli_fetch_assoc($assignment_notification_result)) {
            $assignment_message = $assignment['class_name'] . ' · ' . $assignment['original_file_name'];
            if ($assignment['description'] !== null && $assignment['description'] !== '') {
                $assignment_message .= ' — ' . $assignment['description'];
            }
            $notifications[] = [
                'title' => 'New assignment: ' . $assignment['title'],
                'message' => $assignment_message,
                'created_at' => $assignment['uploaded_at'],
                'notification_read_at' => null,
                'href' => $base_path . 'student/materials.php#material-' . (int) $assignment['id'],
            ];
        }
        mysqli_stmt_close($assignment_notification_stmt);
    }

    usort($notifications, function ($left, $right) {
        return strcmp($right['created_at'], $left['created_at']);
    });
    $notifications = array_slice($notifications, 0, 5);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($base_path); ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($base_path); ?>assets/css/student.css">
</head>
<body>
<div class="dashboard-container">
<?php
require __DIR__ . '/sidebar.php';
?>
    <main class="main-content">
        <div class="topbar">
            <div class="topbar-title">
                <h2><?php echo htmlspecialchars($topbar_title ?? $page_title); ?></h2>
                <?php if (!empty($topbar_subtitle)): ?>
                    <p class="topbar-subtitle"><?php echo htmlspecialchars($topbar_subtitle); ?></p>
                <?php endif; ?>
            </div>
            <div class="topbar-user">
                <?php if (in_array($notification_role, ['student', 'teacher'], true)): ?>
                    <div class="notification-center">
                        <button
                            type="button"
                            class="notification-toggle"
                            aria-label="Notifications<?php echo $unread_notification_count > 0 ? ', ' . $unread_notification_count . ' unread' : ''; ?>"
                            aria-controls="notificationPanel"
                            aria-expanded="false"
                            onclick="toggleNotifications(this)"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                                <path d="M10 21h4"></path>
                            </svg>
                            <?php if ($unread_notification_count > 0): ?>
                                <span class="notification-count"><?php echo $unread_notification_count > 99 ? '99+' : $unread_notification_count; ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="notification-panel" id="notificationPanel" hidden>
                            <div class="notification-panel-heading">
                                <strong>Notifications</strong>
                                <span><?php echo $unread_notification_count; ?> unread</span>
                            </div>
                            <div class="notification-list">
                                <?php if (count($notifications) === 0): ?>
                                    <p class="notification-empty">No announcements yet.</p>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notification): ?>
                                        <a
                                            class="notification-item<?php echo empty($notification['notification_read_at']) ? ' is-unread' : ''; ?>"
                                            href="<?php echo htmlspecialchars($notification['href'], ENT_QUOTES, 'UTF-8'); ?>"
                                        >
                                            <span class="notification-item-dot" aria-hidden="true"></span>
                                            <span class="notification-item-content">
                                                <strong><?php echo htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <span class="notification-date"><?php echo htmlspecialchars($notification['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                                <span class="notification-message"><?php echo htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="notification-panel-actions">
                                <a href="<?php echo htmlspecialchars($base_path . $notification_role . '/announcements.php', ENT_QUOTES, 'UTF-8'); ?>">View all announcements</a>
                                <?php if ($unread_notification_count > 0): ?>
                                    <form method="POST" action="<?php echo htmlspecialchars($base_path . 'notifications/read.php', ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo csrf_input(); ?>
                                        <button type="submit">Mark all as read</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <?php if (!empty($is_head_admin)): ?>
                        <span class="role-badge badge-head-admin">Head Admin</span>
                    <?php else: ?>
                        <span class="role-badge badge-admin">Admin</span>
                    <?php endif; ?>
                <?php elseif (($_SESSION['role'] ?? '') === 'teacher'): ?>
                    <span class="role-badge badge-success">Teacher</span>
                <?php elseif (($_SESSION['role'] ?? '') === 'student'): ?>
                    <span class="role-badge badge-neutral">Student</span>
                <?php endif; ?>
                <div class="profile-identity">
                    <div class="profile-details">
                        <strong class="profile-name"><?php echo htmlspecialchars($profile_name, ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span class="profile-id">ID: <?php echo htmlspecialchars($profile_id, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
            </div>
        </div>
