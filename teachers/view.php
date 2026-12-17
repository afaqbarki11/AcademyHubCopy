<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$search_pattern = '%' . $search . '%';
$teacher_stmt = mysqli_prepare($conn, "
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
    WHERE (? = '' OR teachers.teacher_code LIKE ? OR users.name LIKE ? OR users.email LIKE ?
        OR teachers.phone LIKE ? OR teachers.qualification LIKE ? OR teachers.specialization LIKE ?)
    ORDER BY teachers.id DESC
");
if ($teacher_stmt) {
    mysqli_stmt_bind_param(
        $teacher_stmt,
        'sssssss',
        $search,
        $search_pattern,
        $search_pattern,
        $search_pattern,
        $search_pattern,
        $search_pattern,
        $search_pattern
    );
    if (!mysqli_stmt_execute($teacher_stmt)) {
        error_log("Teacher search query failed: " . mysqli_stmt_error($teacher_stmt));
        $teacher_query = false;
    } else {
        $teacher_query = mysqli_stmt_get_result($teacher_stmt);
    }
} else {
    error_log("Teacher search query preparation failed: " . mysqli_error($conn));
    $teacher_query = false;
}

$page_title = "AcademyHub - Teachers";
$topbar_title = "Teacher Management";
$topbar_subtitle = "Manage faculty profiles and credentials";
$base_path = "../";
$active_nav = "teachers";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Teachers</h2>
            <div class="page-actions-group">
                <a href="add.php" class="add-button">+ Add New Teacher</a>
                <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
            </div>
        </div>

        <form method="GET" class="list-search-form" role="search">
            <label for="teacher-search">Search teachers</label>
            <input
                type="search"
                id="teacher-search"
                name="search"
                value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="Name, teacher code, email, phone, or specialization"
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
                    <?php if ($teacher_query && mysqli_num_rows($teacher_query) > 0) { ?>
                        <?php while ($teacher = mysqli_fetch_assoc($teacher_query)) { ?>
                            <tr>
                                <td><?php echo (int) $teacher['id']; ?></td>
                                <td><?php echo htmlspecialchars($teacher['teacher_code']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['name']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['phone'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($teacher['gender'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($teacher['qualification'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($teacher['specialization'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($teacher['joining_date'] ?? ''); ?></td>
                                <td>
                                    <a href="edit.php?id=<?php echo (int) $teacher['id']; ?>" class="edit-button">Edit</a>
                                    <a href="delete.php?id=<?php echo (int) $teacher['id']; ?>" class="delete-button">Delete</a>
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

<?php require_once "../includes/footer.php"; ?>
