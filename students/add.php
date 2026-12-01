<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (isset($_POST['add_student'])) {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $student_code = $_POST['student_code'];
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $address = $_POST['address'];
    $admission_date = $_POST['admission_date'];
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
   try {

    $conn->begin_transaction();
   $user_query = mysqli_prepare($conn, "
    INSERT INTO users (name, email, password, role)
    VALUES (?, ?, ?, 'student')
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

$student_query = mysqli_prepare($conn, "
    INSERT INTO students (
        user_id,
        student_code,
        phone,
        gender,
        date_of_birth,
        address,
        admission_date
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
    <title>AcademyHub - Add Student</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>
     
     <div class="student-container">

     <?php if (isset($success)) { ?>
    <div class="success-message">Student added successfully!</div>
<?php } ?>
     
    <h2 class="form-title">Add New Student</h2>

    <form method="POST" action="" class="student-form">
        <?php echo csrf_input(); ?>

    <label>Full Name:</label><br>
    <input type="text" name="name" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email" required><br><br>

    <label>Password:</label><br>
    <input type="password" name="password" required><br><br>

    <label>Student Code:</label><br>
    <input type="text" name="student_code" required><br><br>

    <label>Phone:</label><br>
    <input type="text" name="phone"><br><br>

    <label>Gender:</label><br>
    <select name="gender" required>
        <option value="">Select Gender</option>
        <option value="Male">Male</option>
        <option value="Female">Female</option>
        <option value="Other">Other</option>
    </select><br><br>

    <label>Date of Birth:</label><br>
    <input type="date" name="date_of_birth"><br><br>

    <label>Address:</label><br>
    <textarea name="address"></textarea><br><br>

    <label>Admission Date:</label><br>
    <input type="date" name="admission_date" required><br><br>

    <button type="submit" name="add_student">Add Student</button>

</form>
  
  </div>
</body>
</html>