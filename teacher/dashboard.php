
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$name = htmlspecialchars($_SESSION['name'] ?? 'Teacher');

// Get teacher information
$teacher_query = mysqli_query($conn, "
    SELECT id, phone
    FROM teachers
    WHERE user_id = $user_id
");

$teacher = mysqli_fetch_assoc($teacher_query);

$teacher_id = $teacher['id'] ?? 0;

// Count assigned classes and sections separately
$class_query = mysqli_query($conn, "
    SELECT COUNT(DISTINCT class_id) AS total
    FROM sections
    WHERE teacher_id = $teacher_id
");

$class_data = mysqli_fetch_assoc($class_query);
$total_classes = $class_data['total'] ?? 0;

$section_query = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM sections
    WHERE teacher_id = $teacher_id
");
$section_data = mysqli_fetch_assoc($section_query);
$total_sections = $section_data['total'] ?? 0;

// Count students in assigned classes
$student_query = mysqli_query($conn, "
    SELECT COUNT(DISTINCT enrollments.student_id) AS total
    FROM enrollments
    INNER JOIN sections ON enrollments.section_id = sections.id
    WHERE sections.teacher_id = $teacher_id
    AND enrollments.status = 'Active'
");

$student_data = mysqli_fetch_assoc($student_query);
$total_students = $student_data['total'] ?? 0;

// Count exams for assigned classes
$exam_query = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM exams
    WHERE class_id IN (
        SELECT class_id FROM sections WHERE teacher_id = $teacher_id
    )
");

$exam_data = mysqli_fetch_assoc($exam_query);
$total_exams = $exam_data['total'] ?? 0;
$page_title = "AcademyHub - Teacher Dashboard";
$topbar_title = "Teacher Dashboard";
$topbar_subtitle = "Overview of your assigned classes, students, and exams";
$base_path = "../";
$active_nav = "dashboard";

require_once "../includes/header.php";
?>

        <div class="dashboard-cards">
            <div class="dashboard-card">
                <h3>My Classes</h3>
                <p><?php echo $total_classes; ?></p>
            </div>

            <div class="dashboard-card card-amber">
                <h3>My Sections</h3>
                <p><?php echo $total_sections; ?></p>
            </div>

            <div class="dashboard-card card-sky">
                <h3>My Students</h3>
                <p><?php echo $total_students; ?></p>
            </div>

            <div class="dashboard-card card-emerald">
                <h3>My Exams</h3>
                <p><?php echo $total_exams; ?></p>
            </div>
        </div>

        <section>
            <h2 class="section-heading">Quick Links</h2>
            <div class="quick-actions-grid">
                <a href="classes.php" class="quick-action-tile">
                    <strong>My Classes</strong>
                    <span>View your assigned classes and sections</span>
                </a>
                <a href="students.php" class="quick-action-tile">
                    <strong>My Students</strong>
                    <span>View students in your classes</span>
                </a>
                <a href="../students/add.php" class="quick-action-tile">
                    <strong>+ Add Student</strong>
                    <span>Add a student to one of your assigned sections</span>
                </a>
                <a href="attendance.php" class="quick-action-tile">
                    <strong>Attendance</strong>
                    <span>Inspect class attendance history</span>
                </a>
                <a href="exams.php" class="quick-action-tile">
                    <strong>Exams &amp; Results</strong>
                    <span>Review class exam scores</span>
                </a>
            </div>
        </section>

<?php require_once "../includes/footer.php"; ?>
