<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

$class_query = mysqli_query($conn, "
    SELECT
        classes.id,
        classes.class_name,
        classes.description,
        classes.start_date,
        classes.end_date,
        COALESCE((
            SELECT GROUP_CONCAT(sections.section_name ORDER BY sections.section_name SEPARATOR ', ')
            FROM sections
            WHERE sections.class_id = classes.id
        ), 'No sections') AS section_names,
        (SELECT COUNT(DISTINCT enrollments.student_id)
            FROM enrollments
            WHERE enrollments.class_id = classes.id
            AND enrollments.status = 'Active') AS active_student_count
    FROM classes
    ORDER BY classes.id DESC
");

$page_title = "AcademyHub - Classes";
$topbar_title = "Class Management";
$topbar_subtitle = "Manage classes, sections, and teacher assignments";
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

        <div class="dashboard-cards class-cards">
            <?php if ($class_query && mysqli_num_rows($class_query) > 0): ?>
                <?php while ($class = mysqli_fetch_assoc($class_query)): ?>
                    <article class="dashboard-card class-card">
                        <div>
                            <h3>Class: <?php echo htmlspecialchars($class['class_name']); ?></h3>
                        </div>

                        <div class="class-card-details">
                            <div>
                                <strong>Section Name: </strong>
                                <span><?php echo htmlspecialchars($class['section_names']); ?></span>
                            </div>
                            <div class="class-card-stats">
                                <div><strong>Class ID:</strong> <?php echo (int) $class['id']; ?></div>
                                <div><strong>Active Students:</strong> <?php echo (int) $class['active_student_count']; ?></div>
                                <div><strong>Dates:</strong> <?php echo htmlspecialchars(($class['start_date'] ?? '') ?: 'Not set'); ?> - <?php echo htmlspecialchars(($class['end_date'] ?? '') ?: 'Not set'); ?></div>
                            </div>
                            <div>
                                <strong>Description</strong>
                                <span><?php echo htmlspecialchars(($class['description'] ?? '') ?: 'No description'); ?></span>
                            </div>
                        </div>

                        <div class="class-card-actions">
                            <a href="students.php?class_id=<?php echo (int) $class['id']; ?>" class="edit-button">View Students</a>
                            <a href="sections.php?class_id=<?php echo (int) $class['id']; ?>" class="edit-button">Manage Sections</a>
                            <a href="edit.php?id=<?php echo (int) $class['id']; ?>" class="edit-button">Edit</a>
                            <a href="delete.php?id=<?php echo (int) $class['id']; ?>" class="delete-button">Delete</a>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No classes found.</p>
            <?php endif; ?>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
