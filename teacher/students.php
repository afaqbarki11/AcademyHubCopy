<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$teacher_query = mysqli_prepare($conn, "SELECT id FROM teachers WHERE user_id = ?");
mysqli_stmt_bind_param($teacher_query, "i", $user_id);
mysqli_stmt_execute($teacher_query);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($teacher_query));
mysqli_stmt_close($teacher_query);
$teacher_id = (int) ($teacher['id'] ?? 0);

$sections_query = mysqli_prepare($conn, "
    SELECT
        sections.id,
        sections.section_name,
        classes.class_name,
        users.name AS teacher_name,
        COUNT(DISTINCT CASE
            WHEN enrollments.status = 'Active' THEN enrollments.student_id
        END) AS student_count
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    LEFT JOIN teachers ON sections.teacher_id = teachers.id
    LEFT JOIN users ON teachers.user_id = users.id
    LEFT JOIN enrollments ON enrollments.section_id = sections.id
    WHERE sections.teacher_id = ?
    GROUP BY sections.id, sections.section_name, classes.class_name, users.name
    ORDER BY classes.class_name ASC, sections.section_name ASC
");
mysqli_stmt_bind_param($sections_query, "i", $teacher_id);
mysqli_stmt_execute($sections_query);
$sections = mysqli_stmt_get_result($sections_query);

$section_id = filter_input(INPUT_GET, 'section_id', FILTER_VALIDATE_INT);
$section_id = $section_id && $section_id > 0 ? $section_id : null;
$selected_section = null;
$students = false;
$section_error = '';

if (isset($_GET['section_id']) && $section_id === null) {
    $section_error = 'Invalid section selection.';
} elseif ($section_id !== null) {
    $section_access_query = mysqli_prepare($conn, "
        SELECT classes.id AS class_id, classes.class_name, sections.section_name, users.name AS teacher_name
        FROM sections
        INNER JOIN classes ON sections.class_id = classes.id
        LEFT JOIN teachers ON sections.teacher_id = teachers.id
        LEFT JOIN users ON teachers.user_id = users.id
        WHERE sections.id = ? AND sections.teacher_id = ?
    ");
    mysqli_stmt_bind_param($section_access_query, "ii", $section_id, $teacher_id);
    mysqli_stmt_execute($section_access_query);
    $selected_section = mysqli_fetch_assoc(mysqli_stmt_get_result($section_access_query));
    mysqli_stmt_close($section_access_query);

    if (!$selected_section) {
        $section_error = 'This section is not assigned to your account.';
    } else {
        $student_query = mysqli_prepare($conn, "
            SELECT
                students.id,
                students.student_code,
                users.name,
                users.email,
                classes.class_name,
                sections.section_name
            FROM enrollments
            INNER JOIN students ON enrollments.student_id = students.id
            INNER JOIN users ON students.user_id = users.id
            INNER JOIN classes ON enrollments.class_id = classes.id
            INNER JOIN sections ON enrollments.section_id = sections.id
            WHERE sections.id = ?
            AND sections.teacher_id = ?
            AND enrollments.status = 'Active'
            ORDER BY users.name ASC
        ");
        mysqli_stmt_bind_param($student_query, "ii", $section_id, $teacher_id);
        mysqli_stmt_execute($student_query);
        $students = mysqli_stmt_get_result($student_query);
    }
}

$page_title = "AcademyHub - My Students";
$topbar_title = "My Students";
$topbar_subtitle = $selected_section
    ? 'Active students in ' . $selected_section['class_name'] . ' - ' . $selected_section['section_name']
    : 'Choose one of your assigned sections to view its students';
$base_path = "../";
$active_nav = "students";

require_once "../includes/header.php";
?>

        <div class="student-container">
            <div class="page-actions">
                <h2 style="margin: 0;"><?php echo $selected_section ? 'Students in ' . htmlspecialchars($selected_section['class_name'] . ' - ' . $selected_section['section_name']) : 'My Sections'; ?></h2>
                <div class="page-actions-group">
                    <?php if ($selected_section): ?>
                        <a href="announcements.php?class_id=<?php echo (int) $selected_section['class_id']; ?>#add-student-announcement" class="add-button">Announce to This Class</a>
                        <a href="materials.php?class_id=<?php echo (int) $selected_section['class_id']; ?>#upload-material" class="add-button">Add Class Material</a>
                    <?php endif; ?>
                    <?php if ($selected_section || $section_error !== ''): ?>
                        <a href="students.php" class="back-button">All My Sections</a>
                    <?php endif; ?>
                    <a href="dashboard.php" class="back-button">Back to Dashboard</a>
                </div>
            </div>

            <?php if ($section_error !== ''): ?>
                <div class="error-message"><?php echo htmlspecialchars($section_error); ?></div>
            <?php endif; ?>

            <?php if ($section_id === null || !$selected_section): ?>
                <div class="dashboard-cards">
                    <?php if (mysqli_num_rows($sections) > 0): ?>
                        <?php while ($section = mysqli_fetch_assoc($sections)): ?>
                            <a href="students.php?section_id=<?php echo (int) $section['id']; ?>" class="dashboard-card" style="color: inherit; text-decoration: none;">
                                <h3><?php echo htmlspecialchars($section['class_name'] . ' - ' . $section['section_name']); ?></h3>
                                <p><?php echo (int) $section['student_count']; ?></p>
                                <span>Teacher: <?php echo htmlspecialchars($section['teacher_name'] ?: 'Unassigned'); ?></span>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No sections are assigned to your account yet.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="student-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Code</th>
                                <th>Student Name</th>
                                <th>Email</th>
                                <th>Class</th>
                                <th>Section</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($students && mysqli_num_rows($students) > 0): ?>
                                <?php $count = 1; ?>
                                <?php while ($student = mysqli_fetch_assoc($students)): ?>
                                    <tr>
                                        <td><?php echo $count++; ?></td>
                                        <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['section_name']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6">No active students are enrolled in this section.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

<?php require_once "../includes/footer.php"; ?>
