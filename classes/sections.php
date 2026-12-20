<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$class_id = filter_input(INPUT_GET, 'class_id', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
}
if (!$class_id || $class_id < 1) {
    header("Location: view.php");
    exit();
}

$class_query = mysqli_prepare($conn, "SELECT class_name FROM classes WHERE id = ?");
mysqli_stmt_bind_param($class_query, "i", $class_id);
mysqli_stmt_execute($class_query);
$class = mysqli_fetch_assoc(mysqli_stmt_get_result($class_query));
mysqli_stmt_close($class_query);
if (!$class) {
    header("Location: view.php");
    exit();
}

$success = "";
$error = "";

if (isset($_POST['add_section']) || isset($_POST['update_section'])) {
    $section_name = trim($_POST['section_name'] ?? '');
    $teacher_id = filter_input(INPUT_POST, 'teacher_id', FILTER_VALIDATE_INT);
    $teacher_id = $teacher_id && $teacher_id > 0 ? $teacher_id : null;

    if ($section_name === '') {
        $error = "Section name is required.";
    } else {
        try {
            if (isset($_POST['add_section'])) {
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO sections (class_id, section_name, teacher_id)
                    VALUES (?, ?, ?)
                ");
                mysqli_stmt_bind_param($stmt, "isi", $class_id, $section_name, $teacher_id);
            } else {
                $section_id = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);
                if (!$section_id || $section_id < 1) {
                    throw new InvalidArgumentException("Invalid section selection.");
                }
                $stmt = mysqli_prepare($conn, "
                    UPDATE sections
                    SET section_name = ?, teacher_id = ?
                    WHERE id = ? AND class_id = ?
                ");
                mysqli_stmt_bind_param($stmt, "siii", $section_name, $teacher_id, $section_id, $class_id);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $success = isset($_POST['add_section']) ? "Section added." : "Section updated.";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $error = "That section name already exists for this class.";
            } else {
                error_log("Unable to save class section: " . $e->getMessage());
                $error = "Unable to save the section. Please try again.";
            }
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
    }
}

if (isset($_POST['delete_section'])) {
    $section_id = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);
    if (!$section_id || $section_id < 1) {
        $error = "Invalid section selection.";
    } else {
        $section_check = mysqli_prepare($conn, "SELECT id FROM sections WHERE id = ? AND class_id = ?");
        mysqli_stmt_bind_param($section_check, "ii", $section_id, $class_id);
        mysqli_stmt_execute($section_check);
        $section_exists = mysqli_fetch_assoc(mysqli_stmt_get_result($section_check));
        mysqli_stmt_close($section_check);

        if (!$section_exists) {
            $error = "The selected section does not belong to this class.";
        } else {
            $enrollment_check = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM enrollments WHERE section_id = ?");
            mysqli_stmt_bind_param($enrollment_check, "i", $section_id);
            mysqli_stmt_execute($enrollment_check);
            $enrollment_count = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($enrollment_check))['total'];
            mysqli_stmt_close($enrollment_check);

            if ($enrollment_count > 0) {
                $error = "Move or remove this section's student enrollments before deleting it.";
            } else {
                $delete_stmt = mysqli_prepare($conn, "DELETE FROM sections WHERE id = ? AND class_id = ?");
                mysqli_stmt_bind_param($delete_stmt, "ii", $section_id, $class_id);
                mysqli_stmt_execute($delete_stmt);
                mysqli_stmt_close($delete_stmt);
                $success = "Section deleted.";
            }
        }
    }
}

$teachers_query = mysqli_query($conn, "
    SELECT teachers.id, teachers.teacher_code, users.name
    FROM teachers
    INNER JOIN users ON teachers.user_id = users.id
    ORDER BY users.name ASC
");
$sections_query = mysqli_prepare($conn, "
    SELECT
        sections.id,
        sections.section_name,
        sections.teacher_id,
        teachers.teacher_code,
        users.name AS teacher_name,
        (SELECT COUNT(*) FROM enrollments WHERE enrollments.section_id = sections.id) AS student_count
    FROM sections
    LEFT JOIN teachers ON sections.teacher_id = teachers.id
    LEFT JOIN users ON teachers.user_id = users.id
    WHERE sections.class_id = ?
    ORDER BY sections.section_name ASC
");
mysqli_stmt_bind_param($sections_query, "i", $class_id);
mysqli_stmt_execute($sections_query);
$sections = mysqli_stmt_get_result($sections_query);

$page_title = "AcademyHub - Class Sections";
$topbar_title = "Manage Sections";
$topbar_subtitle = "Create class sections and assign each one to a teacher";
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;"><?php echo htmlspecialchars($class['class_name']); ?> Sections</h2>
            <a href="view.php" class="back-button">Back to Classes</a>
        </div>

        <?php if ($success !== ''): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <h3 class="form-title">Add Section</h3>
        <form method="POST" class="student-form">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="class_id" value="<?php echo (int) $class_id; ?>">

            <label for="new_section_name">Section Name:</label>
            <input id="new_section_name" type="text" name="section_name" required>

            <label for="new_teacher_id">Teacher:</label>
            <select id="new_teacher_id" name="teacher_id">
                <option value="">Unassigned</option>
                <?php while ($teacher = mysqli_fetch_assoc($teachers_query)): ?>
                    <option value="<?php echo (int) $teacher['id']; ?>">
                        <?php echo htmlspecialchars($teacher['name'] . ' (' . $teacher['teacher_code'] . ')'); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <button type="submit" name="add_section">Add Section</button>
        </form>

        <h3 class="form-title">Existing Sections</h3>
        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>Section</th>
                        <th>Teacher</th>
                        <th>Enrolled Students</th>
                        <th>Save</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($sections) > 0): ?>
                        <?php while ($section = mysqli_fetch_assoc($sections)): ?>
                            <tr>
                                <td>
                                    <form id="update-section-<?php echo (int) $section['id']; ?>" method="POST">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="class_id" value="<?php echo (int) $class_id; ?>">
                                        <input type="hidden" name="section_id" value="<?php echo (int) $section['id']; ?>">
                                        <input
                                            type="text"
                                            name="section_name"
                                            class="section-edit-control"
                                            aria-label="Section name"
                                            value="<?php echo htmlspecialchars($section['section_name']); ?>"
                                            required
                                        >
                                    </form>
                                </td>
                                <td>
                                    <select
                                        name="teacher_id"
                                        aria-label="Teacher"
                                        form="update-section-<?php echo (int) $section['id']; ?>"
                                    >
                                        <option value="">Unassigned</option>
                                        <?php mysqli_data_seek($teachers_query, 0); ?>
                                        <?php while ($teacher = mysqli_fetch_assoc($teachers_query)): ?>
                                            <option value="<?php echo (int) $teacher['id']; ?>" <?php echo ((string) ($section['teacher_id'] ?? '') === (string) $teacher['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($teacher['name'] . ' (' . $teacher['teacher_code'] . ')'); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </td>
                                <td><?php echo (int) $section['student_count']; ?></td>
                                <td><button type="submit" name="update_section" form="update-section-<?php echo (int) $section['id']; ?>" class="edit-button">Save</button></td>
                                <td>
                                    <form method="POST">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="class_id" value="<?php echo (int) $class_id; ?>">
                                        <input type="hidden" name="section_id" value="<?php echo (int) $section['id']; ?>">
                                        <button type="submit" name="delete_section" class="delete-button">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No sections have been created for this class.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
