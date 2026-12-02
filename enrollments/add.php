<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = "";
$error = "";

$students_query = mysqli_query($conn, "
    SELECT students.id, students.student_code, users.name
    FROM students
    INNER JOIN users ON students.user_id = users.id
    ORDER BY users.name ASC
");

$selected_student_id = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
$selected_student_id = $selected_student_id && $selected_student_id > 0 ? $selected_student_id : 0;

$sections_query = mysqli_query($conn, "
    SELECT sections.id, sections.section_name, classes.class_name
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    ORDER BY classes.class_name ASC, sections.section_name ASC
");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_enrollment'])) {
    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
    $section_id = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);
    $enrollment_date = $_POST['enrollment_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'Active';

    if (!$student_id || !$section_id || !in_array($status, ['Active', 'Completed', 'Dropped'], true)) {
        $error = "Please select a valid student, class section, and status.";
    } else {
        try {
            $section_query = mysqli_prepare($conn, "SELECT class_id FROM sections WHERE id = ?");
            mysqli_stmt_bind_param($section_query, "i", $section_id);
            mysqli_stmt_execute($section_query);
            $section = mysqli_fetch_assoc(mysqli_stmt_get_result($section_query));
            mysqli_stmt_close($section_query);

            if (!$section) {
                throw new InvalidArgumentException("The selected section does not exist.");
            }
            $class_id = (int) $section['class_id'];

            $stmt = mysqli_prepare($conn, "
                INSERT INTO enrollments (student_id, class_id, section_id, enrollment_date, status)
                VALUES (?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param($stmt, "iiiss", $student_id, $class_id, $section_id, $enrollment_date, $status);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $success = "Student enrolled in class section successfully!";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $error = "This student is already enrolled in the selected class.";
            } else {
                $error = "Unable to enroll student. Please check your details.";
            }
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
    }
}

$page_title = "AcademyHub - Enroll Student";
$topbar_title = "Enroll Student";
$topbar_subtitle = "Assign a student to a class section";
$base_path = "../";
$active_nav = "enrollments";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <h2 class="form-title">Enroll Student in Class</h2>

        <?php if ($success !== ""): ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="student-form">
            <?php echo csrf_input(); ?>

            <label for="student_id">Select Student:</label>
            <select name="student_id" id="student_id" required>
                <option value="">Select Student</option>
                <?php while ($student = mysqli_fetch_assoc($students_query)): ?>
                    <option value="<?php echo (int) $student['id']; ?>" <?php echo ((string) ($_POST['student_id'] ?? $selected_student_id) === (string) $student['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($student['student_code'] . ' - ' . $student['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="section_id">Select Class and Section:</label>
            <select name="section_id" id="section_id" required>
                <option value="">Select Class and Section</option>
                <?php while ($section = mysqli_fetch_assoc($sections_query)): ?>
                    <option value="<?php echo (int) $section['id']; ?>" <?php echo (($_POST['section_id'] ?? '') == $section['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($section['class_name'] . ' - ' . $section['section_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="enrollment_date">Enrollment Date:</label>
            <input type="date" id="enrollment_date" name="enrollment_date" value="<?php echo htmlspecialchars($_POST['enrollment_date'] ?? date('Y-m-d')); ?>" required>

            <label for="status">Status:</label>
            <select name="status" id="status" required>
                <option value="Active">Active</option>
                <option value="Completed">Completed</option>
                <option value="Dropped">Dropped</option>
            </select>

            <div class="form-actions">
                <button type="submit" name="add_enrollment">Enroll Student</button>
                <a href="view.php" class="back-button">Back to Enrollments</a>
            </div>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
