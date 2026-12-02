
<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = "";
$error = "";

$section_query = mysqli_query($conn, "
    SELECT sections.id, sections.section_name, classes.class_name
    FROM sections
    INNER JOIN classes ON sections.class_id = classes.id
    ORDER BY classes.class_name ASC, sections.section_name ASC
");

$selected_section = filter_input(INPUT_POST, 'section_id', FILTER_VALIDATE_INT);
$attendance_date = $_POST['attendance_date'] ?? date('Y-m-d');
$class_id = 0;
if ($selected_section && $selected_section > 0) {
    $section_class_query = mysqli_prepare($conn, "SELECT class_id FROM sections WHERE id = ?");
    mysqli_stmt_bind_param($section_class_query, "i", $selected_section);
    mysqli_stmt_execute($section_class_query);
    $section_class = mysqli_fetch_assoc(mysqli_stmt_get_result($section_class_query));
    mysqli_stmt_close($section_class_query);
    $class_id = (int) ($section_class['class_id'] ?? 0);
}

$student_query = null;

if (isset($_POST['load_students']) || isset($_POST['save_attendance'])) {

    if ($selected_section && $class_id > 0) {

        $student_query = mysqli_prepare($conn, "
            SELECT students.id, students.student_code, users.name
            FROM students
            INNER JOIN users ON students.user_id = users.id
            INNER JOIN enrollments
                ON enrollments.student_id = students.id
                AND enrollments.status = 'Active'
            WHERE enrollments.section_id = ?
            ORDER BY users.name ASC
        ");

        mysqli_stmt_bind_param($student_query, "i", $selected_section);
        mysqli_stmt_execute($student_query);
        $student_query = mysqli_stmt_get_result($student_query);

    } else {
        $error = "Please select a valid class section.";
    }
}

if (isset($_POST['save_attendance']) && $selected_section && $class_id > 0) {

    $statuses = $_POST['status'] ?? [];
    $remarks = $_POST['remarks'] ?? [];

    if (empty($statuses)) {
        $error = "No students found.";
    } else {

        try {

            mysqli_begin_transaction($conn);

            $insert_query = mysqli_prepare($conn, "
                INSERT INTO attendance
                (student_id, class_id, attendance_date, status, remarks)
                VALUES (?, ?, ?, ?, ?)
            ");
            $enrollment_check = mysqli_prepare($conn, "
                SELECT id
                FROM enrollments
                WHERE student_id = ? AND section_id = ? AND status = 'Active'
                LIMIT 1
            ");

            foreach ($statuses as $student_id => $status) {

                if (!in_array($status, ['Present', 'Absent', 'Late'], true)) {
                    throw new Exception("Invalid attendance status.");
                }

                $student_id = filter_var($student_id, FILTER_VALIDATE_INT);
                if (!$student_id || $student_id < 1) {
                    throw new Exception("Invalid student selection.");
                }
                $student_remarks = trim($remarks[$student_id] ?? '');
                mysqli_stmt_bind_param($enrollment_check, "ii", $student_id, $selected_section);
                mysqli_stmt_execute($enrollment_check);
                if (mysqli_num_rows(mysqli_stmt_get_result($enrollment_check)) !== 1) {
                    throw new Exception("A student is not enrolled in the selected section.");
                }

                mysqli_stmt_bind_param(
                    $insert_query,
                    "iisss",
                    $student_id,
                    $class_id,
                    $attendance_date,
                    $status,
                    $student_remarks
                );

                mysqli_stmt_execute($insert_query);
            }

            mysqli_stmt_close($enrollment_check);
            mysqli_stmt_close($insert_query);
            mysqli_commit($conn);

            $success = "Attendance marked successfully!";
            $student_query = null;

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            if ($e instanceof mysqli_sql_exception && $e->getCode() == 1062) {
                $error = "Attendance for this class and date has already been marked.";
            } else {
                $error = "Unable to save attendance. Please check your details.";
            }
        }
    }
}

$page_title = "AcademyHub - Mark Attendance";
$topbar_title = "Mark Attendance";
$topbar_subtitle = "Record daily student attendance by class section";
$base_path = "../";
$active_nav = "attendance_mark";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Mark Attendance</h2>
            <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
        </div>

        <?php if ($success) { ?>
            <div class="success-message">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php } ?>

        <?php if ($error) { ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <form method="POST" class="student-form">
            <?php echo csrf_input(); ?>

            <label>Select Class and Section:</label>
            <select name="section_id" required>
                <option value="">Select Class and Section</option>
                <?php while ($section = mysqli_fetch_assoc($section_query)) { ?>
                    <option value="<?php echo $section['id']; ?>"
                        <?php echo ($selected_section == $section['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($section['class_name'] . " - " . $section['section_name']); ?>
                    </option>
                <?php } ?>
            </select>

            <label>Attendance Date:</label>
            <input type="date" name="attendance_date"
                value="<?php echo htmlspecialchars($attendance_date); ?>" required>

            <button type="submit" name="load_students">Load Students</button>
        </form>

        <?php if ($student_query && mysqli_num_rows($student_query) > 0) { ?>
            <h3>Student Attendance</h3>
            <form method="POST" class="student-form" style="max-width: 100%;">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="section_id" value="<?php echo $selected_section; ?>">
                <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($attendance_date); ?>">

                <div class="table-wrapper">
                    <table class="student-table">
                        <thead>
                            <tr>
                                <th>Student Code</th>
                                <th>Student Name</th>
                                <th>Status</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($student = mysqli_fetch_assoc($student_query)) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td>
                                        <select name="status[<?php echo $student['id']; ?>]" required style="margin:0;">
                                            <option value="Present">Present</option>
                                            <option value="Absent">Absent</option>
                                            <option value="Late">Late</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="remarks[<?php echo $student['id']; ?>]" placeholder="Optional remarks" style="margin:0;">
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="form-actions">
                    <button type="submit" name="save_attendance">Save Attendance</button>
                </div>
            </form>
        <?php } elseif (isset($_POST['load_students']) && !$error) { ?>
            <p class="info-message" style="margin-top: 16px;">No active students enrolled in this class yet. Enroll students from the Enrollments page first.</p>
        <?php } ?>
    </div>

<?php require_once "../includes/footer.php"; ?>
