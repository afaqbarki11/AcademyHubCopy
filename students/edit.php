<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";
?>

<?php
if (isset($_POST['update_student'])) {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $student_code = $_POST['student_code'];
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $address = $_POST['address'];
    $admission_date = $_POST['admission_date'];

    $student_id = $_GET['id'];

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

$success = true;

}
if (isset($_GET['id'])) {

    $student_id = $_GET['id'];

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

    $result = mysqli_stmt_get_result($query);
    $student = mysqli_fetch_assoc($result);

    if (!$student) {
        die("Student not found.");
    }

} else {
    die("Student ID is missing.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

   <div class="student-container">

   <?php if (isset($success)) { ?>
    <div class="success-message">Student updated successfully!</div>
<?php } ?>

    <h2 class="form-title">Edit Student</h2>

    <form method="POST" action="" class="student-form">
       <?php echo csrf_input(); ?>

        <label>Full Name:</label><br>
        <input type="text" name="name"
        value="<?php echo htmlspecialchars($student['name']); ?>" required>
        <br><br>

        <label>Email:</label><br>
        <input type="email" name="email"
        value="<?php echo htmlspecialchars($student['email']); ?>" required>
        <br><br>

        <label>Student Code:</label><br>
        <input type="text" name="student_code"
        value="<?php echo htmlspecialchars($student['student_code']); ?>" required>
        <br><br>

        <label>Phone:</label><br>
        <input type="text" name="phone"
        value="<?php echo htmlspecialchars($student['phone']); ?>">
        <br><br>

        <label>Gender:</label><br>
        <select name="gender" required>
            <option value="Male" <?php if($student['gender'] == 'Male') echo 'selected'; ?>>Male</option>
            <option value="Female" <?php if($student['gender'] == 'Female') echo 'selected'; ?>>Female</option>
            <option value="Other" <?php if($student['gender'] == 'Other') echo 'selected'; ?>>Other</option>
        </select>
        <br><br>

        <label>Date of Birth:</label><br>
        <input type="date" name="date_of_birth"
        value="<?php echo htmlspecialchars($student['date_of_birth'] ?? ''); ?>">
        <br><br>

        <label>Address:</label><br>
        <textarea name="address"><?php echo htmlspecialchars($student['address']); ?></textarea>
        <br><br>

        <label>Admission Date:</label><br>
        <input type="date" name="admission_date"
        value="<?php echo htmlspecialchars($student['admission_date']); ?>" required>
        <br><br>

        <button type="submit" name="update_student">Update Student</button>
    </form>
</div>
</body>
</html>