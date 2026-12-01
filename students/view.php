<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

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

$page_title = "AcademyHub - Students";
$topbar_title = "Student Management";
$topbar_subtitle = "Manage enrolled student profiles and login codes";
$base_path = "../";
$active_nav = "students";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Students</h2>
            <div class="page-actions-group">
                <a href="add.php" class="add-button">+ Add New Student</a>
                <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
            </div>
        </div>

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
                    <?php if ($student_query && mysqli_num_rows($student_query) > 0) { ?>
                        <?php while ($student = mysqli_fetch_assoc($student_query)) { ?>
                            <tr>
                                <td><?php echo (int) $student['id']; ?></td>
                                <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['phone'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($student['gender'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($student['admission_date'] ?? ''); ?></td>
                                <td>
                                    <a href="edit.php?id=<?php echo (int) $student['id']; ?>" class="edit-button">Edit</a>
                                    <a href="delete.php?id=<?php echo (int) $student['id']; ?>" class="delete-button">Delete</a>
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
    </div>

<?php require_once "../includes/footer.php"; ?>
