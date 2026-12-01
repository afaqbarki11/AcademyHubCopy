
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$student_query = mysqli_query($conn, "
    SELECT 
        students.id,
        students.student_code,
        users.name,
        users.email,
        students.phone,
        students.gender,
        students.admission_date
    FROM students
    INNER JOIN users ON students.user_id = users.id
    ORDER BY students.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Students</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>
     <div class="student-container">

    <h2>Student Management</h2>
   <a href="add.php" class="add-button">+ Add New Student</a>
   
<div class="table-wrapper">
     <table class="student-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Student Code</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Gender</th>
            <th>Admission Date</th>
            <th>Actions</th>
        </tr>
     </thead>
    <tbody>
        
<?php if (mysqli_num_rows($student_query) > 0) { ?>

    <?php while ($student = mysqli_fetch_assoc($student_query)) { ?>
        <tr>
            <td><?php echo $student['id']; ?></td>
            <td><?php echo htmlspecialchars($student['student_code']); ?></td>
            <td><?php echo htmlspecialchars($student['name']); ?></td>
            <td><?php echo htmlspecialchars($student['email']); ?></td>
            <td><?php echo htmlspecialchars($student['phone'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($student['gender']); ?></td>
            <td><?php echo htmlspecialchars($student['admission_date']); ?></td>
            <td>
            <a href="edit.php?id=<?php echo $student['id']; ?>" class="edit-button">Edit</a>

          <a href="delete.php?id=<?php echo $student['id']; ?>" class="delete-button">Delete</a>
            </td>
        </tr>
    <?php } ?>

<?php } else { ?>

    <tr>
        <td colspan="8">No students found.</td>
    </tr>

<?php } ?>

    </tbody>
</table>

 </div>

</body>
</html>
