<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";
require_once "../includes/timetable.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$table_check = mysqli_query($conn, "
    SELECT COUNT(*) AS table_exists
    FROM information_schema.tables
    WHERE table_schema = DATABASE()
    AND table_name = 'section_timetables'
");
$table_available = (int) mysqli_fetch_assoc($table_check)['table_exists'] > 0;
$weekdays = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_timetable']) && !$table_available) {
    $error = 'Apply database/migrations/20261215_create_section_timetables.sql before generating the timetable.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_timetable']) && $table_available) {
    try {
        mysqli_begin_transaction($conn);

        $section_result = mysqli_query($conn, "
            SELECT sections.id, sections.teacher_id
            FROM sections
            ORDER BY sections.id ASC
        ");
        $sections = [];
        while ($section = mysqli_fetch_assoc($section_result)) {
            $section_id = (int) $section['id'];
            $sections[] = [
                'id' => $section_id,
                'teacher_id' => $section['teacher_id'] === null ? null : (int) $section['teacher_id'],
            ];
        }

        $active_students_by_section = [];
        $enrollment_result = mysqli_query($conn, "
            SELECT section_id, student_id
            FROM enrollments
            WHERE status = 'Active'
            ORDER BY section_id, student_id
        ");
        while ($enrollment = mysqli_fetch_assoc($enrollment_result)) {
            $section_id = (int) $enrollment['section_id'];
            $student_id = (int) $enrollment['student_id'];
            $active_students_by_section[$section_id][] = $student_id;
        }

        $assigned = generate_section_timetable($sections, $active_students_by_section);

        mysqli_query($conn, "DELETE FROM section_timetables");
        $insert = mysqli_prepare($conn, "
            INSERT INTO section_timetables (section_id, day_of_week, start_time, end_time)
            VALUES (?, ?, ?, ?)
        ");
        foreach ($assigned as $section_id => $slot) {
            $start_time = sprintf('%02d:%02d:00', intdiv($slot['start'], 60), $slot['start'] % 60);
            $end_time = sprintf('%02d:%02d:00', intdiv($slot['end'], 60), $slot['end'] % 60);
            mysqli_stmt_bind_param($insert, 'iiss', $section_id, $slot['day'], $start_time, $end_time);
            mysqli_stmt_execute($insert);
        }
        mysqli_stmt_close($insert);
        mysqli_commit($conn);

        $success = count($assigned) . ' section(s) scheduled. Teachers and active students see their section times in their timetables.';
    } catch (RuntimeException $exception) {
        mysqli_rollback($conn);
        $error = $exception->getMessage();
    } catch (mysqli_sql_exception $exception) {
        mysqli_rollback($conn);
        error_log('Unable to generate timetable: ' . $exception->getMessage());
        $error = 'Unable to generate the timetable. Please check the timetable database migration and try again.';
    }
}

$schedule_query = false;
$scheduled_count = 0;
if ($table_available) {
    $schedule_query = mysqli_query($conn, "
    SELECT
        sections.id AS section_id,
        sections.section_name,
        classes.class_name,
        section_timetables.day_of_week,
        section_timetables.start_time,
        section_timetables.end_time,
        users.name AS teacher_name,
        (
            SELECT COUNT(*)
            FROM enrollments
            WHERE enrollments.section_id = sections.id
            AND enrollments.status = 'Active'
        ) AS active_student_count
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    LEFT JOIN section_timetables ON section_timetables.section_id = sections.id
    LEFT JOIN teachers ON sections.teacher_id = teachers.id
    LEFT JOIN users ON teachers.user_id = users.id
    ORDER BY section_timetables.day_of_week, section_timetables.start_time, classes.class_name, sections.section_name
");
    $schedule_result = mysqli_query($conn, "
        SELECT COUNT(*) AS scheduled_count
        FROM section_timetables
    ");
    $scheduled_count = (int) mysqli_fetch_assoc($schedule_result)['scheduled_count'];
}
$section_result = mysqli_query($conn, "SELECT COUNT(*) AS section_count FROM sections");
$section_count = (int) mysqli_fetch_assoc($section_result)['section_count'];
$unscheduled_count = max(0, $section_count - $scheduled_count);

$page_title = "AcademyHub - Timetable";
$topbar_title = "Timetable Management";
$topbar_subtitle = "Automatically schedule sections from Monday to Friday, 8:00 AM–5:00 PM";
$base_path = "../";
$active_nav = "timetable";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Weekly Timetable</h2>
            <a href="dashboard.php" class="back-button">Back to Dashboard</a>
        </div>

        <?php if ($success !== ''): ?>
            <div class="success-message"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="error-message"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if (!$table_available): ?>
            <div class="error-message">
                Apply <code>database/migrations/20261215_create_section_timetables.sql</code> to the current database to enable timetable management.
            </div>
        <?php endif; ?>

        <div class="info-message">
            Each section receives a recurring 45-minute slot. The generator avoids overlapping schedules for a shared teacher or active student. Students and teachers are linked automatically through their section assignments; regenerate after enrollment or teacher changes to refresh conflict checks.
        </div>

        <?php if ($unscheduled_count > 0): ?>
            <div class="info-message">
                <?php echo $unscheduled_count; ?> section(s) do not have a timetable slot yet. Generate the timetable to include them.
            </div>
        <?php endif; ?>

        <?php if ($table_available): ?>
            <form method="POST" class="form-actions" onsubmit="return confirm('Regenerate all section time slots? Existing timetable assignments will be replaced.');">
                <?php echo csrf_input(); ?>
                <button type="submit" name="generate_timetable" class="add-button">Generate / Regenerate Timetable</button>
            </form>
        <?php endif; ?>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Class</th>
                        <th>Section</th>
                        <th>Teacher</th>
                        <th>Active Students</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$table_available): ?>
                        <tr><td colspan="6">Timetable is unavailable until the database migration is applied.</td></tr>
                    <?php elseif (mysqli_num_rows($schedule_query) > 0): ?>
                        <?php while ($entry = mysqli_fetch_assoc($schedule_query)): ?>
                            <tr>
                                <?php if ($entry['day_of_week'] === null): ?>
                                    <td colspan="2">Not scheduled</td>
                                <?php else: ?>
                                    <td><?php echo htmlspecialchars($weekdays[(int) $entry['day_of_week']] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars(date('g:i A', strtotime($entry['start_time'])) . ' - ' . date('g:i A', strtotime($entry['end_time'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($entry['class_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($entry['section_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($entry['teacher_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $entry['active_student_count']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6">Create class sections before generating a timetable.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
