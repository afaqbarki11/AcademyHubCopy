<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$student_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$student_id) {
    die("Invalid Student ID.");
}

$success = false;
$error = "";

if (isset($_POST['update_student'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $student_code = trim($_POST['student_code'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $address = trim($_POST['address'] ?? '');
    $admission_date = $_POST['admission_date'] ?? '';

    try {
        $update_query = mysqli_prepare($conn, "
            UPDATE users
            INNER JOIN students ON users.id = students.user_id
            SET
                users.name = ?,
                users.email = ?,
                students.student_code = ?,
                students.phone = ?,
                students.gender = ?,
                students.date_of_birth = ?,
                students.address = ?,
                students.admission_date = ?
            WHERE students.id = ?
        ");
        mysqli_stmt_bind_param(
            $update_query,
            "ssssssssi",
            $name,
            $email,
            $student_code,
            $phone,
            $gender,
            $date_of_birth,
            $address,
            $admission_date,
            $student_id
        );
        mysqli_stmt_execute($update_query);
        mysqli_stmt_close($update_query);
        $success = true;
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $error = "Email or Student Code is already in use by another account.";
        } else {
            $error = "Unable to update student details.";
        }
    }
}

$query = mysqli_prepare($conn, "
    SELECT
        students.id,
        students.student_code,
        students.phone,
        students.gender,
        students.date_of_birth,
        students.address,
        students.admission_date,
        users.name,
        users.email
    FROM students
    INNER JOIN users ON students.user_id = users.id
    WHERE students.id = ?
");
mysqli_stmt_bind_param($query, "i", $student_id);
mysqli_stmt_execute($query);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
mysqli_stmt_close($query);

if (!$student) {
    die("Student not found.");
}

$page_title = "AcademyHub - Edit Student";
$topbar_title = "Edit Student";
$topbar_subtitle = "Update student personal and enrollment details";
$base_path = "../";
$active_nav = "students";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success) { ?>
            <div class="success-message">Student updated successfully!</div>
        <?php } ?>
        <?php if ($error !== "") { ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <h2 class="form-title">Edit Student</h2>

        <form method="POST" action="" class="student-form">
            <?php echo csrf_input(); ?>

            <label>Full Name:</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required>

            <label>Email:</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required>

            <label>Student Code:</label>
            <input type="text" name="student_code" value="<?php echo htmlspecialchars($student['student_code']); ?>" required>

            <label>Phone:</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>">

            <label>Gender:</label>
            <select name="gender" required>
                <option value="Male" <?php if ($student['gender'] == 'Male') echo 'selected'; ?>>Male</option>
                <option value="Female" <?php if ($student['gender'] == 'Female') echo 'selected'; ?>>Female</option>
                <option value="Other" <?php if ($student['gender'] == 'Other') echo 'selected'; ?>>Other</option>
            </select>

            <label>Date of Birth:</label>
            <input type="date" name="date_of_birth" value="<?php echo htmlspecialchars($student['date_of_birth'] ?? ''); ?>">

            <label>Address:</label>
            <textarea name="address"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>

            <label>Admission Date:</label>
            <input type="date" name="admission_date" value="<?php echo htmlspecialchars($student['admission_date']); ?>" required>

            <div class="form-actions">
                <button type="submit" name="update_student">Update Student</button>
                <a href="view.php" class="back-button">Back to Students</a>
            </div>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
