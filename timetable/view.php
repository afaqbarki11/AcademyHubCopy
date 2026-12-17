<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('student', 'teacher');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];
$weekdays = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
];

if ($role === 'student') {
    $schedule_query = mysqli_prepare($conn, "
        SELECT
            classes.class_name,
            sections.section_name,
            section_timetables.day_of_week,
            section_timetables.start_time,
            section_timetables.end_time,
            users.name AS teacher_name
        FROM students
        INNER JOIN enrollments ON enrollments.student_id = students.id
        INNER JOIN sections ON enrollments.section_id = sections.id
        INNER JOIN classes ON sections.class_id = classes.id
        INNER JOIN section_timetables ON section_timetables.section_id = sections.id
        LEFT JOIN teachers ON sections.teacher_id = teachers.id
        LEFT JOIN users ON teachers.user_id = users.id
        WHERE students.user_id = ?
        AND enrollments.status = 'Active'
        ORDER BY section_timetables.day_of_week, section_timetables.start_time, classes.class_name, sections.section_name
    ");
    mysqli_stmt_bind_param($schedule_query, 'i', $user_id);
} else {
    $schedule_query = mysqli_prepare($conn, "
        SELECT
            classes.class_name,
            sections.section_name,
            section_timetables.day_of_week,
            section_timetables.start_time,
            section_timetables.end_time,
            (
                SELECT COUNT(*)
                FROM enrollments
                WHERE enrollments.section_id = sections.id
                AND enrollments.status = 'Active'
            ) AS active_student_count
        FROM teachers
        INNER JOIN sections ON sections.teacher_id = teachers.id
        INNER JOIN classes ON sections.class_id = classes.id
        INNER JOIN section_timetables ON section_timetables.section_id = sections.id
        WHERE teachers.user_id = ?
        ORDER BY section_timetables.day_of_week, section_timetables.start_time, classes.class_name, sections.section_name
    ");
    mysqli_stmt_bind_param($schedule_query, 'i', $user_id);
}
mysqli_stmt_execute($schedule_query);
$schedule = mysqli_stmt_get_result($schedule_query);
mysqli_stmt_close($schedule_query);

$page_title = "AcademyHub - My Timetable";
$topbar_title = "My Timetable";
$topbar_subtitle = "Your recurring weekly class schedule";
$base_path = "../";
$active_nav = "timetable";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">My Weekly Timetable</h2>
            <a href="../<?php echo htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?>/dashboard.php" class="back-button">Back to Dashboard</a>
        </div>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Class</th>
                        <th>Section</th>
                        <?php if ($role === 'student'): ?>
                            <th>Teacher</th>
                        <?php else: ?>
                            <th>Active Students</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($schedule) > 0): ?>
                        <?php while ($entry = mysqli_fetch_assoc($schedule)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($weekdays[(int) $entry['day_of_week']] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(date('g:i A', strtotime($entry['start_time'])) . ' - ' . date('g:i A', strtotime($entry['end_time'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($entry['class_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($entry['section_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php if ($role === 'student'): ?>
                                    <td><?php echo htmlspecialchars($entry['teacher_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php else: ?>
                                    <td><?php echo (int) $entry['active_student_count']; ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No timetable entries are available yet. Contact the administrator if you expect to see a schedule.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
