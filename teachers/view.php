
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$teacher_query = mysqli_query($conn, "
    SELECT 
        teachers.id,
        teachers.teacher_code,
        users.name,
        users.email,
        teachers.phone,
        teachers.gender,
        teachers.qualification,
        teachers.specialization,
        teachers.joining_date
    FROM teachers
    INNER JOIN users ON teachers.user_id = users.id
    ORDER BY teachers.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Teachers</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <h2>Teacher Management</h2>

        <a href="add.php" class="add-button">+ Add New Teacher</a>

        <div class="table-wrapper">

            <table class="student-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Teacher Code</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Gender</th>
                        <th>Qualification</th>
                        <th>Specialization</th>
                        <th>Joining Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($teacher_query) > 0) { ?>

                        <?php while ($teacher = mysqli_fetch_assoc($teacher_query)) { ?>

                            <tr>
                                <td><?php echo $teacher['id']; ?></td>

                                <td><?php echo htmlspecialchars($teacher['teacher_code']); ?></td>

                                <td><?php echo htmlspecialchars($teacher['name']); ?></td>

                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>

                                <td><?php echo htmlspecialchars($teacher['phone'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($teacher['gender']); ?></td>

                                <td><?php echo htmlspecialchars($teacher['qualification'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($teacher['specialization'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($teacher['joining_date']); ?></td>

                                <td>
                                    <a href="edit.php?id=<?php echo $teacher['id']; ?>" class="edit-button">Edit</a>

                                    <a href="delete.php?id=<?php echo $teacher['id']; ?>" class="delete-button">Delete</a>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="10">No teachers found.</td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</body>
</html>
