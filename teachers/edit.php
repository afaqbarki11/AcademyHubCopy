<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$teacher_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$teacher_id) {
    die("Invalid Teacher ID.");
}

$success = false;
$error = "";

if (isset($_POST['update_teacher'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $teacher_code = trim($_POST['teacher_code'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $qualification = trim($_POST['qualification'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $joining_date = $_POST['joining_date'] ?? '';

    try {
        $update_query = mysqli_prepare($conn, "
            UPDATE users
            INNER JOIN teachers ON users.id = teachers.user_id
            SET
                users.name = ?,
                users.email = ?,
                teachers.teacher_code = ?,
                teachers.phone = ?,
                teachers.gender = ?,
                teachers.qualification = ?,
                teachers.specialization = ?,
                teachers.address = ?,
                teachers.joining_date = ?
            WHERE teachers.id = ?
        ");
        mysqli_stmt_bind_param(
            $update_query,
            "sssssssssi",
            $name,
            $email,
            $teacher_code,
            $phone,
            $gender,
            $qualification,
            $specialization,
            $address,
            $joining_date,
            $teacher_id
        );
        mysqli_stmt_execute($update_query);
        mysqli_stmt_close($update_query);
        $success = true;
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $error = "Email or Teacher Code is already in use by another account.";
        } else {
            $error = "Unable to update teacher details.";
        }
    }
}

$query = mysqli_prepare($conn, "
    SELECT
        teachers.id,
        teachers.teacher_code,
        teachers.phone,
        teachers.gender,
        teachers.qualification,
        teachers.specialization,
        teachers.address,
        teachers.joining_date,
        users.name,
        users.email
    FROM teachers
    INNER JOIN users ON teachers.user_id = users.id
    WHERE teachers.id = ?
");
mysqli_stmt_bind_param($query, "i", $teacher_id);
mysqli_stmt_execute($query);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
mysqli_stmt_close($query);

if (!$teacher) {
    die("Teacher not found.");
}

$page_title = "AcademyHub - Edit Teacher";
$topbar_title = "Edit Teacher";
$topbar_subtitle = "Update faculty profile and details";
$base_path = "../";
$active_nav = "teachers";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success) { ?>
            <div class="success-message">Teacher updated successfully!</div>
        <?php } ?>
        <?php if ($error !== "") { ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <h2 class="form-title">Edit Teacher</h2>

        <form method="POST" action="" class="student-form">
            <?php echo csrf_input(); ?>

            <label>Full Name:</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($teacher['name']); ?>" required>

            <label>Email:</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>

            <label>Teacher Code:</label>
            <input type="text" name="teacher_code" value="<?php echo htmlspecialchars($teacher['teacher_code']); ?>" required>

            <label>Phone:</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($teacher['phone'] ?? ''); ?>">

            <label>Gender:</label>
            <select name="gender" required>
                <option value="Male" <?php if ($teacher['gender'] == 'Male') echo 'selected'; ?>>Male</option>
                <option value="Female" <?php if ($teacher['gender'] == 'Female') echo 'selected'; ?>>Female</option>
                <option value="Other" <?php if ($teacher['gender'] == 'Other') echo 'selected'; ?>>Other</option>
            </select>

            <label>Qualification:</label>
            <input type="text" name="qualification" value="<?php echo htmlspecialchars($teacher['qualification'] ?? ''); ?>">

            <label>Specialization:</label>
            <input type="text" name="specialization" value="<?php echo htmlspecialchars($teacher['specialization'] ?? ''); ?>">

            <label>Address:</label>
            <textarea name="address"><?php echo htmlspecialchars($teacher['address'] ?? ''); ?></textarea>

            <label>Joining Date:</label>
            <input type="date" name="joining_date" value="<?php echo htmlspecialchars($teacher['joining_date']); ?>" required>

            <div class="form-actions">
                <button type="submit" name="update_teacher">Update Teacher</button>
                <a href="view.php" class="back-button">Back to Teachers</a>
            </div>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
