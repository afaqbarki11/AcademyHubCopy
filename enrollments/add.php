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

$classes_query = mysqli_query($conn, "
    SELECT id, class_name, batch_name
    FROM classes
    ORDER BY class_name ASC
");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_enrollment'])) {
    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
    $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
    $enrollment_date = $_POST['enrollment_date'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'Active';

    if (!$student_id || !$class_id || !in_array($status, ['Active', 'Completed', 'Dropped'], true)) {
        $error = "Please select a valid student, class, and status.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO enrollments (student_id, class_id, enrollment_date, status)
                VALUES (?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param($stmt, "iiss", $student_id, $class_id, $enrollment_date, $status);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $success = "Student enrolled in class successfully!";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $error = "This student is already enrolled in the selected class.";
            } else {
                $error = "Unable to enroll student. Please check your details.";
            }
        }
    }
}

$page_title = "AcademyHub - Enroll Student";
$topbar_title = "Enroll Student";
$topbar_subtitle = "Assign a student to a class batch";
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
                    <option value="<?php echo (int) $student['id']; ?>" <?php echo (($_POST['student_id'] ?? '') == $student['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($student['student_code'] . ' - ' . $student['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="class_id">Select Class:</label>
            <select name="class_id" id="class_id" required>
                <option value="">Select Class</option>
                <?php while ($class = mysqli_fetch_assoc($classes_query)): ?>
                    <option value="<?php echo (int) $class['id']; ?>" <?php echo (($_POST['class_id'] ?? '') == $class['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($class['class_name'] . ' - ' . $class['batch_name']); ?>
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
