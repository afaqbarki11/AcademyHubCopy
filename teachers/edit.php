
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

if (isset($_POST['update_teacher'])) {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $teacher_code = $_POST['teacher_code'];
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $qualification = $_POST['qualification'];
    $specialization = $_POST['specialization'];
    $address = $_POST['address'];
    $joining_date = $_POST['joining_date'];

    $teacher_id = $_GET['id'];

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

    $success = true;
}

if (isset($_GET['id'])) {

    $teacher_id = $_GET['id'];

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

    $result = mysqli_stmt_get_result($query);
    $teacher = mysqli_fetch_assoc($result);

    if (!$teacher) {
        die("Teacher not found.");
    }

} else {
    die("Teacher ID is missing.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Teacher - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <?php if (isset($success)) { ?>
            <div class="success-message">Teacher updated successfully!</div>
        <?php } ?>

        <h2 class="form-title">Edit Teacher</h2>

        <form method="POST" action="" class="student-form">
           <?php echo csrf_input(); ?>

            <label>Full Name:</label>
            <input type="text" name="name"
            value="<?php echo htmlspecialchars($teacher['name']); ?>" required>

            <label>Email:</label>
            <input type="email" name="email"
            value="<?php echo htmlspecialchars($teacher['email']); ?>" required>

            <label>Teacher Code:</label>
            <input type="text" name="teacher_code"
            value="<?php echo htmlspecialchars($teacher['teacher_code']); ?>" required>

            <label>Phone:</label>
            <input type="text" name="phone"
            value="<?php echo htmlspecialchars($teacher['phone'] ?? ''); ?>">

            <label>Gender:</label>
            <select name="gender" required>
                <option value="Male" <?php if($teacher['gender'] == 'Male') echo 'selected'; ?>>Male</option>
                <option value="Female" <?php if($teacher['gender'] == 'Female') echo 'selected'; ?>>Female</option>
                <option value="Other" <?php if($teacher['gender'] == 'Other') echo 'selected'; ?>>Other</option>
            </select>

            <label>Qualification:</label>
            <input type="text" name="qualification"
            value="<?php echo htmlspecialchars($teacher['qualification'] ?? ''); ?>">

            <label>Specialization:</label>
            <input type="text" name="specialization"
            value="<?php echo htmlspecialchars($teacher['specialization'] ?? ''); ?>">

            <label>Address:</label>
            <textarea name="address"><?php echo htmlspecialchars($teacher['address'] ?? ''); ?></textarea>

            <label>Joining Date:</label>
            <input type="date" name="joining_date"
            value="<?php echo htmlspecialchars($teacher['joining_date']); ?>" required>

            <button type="submit" name="update_teacher">Update Teacher</button>

        </form>

    </div>

</body>
</html>
