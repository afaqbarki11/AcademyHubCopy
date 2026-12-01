
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$name = htmlspecialchars($_SESSION['name'] ?? 'Teacher');

// Get teacher ID
$teacher_query = mysqli_prepare($conn, "
    SELECT id
    FROM teachers
    WHERE user_id = ?
");

mysqli_stmt_bind_param($teacher_query, "i", $user_id);
mysqli_stmt_execute($teacher_query);

$teacher_result = mysqli_stmt_get_result($teacher_query);
$teacher = mysqli_fetch_assoc($teacher_result);

$teacher_id = (int) ($teacher['id'] ?? 0);

// Get exams and results for assigned classes
$exam_query = mysqli_prepare($conn, "
    SELECT
        exams.exam_name,
        exams.exam_date,
        exams.total_marks,
        exams.passing_marks,
        classes.class_name,
        students.student_code,
        users.name AS student_name,
        results.marks_obtained,
        results.grade,
        results.remarks
    FROM exams
    INNER JOIN classes ON exams.class_id = classes.id
    LEFT JOIN results ON exams.id = results.exam_id
    LEFT JOIN students ON results.student_id = students.id
    LEFT JOIN users ON students.user_id = users.id
    WHERE classes.teacher_id = ?
    ORDER BY exams.exam_date DESC, exams.exam_name ASC, users.name ASC
");

mysqli_stmt_bind_param($exam_query, "i", $teacher_id);
mysqli_stmt_execute($exam_query);

$exam_records = mysqli_stmt_get_result($exam_query);
$page_title = "AcademyHub - Exams & Results";
$topbar_title = "Exams & Results";
$topbar_subtitle = "Exam schedules and student performance for your classes";
$base_path = "../";
$active_nav = "exams";

require_once "../includes/header.php";
?>

        <div class="student-container">
            <div class="page-actions">
                <h2 style="margin: 0;">My Classes - Exams &amp; Results</h2>
                <a href="dashboard.php" class="back-button">Back to Dashboard</a>
            </div>

            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Exam Name</th>
                            <th>Class</th>
                            <th>Exam Date</th>
                            <th>Total Marks</th>
                            <th>Passing Marks</th>
                            <th>Student Code</th>
                            <th>Student Name</th>
                            <th>Obtained Marks</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($exam_records) > 0): ?>
                            <?php $count = 1; ?>
                            <?php while ($record = mysqli_fetch_assoc($exam_records)): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><?php echo htmlspecialchars($record['exam_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['exam_date']); ?></td>
                                    <td><?php echo htmlspecialchars($record['total_marks']); ?></td>
                                    <td><?php echo htmlspecialchars($record['passing_marks']); ?></td>
                                    <td><?php echo htmlspecialchars($record['student_code'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($record['student_name'] ?? 'Results Not Added'); ?></td>
                                    <td><?php echo htmlspecialchars($record['marks_obtained'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($record['grade'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($record['remarks'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11">No exams found for your assigned classes.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require_once "../includes/footer.php"; ?>
