<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin', 'teacher');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = false;
$error = "";
$teacher_id = null;
if ($_SESSION['role'] === 'teacher') {
    $teacher_query = mysqli_prepare($conn, "SELECT id FROM teachers WHERE user_id = ?");
    $user_id = (int) $_SESSION['user_id'];
    mysqli_stmt_bind_param($teacher_query, "i", $user_id);
    mysqli_stmt_execute($teacher_query);
    $teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($teacher_query));
    mysqli_stmt_close($teacher_query);
    $teacher_id = (int) ($teacher['id'] ?? 0);
}

$sections_sql = "
    SELECT sections.id, sections.section_name, classes.class_name
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
";
if ($teacher_id !== null) {
    $sections_sql .= " WHERE sections.teacher_id = ?";
}
$sections_sql .= " ORDER BY classes.class_name ASC, sections.section_name ASC";
$sections_query = mysqli_prepare($conn, $sections_sql);
if ($teacher_id !== null) {
    mysqli_stmt_bind_param($sections_query, "i", $teacher_id);
}
mysqli_stmt_execute($sections_query);
$sections = mysqli_stmt_get_result($sections_query);

if (isset($_POST['add_student'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $student_code = trim($_POST['student_code'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $address = trim($_POST['address'] ?? '');
    $admission_date = $_POST['admission_date'] ?? '';
    $section_id = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);
    $class_id = 0;
    $section = null;
    if ($section_id && $section_id > 0) {
        $section_sql = "SELECT class_id FROM sections WHERE id = ?";
        if ($teacher_id !== null) {
            $section_sql .= " AND teacher_id = ?";
        }
        $section_query = mysqli_prepare($conn, $section_sql);
        if ($teacher_id !== null) {
            mysqli_stmt_bind_param($section_query, "ii", $section_id, $teacher_id);
        } else {
            mysqli_stmt_bind_param($section_query, "i", $section_id);
        }
        mysqli_stmt_execute($section_query);
        $section = mysqli_fetch_assoc(mysqli_stmt_get_result($section_query));
        mysqli_stmt_close($section_query);
        $class_id = (int) ($section['class_id'] ?? 0);
    }

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || $student_code === '' || $admission_date === '' || !$section_id || $section_id < 1 || !$class_id) {
        $error = "Please fill in all required fields with valid information.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $transaction_started = false;

        try {
            $conn->begin_transaction();
            $transaction_started = true;

            $user_query = mysqli_prepare($conn, "
                INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, 'student')
            ");
            mysqli_stmt_bind_param($user_query, "sss", $name, $email, $hashed_password);
            mysqli_stmt_execute($user_query);
            $user_id = mysqli_insert_id($conn);
            mysqli_stmt_close($user_query);

            $student_query = mysqli_prepare($conn, "
                INSERT INTO students (
                    user_id, student_code, phone, gender, date_of_birth, address, admission_date
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param(
                $student_query,
                "issssss",
                $user_id,
                $student_code,
                $phone,
                $gender,
                $date_of_birth,
                $address,
                $admission_date
            );
            mysqli_stmt_execute($student_query);
            $student_id = mysqli_insert_id($conn);
            mysqli_stmt_close($student_query);

            $enrollment_query = mysqli_prepare($conn, "
                INSERT INTO enrollments (student_id, class_id, section_id, enrollment_date, status)
                VALUES (?, ?, ?, ?, 'Active')
            ");
            mysqli_stmt_bind_param($enrollment_query, "iiis", $student_id, $class_id, $section_id, $admission_date);
            mysqli_stmt_execute($enrollment_query);
            mysqli_stmt_close($enrollment_query);

            $conn->commit();
            $transaction_started = false;
            $success = true;
        } catch (Throwable $e) {
            if ($transaction_started) {
                $conn->rollback();
            }

            if ($e instanceof mysqli_sql_exception && $e->getCode() == 1062) {
                $error = "A student with this email or student code already exists.";
            } else {
                error_log("Unable to add student: " . $e->getMessage());
                $error = "Unable to add student. Please try again.";
            }
        }
    }
}

$page_title = "AcademyHub - Add Student";
$topbar_title = "Add New Student";
$topbar_subtitle = "Create a student profile and portal account";
$base_path = "../";
$active_nav = "students";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success) { ?>
            <div class="success-message">Student added successfully!</div>
        <?php } ?>
        <?php if ($error !== "") { ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <h2 class="form-title">Add New Student</h2>

        <form method="POST" action="" class="student-form">
            <?php echo csrf_input(); ?>

            <label>Full Name:</label>
            <input type="text" name="name" required>

            <label>Email:</label>
            <input type="email" name="email" required>

            <label>Password:</label>
            <input type="password" name="password" minlength="8" required>

            <label>Student Code:</label>
            <input type="text" name="student_code" required>

            <label>Phone:</label>
            <input type="text" name="phone">

            <label>Gender:</label>
            <select name="gender" required>
                <option value="">Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>

            <label>Date of Birth:</label>
            <input type="date" name="date_of_birth">

            <label>Address:</label>
            <textarea name="address"></textarea>

            <label>Admission Date:</label>
            <input type="date" name="admission_date" required>

            <label for="section_id">Section:</label>
            <select id="section_id" name="section_id" required>
                <option value="">Select Section</option>
                <?php while ($section = mysqli_fetch_assoc($sections)): ?>
                    <option value="<?php echo (int) $section['id']; ?>" <?php echo (($_POST['section_id'] ?? '') == $section['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($section['class_name'] . ' - ' . $section['section_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <div class="form-actions">
                <button type="submit" name="add_student" <?php echo mysqli_num_rows($sections) === 0 ? 'disabled' : ''; ?>>Add Student</button>
                <a href="<?php echo $_SESSION['role'] === 'teacher' ? '../teacher/students.php' : 'view.php'; ?>" class="back-button">Back to Students</a>
            </div>
            <?php if (mysqli_num_rows($sections) === 0): ?>
                <div class="error-message"><?php echo $_SESSION['role'] === 'teacher' ? 'You need an assigned section before adding a student.' : 'Create a class and section before adding a student.'; ?></div>
            <?php endif; ?>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
