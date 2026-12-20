<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_teacher'])) {
    $section_id = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);
    $teacher_id = filter_input(INPUT_POST, 'teacher_id', FILTER_VALIDATE_INT);

    if (!$section_id || $section_id < 1 || !$teacher_id || $teacher_id < 1) {
        $error = 'Please select a valid section and teacher.';
    } else {
        try {
            $section_check = mysqli_prepare($conn, "SELECT id FROM sections WHERE id = ?");
            mysqli_stmt_bind_param($section_check, "i", $section_id);
            mysqli_stmt_execute($section_check);
            $section_exists = mysqli_fetch_assoc(mysqli_stmt_get_result($section_check));
            mysqli_stmt_close($section_check);

            if (!$section_exists) {
                $error = 'The selected section does not exist.';
            } else {
                $teacher_check = mysqli_prepare($conn, "SELECT id FROM teachers WHERE id = ?");
                mysqli_stmt_bind_param($teacher_check, "i", $teacher_id);
                mysqli_stmt_execute($teacher_check);
                $teacher_exists = mysqli_fetch_assoc(mysqli_stmt_get_result($teacher_check));
                mysqli_stmt_close($teacher_check);
                if (!$teacher_exists) {
                    throw new InvalidArgumentException('The selected teacher does not exist.');
                }

                $assignment = mysqli_prepare($conn, "UPDATE sections SET teacher_id = ? WHERE id = ?");
                mysqli_stmt_bind_param($assignment, "ii", $teacher_id, $section_id);
                mysqli_stmt_execute($assignment);
                mysqli_stmt_close($assignment);
                $success = 'Teacher assignment saved.';
            }
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        } catch (mysqli_sql_exception $e) {
            error_log("Unable to assign teacher to section: " . $e->getMessage());
            $error = 'Unable to save the teacher assignment. Please try again.';
        }
    }
}

$sections_query = mysqli_query($conn, "
    SELECT
        sections.id,
        sections.section_name,
        sections.teacher_id,
        classes.class_name,
        teachers.teacher_code,
        users.name AS teacher_name
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    LEFT JOIN teachers ON sections.teacher_id = teachers.id
    LEFT JOIN users ON teachers.user_id = users.id
    ORDER BY classes.class_name ASC, sections.section_name ASC
");
$teachers_query = mysqli_query($conn, "
    SELECT teachers.id, teachers.teacher_code, users.name
    FROM teachers
    INNER JOIN users ON teachers.user_id = users.id
    ORDER BY users.name ASC
");

$page_title = "AcademyHub - Assign Teachers";
$topbar_title = "Assign Teacher to Section";
$topbar_subtitle = "Choose a section and assign its teacher";
$base_path = "../";
$active_nav = "section_teachers";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Assign Teacher to Section</h2>
            <a href="dashboard.php" class="back-button">Back to Dashboard</a>
        </div>

        <?php if ($success !== ''): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="student-form">
            <?php echo csrf_input(); ?>

            <label for="section_id">Section:</label>
            <select id="section_id" name="section_id" required>
                <option value="">Select Section</option>
                <?php while ($section = mysqli_fetch_assoc($sections_query)): ?>
                    <option value="<?php echo (int) $section['id']; ?>" <?php echo (string) ($_POST['section_id'] ?? '') === (string) $section['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(
                            $section['class_name'] . ' - ' . $section['section_name']
                            . ' (currently: ' . ($section['teacher_name'] ?: 'Unassigned') . ')'
                        ); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="teacher_id">Teacher:</label>
            <select id="teacher_id" name="teacher_id" required>
                <option value="">Select Teacher</option>
                <?php while ($teacher = mysqli_fetch_assoc($teachers_query)): ?>
                    <option value="<?php echo (int) $teacher['id']; ?>" <?php echo (string) ($_POST['teacher_id'] ?? '') === (string) $teacher['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($teacher['name'] . ' (' . $teacher['teacher_code'] . ')'); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <div class="form-actions">
                <button type="submit" name="assign_teacher" <?php echo mysqli_num_rows($sections_query) === 0 || mysqli_num_rows($teachers_query) === 0 ? 'disabled' : ''; ?>>Assign Teacher</button>
            </div>
            <?php if (mysqli_num_rows($sections_query) === 0): ?>
                <div class="error-message">Create a section before assigning a teacher.</div>
            <?php elseif (mysqli_num_rows($teachers_query) === 0): ?>
                <div class="error-message">Add a teacher account before assigning a section.</div>
            <?php endif; ?>
        </form>

        <h3 class="form-title">Current Section Assignments</h3>
        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr><th>Class</th><th>Section</th><th>Assigned Teacher</th></tr>
                </thead>
                <tbody>
                    <?php mysqli_data_seek($sections_query, 0); ?>
                    <?php if (mysqli_num_rows($sections_query) > 0): ?>
                        <?php while ($section = mysqli_fetch_assoc($sections_query)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($section['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($section['section_name']); ?></td>
                                <td><?php echo htmlspecialchars($section['teacher_name'] ? $section['teacher_name'] . ' (' . $section['teacher_code'] . ')' : 'Unassigned'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3">No sections have been created yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
