
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (isset($_POST['add_teacher'])) {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $teacher_code = $_POST['teacher_code'];
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $qualification = $_POST['qualification'];
    $specialization = $_POST['specialization'];
    $address = $_POST['address'];
    $joining_date = $_POST['joining_date'];

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {

        $conn->begin_transaction();

        $user_query = mysqli_prepare($conn, "
            INSERT INTO users (name, email, password, role)
            VALUES (?, ?, ?, 'teacher')
        ");

        mysqli_stmt_bind_param(
            $user_query,
            "sss",
            $name,
            $email,
            $hashed_password
        );

        mysqli_stmt_execute($user_query);

        $user_id = mysqli_insert_id($conn);

        $teacher_query = mysqli_prepare($conn, "
            INSERT INTO teachers (
                user_id,
                teacher_code,
                phone,
                gender,
                qualification,
                specialization,
                address,
                joining_date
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

        $conn->commit();

        $success = true;

    } catch (Throwable $e) {

        $conn->rollback();

        echo "<p style='color:red;'>Error: "
            . htmlspecialchars($e->getMessage())
            . "</p>";

    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Add Teacher</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <?php if (isset($success)) { ?>
            <div class="success-message">
                Teacher added successfully!
            </div>
        <?php } ?>

        <h2 class="form-title">Add New Teacher</h2>

        <form method="POST" action="" class="student-form">
           <?php echo csrf_input(); ?>

            <label>Full Name:</label>
            <input type="text" name="name" required>

            <label>Email:</label>
            <input type="email" name="email" required>

            <label>Password:</label>
            <input type="password" name="password" required>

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

            <button type="submit" name="add_teacher">
                Add Teacher
            </button>

        </form>

    </div>

</body>
</html>
