<?php
function sidebar_icon(string $name): string
{
    static $icons = [
        'dashboard' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'student' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6M9 10h6M9 14h6M9 18h3"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M9 15l2 2 4-4"/>',
        'fees' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/>',
        'exam' => '<path d="M8 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8z"/><path d="M8 3v5h13M8 13h8M8 17h5"/>',
        'results' => '<path d="M4 19V5M4 19h17"/><path d="m7 15 4-4 3 2 5-6"/>',
        'announcement' => '<path d="m3 11 18-5v12L3 13z"/><path d="M11 13v7H7l-2-7M21 12h1"/>',
        'admin' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/>',
        'password' => '<circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 8.7-8.7 2 2-2 2 1.5 1.5-2 2-1.5-1.5-3.9 3.9"/>',
        'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
    ];

    return '<svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">' . $icons[$name] . '</svg>';
}

$base_path = $base_path ?? '../';
$active_nav = $active_nav ?? '';
$role = $_SESSION['role'] ?? '';

if ($role === 'admin' && isset($conn) && $conn instanceof mysqli && function_exists('is_head_admin')) {
    $is_head_admin = is_head_admin($conn);
} else {
    $is_head_admin = ($role === 'admin' && !empty($_SESSION['is_head_admin']));
}

$attendance_open = in_array($active_nav, ['attendance_mark', 'attendance_view', 'attendance_report'], true);
$fees_open = in_array($active_nav, ['fees_view', 'fees_add', 'fees_report'], true);
$exams_open = in_array($active_nav, ['exams_add', 'exams_view', 'results_add', 'results_view'], true);
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-header">
        <h2>AcademyHub</h2>
        <button type="button" class="mobile-menu-toggle" onclick="document.getElementById('appSidebar').classList.toggle('sidebar-open')">
            Menu
        </button>
    </div>

    <div class="sidebar-role-pill">
        <span>Signed in as</span>
        <strong>
            <?php
            if ($role === 'admin') {
                echo $is_head_admin ? 'Head Admin' : 'Admin';
            } else {
                echo ucfirst(htmlspecialchars($role));
            }
            ?>
        </strong>
    </div>

    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
            <span class="sidebar-section-label">Overview</span>
            <a href="<?php echo $base_path; ?>admin/dashboard.php" class="<?php echo $active_nav === 'dashboard' ? 'active' : ''; ?>"><?php echo sidebar_icon('dashboard'); ?>Dashboard</a>

            <span class="sidebar-section-label">Academics</span>
            <a href="<?php echo $base_path; ?>students/view.php" class="<?php echo $active_nav === 'students' ? 'active' : ''; ?>"><?php echo sidebar_icon('student'); ?>Students</a>
            <a href="<?php echo $base_path; ?>teachers/view.php" class="<?php echo $active_nav === 'teachers' ? 'active' : ''; ?>"><?php echo sidebar_icon('users'); ?>Teachers</a>
            <a href="<?php echo $base_path; ?>admin/assign_teacher.php" class="<?php echo $active_nav === 'section_teachers' ? 'active' : ''; ?>"><?php echo sidebar_icon('users'); ?>Assign Teachers</a>
            <a href="<?php echo $base_path; ?>admin/timetable.php" class="<?php echo $active_nav === 'timetable' ? 'active' : ''; ?>"><?php echo sidebar_icon('calendar'); ?>Timetable</a>
            <a href="<?php echo $base_path; ?>classes/view.php" class="<?php echo $active_nav === 'classes' ? 'active' : ''; ?>"><?php echo sidebar_icon('book'); ?>Classes</a>
            <a href="<?php echo $base_path; ?>enrollments/view.php" class="<?php echo $active_nav === 'enrollments' ? 'active' : ''; ?>"><?php echo sidebar_icon('clipboard'); ?>Enrollments</a>

            <div class="dropdown <?php echo $attendance_open ? 'active' : ''; ?>">
                <a href="javascript:void(0)" class="dropdown-button" onclick="toggleDropdown(this)">
                    <span class="nav-label"><?php echo sidebar_icon('calendar'); ?>Attendance</span>
                    <span class="dropdown-arrow">⌄</span>
                </a>
                <div class="dropdown-content">
                    <a href="<?php echo $base_path; ?>attendance/mark.php" class="<?php echo $active_nav === 'attendance_mark' ? 'active' : ''; ?>"><?php echo sidebar_icon('calendar'); ?>Mark Attendance</a>
                    <a href="<?php echo $base_path; ?>attendance/view.php" class="<?php echo $active_nav === 'attendance_view' ? 'active' : ''; ?>"><?php echo sidebar_icon('clipboard'); ?>Attendance Records</a>
                    <a href="<?php echo $base_path; ?>attendance/report.php" class="<?php echo $active_nav === 'attendance_report' ? 'active' : ''; ?>"><?php echo sidebar_icon('results'); ?>Attendance Report</a>
                </div>
            </div>

            <div class="dropdown <?php echo $fees_open ? 'active' : ''; ?>">
                <a href="javascript:void(0)" class="dropdown-button" onclick="toggleDropdown(this)">
                    <span class="nav-label"><?php echo sidebar_icon('fees'); ?>Fees</span>
                    <span class="dropdown-arrow">⌄</span>
                </a>
                <div class="dropdown-content">
                    <a href="<?php echo $base_path; ?>fees/view.php" class="<?php echo $active_nav === 'fees_view' ? 'active' : ''; ?>"><?php echo sidebar_icon('fees'); ?>Fees List</a>
                    <a href="<?php echo $base_path; ?>fees/add.php" class="<?php echo $active_nav === 'fees_add' ? 'active' : ''; ?>"><?php echo sidebar_icon('clipboard'); ?>Add Fee</a>
                    <a href="<?php echo $base_path; ?>fees/report.php" class="<?php echo $active_nav === 'fees_report' ? 'active' : ''; ?>"><?php echo sidebar_icon('results'); ?>Fee Report</a>
                </div>
            </div>

            <div class="dropdown <?php echo $exams_open ? 'active' : ''; ?>">
                <a href="javascript:void(0)" class="dropdown-button" onclick="toggleDropdown(this)">
                    <span class="nav-label"><?php echo sidebar_icon('exam'); ?>Exams</span>
                    <span class="dropdown-arrow">⌄</span>
                </a>
                <div class="dropdown-content">
                    <a href="<?php echo $base_path; ?>exams/add_exam.php" class="<?php echo $active_nav === 'exams_add' ? 'active' : ''; ?>"><?php echo sidebar_icon('exam'); ?>Add Exam</a>
                    <a href="<?php echo $base_path; ?>exams/view_exams.php" class="<?php echo $active_nav === 'exams_view' ? 'active' : ''; ?>"><?php echo sidebar_icon('book'); ?>Exam Records</a>
                    <a href="<?php echo $base_path; ?>exams/add_result.php" class="<?php echo $active_nav === 'results_add' ? 'active' : ''; ?>"><?php echo sidebar_icon('results'); ?>Add Result</a>
                    <a href="<?php echo $base_path; ?>exams/view_results.php" class="<?php echo $active_nav === 'results_view' ? 'active' : ''; ?>"><?php echo sidebar_icon('results'); ?>View Results</a>
                </div>
            </div>

            <a href="<?php echo $base_path; ?>announcements/view.php" class="<?php echo $active_nav === 'announcements' ? 'active' : ''; ?>"><?php echo sidebar_icon('announcement'); ?>Announcements</a>

            <span class="sidebar-section-label">Account</span>
            <?php if ($is_head_admin): ?>
                <a href="<?php echo $base_path; ?>admin/create_admin.php" class="head-admin-link <?php echo $active_nav === 'create_admin' ? 'active' : ''; ?>">
                    <?php echo sidebar_icon('admin'); ?>
                    Manage Admins
                </a>
            <?php endif; ?>
            <a href="<?php echo $base_path; ?>change_password.php" class="<?php echo $active_nav === 'change_password' ? 'active' : ''; ?>"><?php echo sidebar_icon('password'); ?>Change Password</a>

        <?php elseif ($role === 'teacher'): ?>
            <span class="sidebar-section-label">Teacher Portal</span>
            <a href="<?php echo $base_path; ?>teacher/dashboard.php" class="<?php echo $active_nav === 'dashboard' ? 'active' : ''; ?>"><?php echo sidebar_icon('dashboard'); ?>Dashboard</a>
            <a href="<?php echo $base_path; ?>teacher/classes.php" class="<?php echo $active_nav === 'classes' ? 'active' : ''; ?>"><?php echo sidebar_icon('book'); ?>My Classes</a>
            <a href="<?php echo $base_path; ?>timetable/view.php" class="<?php echo $active_nav === 'timetable' ? 'active' : ''; ?>"><?php echo sidebar_icon('calendar'); ?>My Timetable</a>
            <a href="<?php echo $base_path; ?>teacher/students.php" class="<?php echo $active_nav === 'students' ? 'active' : ''; ?>"><?php echo sidebar_icon('users'); ?>My Students</a>
            <a href="<?php echo $base_path; ?>teacher/attendance.php" class="<?php echo $active_nav === 'attendance' ? 'active' : ''; ?>"><?php echo sidebar_icon('calendar'); ?>Attendance</a>
            <a href="<?php echo $base_path; ?>teacher/exams.php" class="<?php echo $active_nav === 'exams' ? 'active' : ''; ?>"><?php echo sidebar_icon('exam'); ?>Exams & Results</a>
            <a href="<?php echo $base_path; ?>teacher/announcements.php" class="<?php echo $active_nav === 'announcements' ? 'active' : ''; ?>"><?php echo sidebar_icon('announcement'); ?>Announcements</a>
            <span class="sidebar-section-label">Account</span>
            <a href="<?php echo $base_path; ?>change_password.php" class="<?php echo $active_nav === 'change_password' ? 'active' : ''; ?>"><?php echo sidebar_icon('password'); ?>Change Password</a>

        <?php elseif ($role === 'student'): ?>
            <span class="sidebar-section-label">Student Portal</span>
            <a href="<?php echo $base_path; ?>student/dashboard.php" class="<?php echo $active_nav === 'dashboard' ? 'active' : ''; ?>"><?php echo sidebar_icon('dashboard'); ?>Dashboard</a>
            <a href="<?php echo $base_path; ?>student/classes.php" class="<?php echo $active_nav === 'classes' ? 'active' : ''; ?>"><?php echo sidebar_icon('book'); ?>My Classes</a>
            <a href="<?php echo $base_path; ?>timetable/view.php" class="<?php echo $active_nav === 'timetable' ? 'active' : ''; ?>"><?php echo sidebar_icon('calendar'); ?>My Timetable</a>
            <a href="<?php echo $base_path; ?>student/attendance.php" class="<?php echo $active_nav === 'attendance' ? 'active' : ''; ?>"><?php echo sidebar_icon('calendar'); ?>My Attendance</a>
            <a href="<?php echo $base_path; ?>student/fees.php" class="<?php echo $active_nav === 'fees' ? 'active' : ''; ?>"><?php echo sidebar_icon('fees'); ?>My Fees</a>
            <a href="<?php echo $base_path; ?>student/results.php" class="<?php echo $active_nav === 'results' ? 'active' : ''; ?>"><?php echo sidebar_icon('results'); ?>My Exam Results</a>
            <a href="<?php echo $base_path; ?>student/announcements.php" class="<?php echo $active_nav === 'announcements' ? 'active' : ''; ?>"><?php echo sidebar_icon('announcement'); ?>Announcements</a>
            <span class="sidebar-section-label">Account</span>
            <a href="<?php echo $base_path; ?>change_password.php" class="<?php echo $active_nav === 'change_password' ? 'active' : ''; ?>"><?php echo sidebar_icon('password'); ?>Change Password</a>
        <?php endif; ?>

        <form action="<?php echo $base_path; ?>logout.php" method="POST" class="logout-form">
            <?php echo csrf_input(); ?>
            <button type="submit" class="logout-link"><?php echo sidebar_icon('logout'); ?>Logout</button>
        </form>
    </nav>
</aside>
