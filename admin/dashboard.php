<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
$is_head_admin = is_head_admin($conn);

$summary_query = mysqli_query($conn, "
    SELECT
        (SELECT COUNT(*) FROM students) AS total_students,
        (SELECT COUNT(*) FROM teachers) AS total_teachers,
        (SELECT COUNT(*) FROM classes) AS total_classes,
        (SELECT COUNT(*) FROM enrollments WHERE status = 'Active') AS active_enrollments,
        (SELECT COALESCE(SUM(amount), 0) FROM fees) AS total_fees,
        (SELECT COALESCE(SUM(paid_amount), 0) FROM fees) AS total_paid,
        (SELECT COUNT(*) FROM attendance) AS total_attendance,
        (SELECT COUNT(*) FROM users WHERE role = 'admin') AS total_admins
");

$summary_data = $summary_query ? mysqli_fetch_assoc($summary_query) : null;
if (!$summary_data) {
    error_log("Admin dashboard summary query failed: " . mysqli_error($conn));
    $summary_data = [
        'total_students' => 0,
        'total_teachers' => 0,
        'total_classes' => 0,
        'active_enrollments' => 0,
        'total_fees' => 0,
        'total_paid' => 0,
        'total_attendance' => 0,
        'total_admins' => 0
    ];
}

$total_students = (int) ($summary_data['total_students'] ?? 0);
$total_teachers = (int) ($summary_data['total_teachers'] ?? 0);
$total_classes = (int) ($summary_data['total_classes'] ?? 0);
$active_enrollments = (int) ($summary_data['active_enrollments'] ?? 0);
$total_fees = (float) ($summary_data['total_fees'] ?? 0);
$total_paid = (float) ($summary_data['total_paid'] ?? 0);
$total_attendance = (int) ($summary_data['total_attendance'] ?? 0);
$total_admins = (int) ($summary_data['total_admins'] ?? 0);
$total_remaining = $total_fees - $total_paid;

$recent_announcements = mysqli_query($conn, "
    SELECT announcements.title, announcements.target_role, announcements.created_at, users.name AS posted_by
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    ORDER BY announcements.id DESC
    LIMIT 4
");

$page_title = "AcademyHub - Admin Dashboard";
$topbar_title = "Admin Dashboard";
$topbar_subtitle = "Overview of academy operations, academics, and finance";
$base_path = "../";
$active_nav = "dashboard";

require_once "../includes/header.php";
?>

    <?php if (($_GET['error'] ?? '') === 'head_admin_only'): ?>
        <div class="error-message">
            Access restricted: Only the Head Admin can create or manage administrator accounts.
        </div>
    <?php endif; ?>

    <?php if ($is_head_admin): ?>
        <section class="head-admin-banner">
            <div>
                <h3>Head Admin Controls</h3>
                <p>
                    You have Head Admin privileges. You can create new administrator accounts, view Admin IDs for login,
                    and manage existing admin access. Currently <?php echo $total_admins; ?> admin account(s) active.
                </p>
            </div>
            <a href="create_admin.php" class="head-admin-cta">+ Create / Manage Admins</a>
        </section>
    <?php endif; ?>

    <section>
        <h2 class="section-heading">Academy Overview</h2>
        <div class="dashboard-cards">
            <div class="dashboard-card">
                <h3>Total Students</h3>
                <p><?php echo $total_students; ?></p>
            </div>

            <div class="dashboard-card card-sky">
                <h3>Total Teachers</h3>
                <p><?php echo $total_teachers; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Classes</h3>
                <p><?php echo $total_classes; ?></p>
            </div>

            <div class="dashboard-card card-emerald">
                <h3>Active Enrollments</h3>
                <p><?php echo $active_enrollments; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Fees</h3>
                <p><?php echo number_format($total_fees, 2); ?></p>
            </div>

            <div class="dashboard-card card-emerald">
                <h3>Paid Amount</h3>
                <p><?php echo number_format($total_paid, 2); ?></p>
            </div>

            <div class="dashboard-card card-rose">
                <h3>Remaining Amount</h3>
                <p><?php echo number_format($total_remaining, 2); ?></p>
            </div>

            <div class="dashboard-card card-amber">
                <h3>Attendance Records</h3>
                <p><?php echo $total_attendance; ?></p>
            </div>
        </div>
    </section>

    <section>
        <h2 class="section-heading">Quick Actions</h2>
        <div class="quick-actions-grid">
            <a href="../students/add.php" class="quick-action-tile">
                <strong>+ Add Student</strong>
                <span>Create a student profile &amp; login</span>
            </a>
            <a href="assign_teacher.php" class="quick-action-tile">
                <strong>Assign Teacher to Section</strong>
                <span>Manage section teacher assignments</span>
            </a>
            <a href="../teachers/add.php" class="quick-action-tile">
                <strong>+ Add Teacher</strong>
                <span>Onboard faculty &amp; assign ID</span>
            </a>
            <a href="../classes/add.php" class="quick-action-tile">
                <strong>+ Create Class</strong>
                <span>Set up batch &amp; assign teacher</span>
            </a>
            <a href="timetable.php" class="quick-action-tile">
                <strong>Manage Timetable</strong>
                <span>Automatically schedule sections and assign their teachers and students</span>
            </a>
            <a href="../enrollments/add.php" class="quick-action-tile">
                <strong>+ Enroll Student</strong>
                <span>Assign students to classes</span>
            </a>
            <a href="../attendance/mark.php" class="quick-action-tile">
                <strong>Mark Attendance</strong>
                <span>Record daily class attendance</span>
            </a>
            <a href="../fees/add.php" class="quick-action-tile">
                <strong>Record Fee</strong>
                <span>Issue or collect student fees</span>
            </a>
            <?php if ($is_head_admin): ?>
                <a href="create_admin.php" class="quick-action-tile">
                    <strong>+ Add Admin</strong>
                    <span>Head Admin exclusive account creation</span>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <section class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Recent Announcements</h2>
            <a href="../announcements/add.php" class="add-button">+ New Announcement</a>
        </div>
        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Audience</th>
                        <th>Posted By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_announcements && mysqli_num_rows($recent_announcements) > 0): ?>
                        <?php while ($ann = mysqli_fetch_assoc($recent_announcements)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ann['title']); ?></td>
                                <td>
                                    <span class="role-badge badge-neutral">
                                        <?php echo htmlspecialchars($ann['target_role'] === 'all' ? 'Everyone' : ucfirst($ann['target_role'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($ann['posted_by']); ?></td>
                                <td><?php echo htmlspecialchars($ann['created_at']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">No announcements posted yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php require_once "../includes/footer.php"; ?>
