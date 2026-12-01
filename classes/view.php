<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

$class_query = mysqli_query($conn, "
    SELECT
        classes.*,
        users.name AS teacher_name,
        teachers.teacher_code
    FROM classes
    LEFT JOIN teachers ON classes.teacher_id = teachers.id
    LEFT JOIN users ON teachers.user_id = users.id
    ORDER BY classes.id DESC
");

$page_title = "AcademyHub - Classes";
$topbar_title = "Class Management";
$topbar_subtitle = "Manage academy classes, batches, and assigned teachers";
$base_path = "../";
$active_nav = "classes";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Class Management</h2>
            <div class="page-actions-group">
                <a href="add.php" class="add-button">+ Add New Class</a>
                <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
            </div>
        </div>

        <?php if (($_GET['deleted'] ?? '') === '1'): ?>
            <div class="delete-success-message">Class deleted successfully.</div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Class Name</th>
                        <th>Batch Name</th>
                        <th>Assigned Teacher</th>
                        <th>Description</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($class_query && mysqli_num_rows($class_query) > 0): ?>
                        <?php while ($class = mysqli_fetch_assoc($class_query)): ?>
                            <tr>
                                <td><?php echo (int) $class['id']; ?></td>
                                <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['batch_name']); ?></td>
                                <td>
                                    <?php if (!empty($class['teacher_name'])): ?>
                                        <?php echo htmlspecialchars($class['teacher_name'] . ' (' . $class['teacher_code'] . ')'); ?>
                                    <?php else: ?>
                                        <span class="role-badge badge-neutral">Unassigned</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($class['description'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($class['start_date'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($class['end_date'] ?? ''); ?></td>
                                <td>
                                    <a href="edit.php?id=<?php echo (int) $class['id']; ?>" class="edit-button">Edit</a>
                                    <a href="delete.php?id=<?php echo (int) $class['id']; ?>" class="delete-button">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">No classes found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
