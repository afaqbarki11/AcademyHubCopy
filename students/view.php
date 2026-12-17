<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$search_pattern = '%' . $search . '%';
$student_stmt = mysqli_prepare($conn, "
    SELECT
        students.id,
        students.student_code,
        users.name,
        users.email,
        students.phone,
        students.gender,
        students.admission_date,
        COALESCE((
            SELECT GROUP_CONCAT(
                DISTINCT CONCAT(classes.class_name, ' - ', sections.section_name)
                ORDER BY classes.class_name, sections.section_name
                SEPARATOR ', '
            )
            FROM enrollments
            INNER JOIN classes ON enrollments.class_id = classes.id
            INNER JOIN sections ON enrollments.section_id = sections.id
            WHERE enrollments.student_id = students.id
            AND enrollments.status = 'Active'
        ), 'Unassigned') AS assigned_classes
    FROM students
    INNER JOIN users ON students.user_id = users.id
    WHERE (? = '' OR students.student_code LIKE ? OR users.name LIKE ? OR users.email LIKE ? OR students.phone LIKE ?)
    ORDER BY students.id DESC
");
if ($student_stmt) {
    mysqli_stmt_bind_param(
        $student_stmt,
        'sssss',
        $search,
        $search_pattern,
        $search_pattern,
        $search_pattern,
        $search_pattern
    );
    if (!mysqli_stmt_execute($student_stmt)) {
        error_log("Student search query failed: " . mysqli_stmt_error($student_stmt));
        $student_query = false;
    } else {
        $student_query = mysqli_stmt_get_result($student_stmt);
    }
} else {
    error_log("Student search query preparation failed: " . mysqli_error($conn));
    $student_query = false;
}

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

        <form method="GET" class="list-search-form" role="search">
            <label for="student-search">Search students</label>
            <input
                type="search"
                id="student-search"
                name="search"
                value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="Name, student code, email, or phone"
            >
            <button type="submit" class="add-button">Search</button>
            <?php if ($search !== ''): ?>
                <a href="view.php" class="back-button">Clear</a>
            <?php endif; ?>
        </form>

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
                        <th>Assigned Classes</th>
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
                                <td><?php echo htmlspecialchars($student['assigned_classes']); ?></td>
                                <td>
                                    <a href="../enrollments/add.php?student_id=<?php echo (int) $student['id']; ?>" class="add-button">Assign Class</a>
                                    <a href="edit.php?id=<?php echo (int) $student['id']; ?>" class="edit-button">Edit</a>
                                    <a href="delete.php?id=<?php echo (int) $student['id']; ?>" class="delete-button">Delete</a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="9">No students found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
