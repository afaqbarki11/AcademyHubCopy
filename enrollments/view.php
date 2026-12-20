<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$search_pattern = '%' . $search . '%';
$message = "";
$message_type = "success";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_enrollment'])) {
    $enrollment_id = filter_input(INPUT_POST, 'enrollment_id', FILTER_VALIDATE_INT);
    $section_id = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    if ($enrollment_id && $section_id && in_array($status, ['Active', 'Completed', 'Dropped'], true)) {
        try {
            $section_query = mysqli_prepare($conn, "SELECT class_id FROM sections WHERE id = ?");
            mysqli_stmt_bind_param($section_query, "i", $section_id);
            mysqli_stmt_execute($section_query);
            $section = mysqli_fetch_assoc(mysqli_stmt_get_result($section_query));
            mysqli_stmt_close($section_query);

            if (!$section) {
                $message = "The selected section does not exist.";
                $message_type = "error";
            } else {
                $class_id = (int) $section['class_id'];
                $stmt = mysqli_prepare($conn, "
                    UPDATE enrollments
                    SET class_id = ?, section_id = ?, status = ?
                    WHERE id = ?
                ");
                mysqli_stmt_bind_param($stmt, "iisi", $class_id, $section_id, $status, $enrollment_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $message = "Enrollment updated.";
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $message = "This student is already enrolled in the selected class.";
            } else {
                error_log("Unable to update enrollment: " . $e->getMessage());
                $message = "Unable to update enrollment.";
            }
            $message_type = "error";
        }
    } else {
        $message = "Select a valid section and enrollment status.";
        $message_type = "error";
    }
}

$sections_result = mysqli_query($conn, "
    SELECT sections.id, sections.section_name, classes.class_name
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    ORDER BY classes.class_name ASC, sections.section_name ASC
");
$available_sections = [];
while ($section = mysqli_fetch_assoc($sections_result)) {
    $available_sections[] = $section;
}

$enrollments_stmt = mysqli_prepare($conn, "
    SELECT
        enrollments.id,
        enrollments.section_id,
        enrollments.enrollment_date,
        enrollments.status,
        students.student_code,
        users.name AS student_name,
        classes.class_name,
        sections.section_name
    FROM enrollments
    INNER JOIN students ON enrollments.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON enrollments.class_id = classes.id
    INNER JOIN sections ON enrollments.section_id = sections.id
    WHERE (? = '' OR students.student_code LIKE ? OR users.name LIKE ?)
    ORDER BY enrollments.id DESC
");
mysqli_stmt_bind_param($enrollments_stmt, 'sss', $search, $search_pattern, $search_pattern);
mysqli_stmt_execute($enrollments_stmt);
$enrollments_query = mysqli_stmt_get_result($enrollments_stmt);

$page_title = "AcademyHub - Enrollments";
$topbar_title = "Class Enrollments";
$topbar_subtitle = "Assign students to class sections for attendance and teacher tracking";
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

        <form method="GET" class="list-search-form" role="search">
            <label for="enrollment-student-search">Search students</label>
            <input
                type="search"
                id="enrollment-student-search"
                name="search"
                value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="Student name or code"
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
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Section</th>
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
                                <td><?php echo htmlspecialchars($row['section_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['enrollment_date']); ?></td>
                                <td>
                                    <form method="POST" style="display:flex; gap:6px; align-items:center;">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="enrollment_id" value="<?php echo (int) $row['id']; ?>">
                                        <select name="section_id" required style="min-height:32px; padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px;">
                                            <?php foreach ($available_sections as $section): ?>
                                                <option value="<?php echo (int) $section['id']; ?>" <?php echo (int) $row['section_id'] === (int) $section['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($section['class_name'] . ' - ' . $section['section_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="status" style="min-height:32px; padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px;">
                                            <option value="Active" <?php echo $row['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="Completed" <?php echo $row['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="Dropped" <?php echo $row['status'] === 'Dropped' ? 'selected' : ''; ?>>Dropped</option>
                                        </select>
                                        <button type="submit" name="update_enrollment" class="edit-button">Save</button>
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
