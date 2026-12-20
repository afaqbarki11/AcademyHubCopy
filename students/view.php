<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_role('admin');

$selected_section_id = filter_input(INPUT_GET, 'section_id', FILTER_VALIDATE_INT);
$selected_section_id = $selected_section_id && $selected_section_id > 0 ? $selected_section_id : null;
$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$search_pattern = '%' . $search . '%';
$selected_section = null;
$student_query = false;

$sections_query = mysqli_query($conn, "
    SELECT
        sections.id,
        sections.section_name,
        classes.class_name,
        users.name AS teacher_name,
        (SELECT COUNT(DISTINCT enrollments.student_id)
            FROM enrollments
            WHERE enrollments.section_id = sections.id
            AND enrollments.status = 'Active') AS student_count
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    LEFT JOIN teachers ON sections.teacher_id = teachers.id
    LEFT JOIN users ON teachers.user_id = users.id
    ORDER BY classes.class_name ASC, sections.section_name ASC
");

if ($selected_section_id !== null) {
    $section_stmt = mysqli_prepare($conn, "
        SELECT sections.id, sections.section_name, classes.class_name, users.name AS teacher_name
        FROM sections
        INNER JOIN classes ON sections.class_id = classes.id
        LEFT JOIN teachers ON sections.teacher_id = teachers.id
        LEFT JOIN users ON teachers.user_id = users.id
        WHERE sections.id = ?
    ");
    mysqli_stmt_bind_param($section_stmt, "i", $selected_section_id);
    mysqli_stmt_execute($section_stmt);
    $selected_section = mysqli_fetch_assoc(mysqli_stmt_get_result($section_stmt));
    mysqli_stmt_close($section_stmt);

    if ($selected_section) {
        $student_stmt = mysqli_prepare($conn, "
            SELECT
                students.id,
                students.student_code,
                users.name,
                users.email,
                students.phone,
                students.gender,
                students.admission_date,
                classes.class_name,
                sections.section_name
            FROM enrollments
            INNER JOIN students ON enrollments.student_id = students.id
            INNER JOIN users ON students.user_id = users.id
            INNER JOIN sections ON enrollments.section_id = sections.id
            INNER JOIN classes ON sections.class_id = classes.id
            WHERE sections.id = ?
            AND enrollments.status = 'Active'
            AND (? = '' OR students.student_code LIKE ? OR users.name LIKE ? OR users.email LIKE ? OR students.phone LIKE ?)
            ORDER BY students.id DESC
        ");
        mysqli_stmt_bind_param(
            $student_stmt,
            'isssss',
            $selected_section_id,
            $search,
            $search_pattern,
            $search_pattern,
            $search_pattern,
            $search_pattern
        );
        mysqli_stmt_execute($student_stmt);
        $student_query = mysqli_stmt_get_result($student_stmt);
    }
}

$page_title = "AcademyHub - Students";
$topbar_title = "Student Management";
$topbar_subtitle = "Choose a section to view its enrolled students";
$base_path = "../";
$active_nav = "students";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;"><?php echo $selected_section ? 'Students in ' . htmlspecialchars($selected_section['class_name'] . ' - ' . $selected_section['section_name']) : 'Sections'; ?></h2>
            <div class="page-actions-group">
                <a href="add.php" class="add-button">+ Add New Student</a>
                <?php if ($selected_section): ?>
                    <a href="view.php" class="back-button">All Sections</a>
                <?php endif; ?>
                <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
            </div>
        </div>

        <?php if ($selected_section_id === null): ?>
            <div class="dashboard-cards">
                <?php if (mysqli_num_rows($sections_query) > 0): ?>
                    <?php while ($section = mysqli_fetch_assoc($sections_query)): ?>
                        <a href="view.php?section_id=<?php echo (int) $section['id']; ?>" class="dashboard-card" style="color: inherit; text-decoration: none;">
                            <h3><?php echo htmlspecialchars($section['class_name'] . ' - ' . $section['section_name']); ?></h3>
                            <p style="color: var(--ink-soft); font-size: 15px; font-weight: 650; letter-spacing: 0; line-height: 1.5;">
                                Total Students: <?php echo (int) $section['student_count']; ?>
                            </p>
                            <span>Teacher: <?php echo htmlspecialchars($section['teacher_name'] ?: 'Unassigned'); ?></span>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No sections have been created yet.</p>
                <?php endif; ?>
            </div>
        <?php elseif (!$selected_section): ?>
            <div class="error-message">The selected section does not exist.</div>
        <?php else: ?>
            <p>Assigned teacher: <?php echo htmlspecialchars($selected_section['teacher_name'] ?: 'Unassigned'); ?></p>

            <form method="GET" class="list-search-form" role="search">
                <input type="hidden" name="section_id" value="<?php echo (int) $selected_section_id; ?>">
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
                    <a href="view.php?section_id=<?php echo (int) $selected_section_id; ?>" class="back-button">Clear</a>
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
                            <th>Class and Section</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($student_query && mysqli_num_rows($student_query) > 0): ?>
                            <?php while ($student = mysqli_fetch_assoc($student_query)): ?>
                                <tr>
                                    <td><?php echo (int) $student['id']; ?></td>
                                    <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td><?php echo htmlspecialchars($student['phone'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($student['gender'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($student['admission_date'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($student['class_name'] . ' - ' . $student['section_name']); ?></td>
                                    <td>
                                        <a href="edit.php?id=<?php echo (int) $student['id']; ?>" class="edit-button">Edit</a>
                                        <a href="delete.php?id=<?php echo (int) $student['id']; ?>" class="delete-button">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="9">No active students found in this section.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php require_once "../includes/footer.php"; ?>
