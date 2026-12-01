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
        WHERE a.target_role IN ('all', ?) AND ar.announcement_id IS NULL
    ");
    mysqli_stmt_bind_param($unread_stmt, 'is', $notification_user_id, $notification_role);
    mysqli_stmt_execute($unread_stmt);
    $unread_row = mysqli_fetch_assoc(mysqli_stmt_get_result($unread_stmt));
    mysqli_stmt_close($unread_stmt);
    $unread_notification_count = (int) ($unread_row['unread_count'] ?? 0);

    $notification_stmt = mysqli_prepare($conn, "
        SELECT a.title, a.message, a.created_at, ar.read_at
        FROM announcements a
        LEFT JOIN announcement_reads ar
            ON ar.announcement_id = a.id AND ar.user_id = ?
        WHERE a.target_role IN ('all', ?)
        ORDER BY a.created_at DESC, a.id DESC
        LIMIT 5
    ");
    mysqli_stmt_bind_param($notification_stmt, 'is', $notification_user_id, $notification_role);
    mysqli_stmt_execute($notification_stmt);
    $notification_result = mysqli_stmt_get_result($notification_stmt);
    while ($notification = mysqli_fetch_assoc($notification_result)) {
        $notifications[] = $notification;
    }
    mysqli_stmt_close($notification_stmt);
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
                                            class="notification-item<?php echo empty($notification['read_at']) ? ' is-unread' : ''; ?>"
                                            href="<?php echo htmlspecialchars($base_path . $notification_role . '/announcements.php', ENT_QUOTES, 'UTF-8'); ?>"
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
