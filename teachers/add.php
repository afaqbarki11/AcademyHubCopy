<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = false;
$error = "";

if (isset($_POST['add_teacher'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $teacher_code = trim($_POST['teacher_code'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $qualification = trim($_POST['qualification'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $joining_date = $_POST['joining_date'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || $teacher_code === '' || $joining_date === '') {
        $error = "Please fill in all required fields with valid information.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $transaction_started = false;

        try {
            $conn->begin_transaction();
            $transaction_started = true;

            $user_query = mysqli_prepare($conn, "
                INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, 'teacher')
            ");
            mysqli_stmt_bind_param($user_query, "sss", $name, $email, $hashed_password);
            mysqli_stmt_execute($user_query);
            $user_id = mysqli_insert_id($conn);
            mysqli_stmt_close($user_query);

            $teacher_query = mysqli_prepare($conn, "
                INSERT INTO teachers (
                    user_id, teacher_code, phone, gender, qualification, specialization, address, joining_date
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param(
                $teacher_query,
                "isssssss",
                $user_id,
                $teacher_code,
                $phone,
                $gender,
                $qualification,
                $specialization,
                $address,
                $joining_date
            );
            mysqli_stmt_execute($teacher_query);
            mysqli_stmt_close($teacher_query);

            $conn->commit();
            $transaction_started = false;
            $success = true;
        } catch (Throwable $e) {
            if ($transaction_started) {
                $conn->rollback();
            }

            if ($e instanceof mysqli_sql_exception && $e->getCode() == 1062) {
                $error = "A teacher with this email or teacher code already exists.";
            } else {
                error_log("Unable to add teacher: " . $e->getMessage());
                $error = "Unable to add teacher. Please try again.";
            }
        }
    }
}

$page_title = "AcademyHub - Add Teacher";
$topbar_title = "Add New Teacher";
$topbar_subtitle = "Onboard a faculty member";
$base_path = "../";
$active_nav = "teachers";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <?php if ($success) { ?>
            <div class="success-message">Teacher added successfully!</div>
        <?php } ?>
        <?php if ($error !== "") { ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <h2 class="form-title">Add New Teacher</h2>

        <form method="POST" action="" class="student-form">
            <?php echo csrf_input(); ?>

            <label>Full Name:</label>
            <input type="text" name="name" required>

            <label>Email:</label>
            <input type="email" name="email" required>

            <label>Password:</label>
            <input type="password" name="password" minlength="8" required>

            <label>Teacher Code:</label>
            <input type="text" name="teacher_code" required>

            <label>Phone:</label>
            <input type="text" name="phone">

            <label>Gender:</label>
            <select name="gender" required>
                <option value="">Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>

            <label>Qualification:</label>
            <input type="text" name="qualification">

            <label>Specialization:</label>
            <input type="text" name="specialization">

            <label>Address:</label>
            <textarea name="address"></textarea>

            <label>Joining Date:</label>
            <input type="date" name="joining_date" required>

            <div class="form-actions">
                <button type="submit" name="add_teacher">Add Teacher</button>
                <a href="view.php" class="back-button">Back to Teachers</a>
            </div>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
