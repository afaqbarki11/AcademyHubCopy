<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$read_materials_stmt = mysqli_prepare($conn, "
    INSERT INTO class_material_reads (user_id, material_id)
    SELECT ?, class_materials.id
    FROM class_materials
    WHERE class_materials.category = 'assignment'
    AND EXISTS (
        SELECT 1
        FROM students
        INNER JOIN enrollments ON enrollments.student_id = students.id
        WHERE students.user_id = ?
        AND enrollments.class_id = class_materials.class_id
        AND enrollments.status = 'Active'
    )
    ON DUPLICATE KEY UPDATE
        read_at = COALESCE(class_material_reads.read_at, CURRENT_TIMESTAMP)
");
mysqli_stmt_bind_param($read_materials_stmt, "ii", $user_id, $user_id);
mysqli_stmt_execute($read_materials_stmt);
mysqli_stmt_close($read_materials_stmt);

$materials_query = mysqli_prepare($conn, "
    SELECT class_materials.id, class_materials.title, class_materials.description,
        class_materials.category, class_materials.original_file_name,
        class_materials.file_size, class_materials.uploaded_at,
        classes.class_name, users.name AS teacher_name
    FROM class_materials
    INNER JOIN classes ON class_materials.class_id = classes.id
    INNER JOIN teachers ON class_materials.teacher_id = teachers.id
    INNER JOIN users ON teachers.user_id = users.id
    WHERE EXISTS (
        SELECT 1
        FROM students
        INNER JOIN enrollments ON enrollments.student_id = students.id
        WHERE students.user_id = ?
        AND enrollments.class_id = class_materials.class_id
        AND enrollments.status = 'Active'
    )
    ORDER BY class_materials.uploaded_at DESC, class_materials.id DESC
");
mysqli_stmt_bind_param($materials_query, "i", $user_id);
mysqli_stmt_execute($materials_query);
$materials = mysqli_stmt_get_result($materials_query);

$page_title = "AcademyHub - Class Materials";
$topbar_title = "Class Materials";
$topbar_subtitle = "Notes and assignments for your active classes";
$base_path = "../";
$active_nav = "materials";

require_once "../includes/header.php";
?>

<div class="student-container">
    <div class="page-actions">
        <h2 class="form-title" style="margin: 0;">Notes and Assignments</h2>
        <a href="dashboard.php" class="back-button">Back to Dashboard</a>
    </div>

    <div class="table-wrapper">
        <table class="student-table">
            <thead>
                <tr id="material-<?php echo (int) $material['id']; ?>">
                    <th>Title</th>
                    <th>Type</th>
                    <th>Class</th>
                    <th>Teacher</th>
                    <th>File</th>
                    <th>Uploaded</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($materials) > 0): ?>
                    <?php while ($material = mysqli_fetch_assoc($materials)): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($material['title']); ?></strong>
                                <?php if ($material['description'] !== null && $material['description'] !== ''): ?>
                                    <br><?php echo nl2br(htmlspecialchars($material['description'])); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars(ucfirst($material['category'])); ?></td>
                            <td><?php echo htmlspecialchars($material['class_name']); ?></td>
                            <td><?php echo htmlspecialchars($material['teacher_name']); ?></td>
                            <td><?php echo htmlspecialchars($material['original_file_name']); ?></td>
                            <td><?php echo htmlspecialchars($material['uploaded_at']); ?></td>
                            <td><a href="../materials/download.php?id=<?php echo (int) $material['id']; ?>" class="add-button">Download</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7">No notes or assignments are available for your active classes.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
