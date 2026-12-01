<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

$message = "";
$message_type = "success";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $enrollment_id = filter_input(INPUT_POST, 'enrollment_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    if ($enrollment_id && in_array($status, ['Active', 'Completed', 'Dropped'], true)) {
        $stmt = mysqli_prepare($conn, "UPDATE enrollments SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $enrollment_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $message = "Enrollment status updated.";
    } else {
        $message = "Invalid enrollment update request.";
        $message_type = "error";
    }
}

$enrollments_query = mysqli_query($conn, "
    SELECT
        enrollments.id,
        enrollments.enrollment_date,
        enrollments.status,
        students.student_code,
        users.name AS student_name,
        classes.class_name,
        classes.batch_name
    FROM enrollments
    INNER JOIN students ON enrollments.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON enrollments.class_id = classes.id
    ORDER BY enrollments.id DESC
");

$page_title = "AcademyHub - Enrollments";
$topbar_title = "Class Enrollments";
$topbar_subtitle = "Assign students to classes for attendance and teacher tracking";
$base_path = "../";
$active_nav = "enrollments";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Student Enrollments</h2>
            <div class="page-actions-group">
                <a href="add.php" class="add-button">+ Enroll Student</a>
                <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
            </div>
        </div>

        <?php if ($message !== ""): ?>
            <div class="<?php echo $message_type === 'success' ? 'success-message' : 'error-message'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php elseif (($_GET['deleted'] ?? '') === '1'): ?>
            <div class="delete-success-message">Enrollment removed successfully.</div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student Code</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Batch</th>
                        <th>Enrollment Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($enrollments_query && mysqli_num_rows($enrollments_query) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($enrollments_query)): ?>
                            <tr>
                                <td><?php echo (int) $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['student_code']); ?></td>
                                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['batch_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['enrollment_date']); ?></td>
                                <td>
                                    <form method="POST" style="display:flex; gap:6px; align-items:center;">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="enrollment_id" value="<?php echo (int) $row['id']; ?>">
                                        <select name="status" style="min-height:32px; padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px;">
                                            <option value="Active" <?php echo $row['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="Completed" <?php echo $row['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="Dropped" <?php echo $row['status'] === 'Dropped' ? 'selected' : ''; ?>>Dropped</option>
                                        </select>
                                        <button type="submit" name="update_status" class="edit-button">Save</button>
                                    </form>
                                </td>
                                <td>
                                    <a href="delete.php?id=<?php echo (int) $row['id']; ?>" class="delete-button">Remove</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">No enrollments found. Enroll students into classes to enable attendance marking and teacher views.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
