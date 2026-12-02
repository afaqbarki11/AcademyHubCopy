
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$exam_query = mysqli_query($conn, "
    SELECT
        exams.id,
        exams.exam_name,
        exams.exam_date,
        exams.total_marks,
        exams.passing_marks,
        exams.description,
        classes.class_name,
        COALESCE((
            SELECT GROUP_CONCAT(sections.section_name ORDER BY sections.section_name SEPARATOR ', ')
            FROM sections
            WHERE sections.class_id = classes.id
        ), 'No sections') AS section_names
    FROM exams
    INNER JOIN classes ON exams.class_id = classes.id
    ORDER BY exams.exam_date DESC, exams.id DESC
");
$page_title = "AcademyHub - Exams";
$topbar_title = "Exam Records";
$topbar_subtitle = "Schedule, update, and manage class examinations";
$base_path = "../";
$active_nav = "exams_view";

require_once "../includes/header.php";
?>

<div class="student-container">
    <div class="page-actions">
        <h2 style="margin: 0;">Exam Records</h2>
        <div class="page-actions-group">
            <a href="add_exam.php" class="add-button">+ Add New Exam</a>
            <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
        </div>
    </div>

    <?php if (($_GET['updated'] ?? '') === '1'): ?>
        <div class="success-message">Exam updated successfully!</div>
    <?php elseif (($_GET['deleted'] ?? '') === '1'): ?>
        <div class="delete-success-message">Exam deleted successfully!</div>
    <?php endif; ?>

    <div class="table-wrapper">
        <table class="student-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Exam Name</th>
                    <th>Class</th>
                    <th>Sections</th>
                    <th>Exam Date</th>
                    <th>Total Marks</th>
                    <th>Passing Marks</th>
                    <th>Description</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($exam_query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($exam_query)): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['exam_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['section_names']); ?></td>
                            <td><?php echo htmlspecialchars($row['exam_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['total_marks']); ?></td>
                            <td><?php echo htmlspecialchars($row['passing_marks']); ?></td>
                            <td><?php echo htmlspecialchars($row['description'] ?? ''); ?></td>
                            <td>
                                <a href="edit_exam.php?id=<?php echo $row['id']; ?>" class="edit-button">Edit</a>
                                <a href="delete_exam.php?id=<?php echo $row['id']; ?>" class="delete-button">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9">No exams found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
