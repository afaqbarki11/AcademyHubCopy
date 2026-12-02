
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];

$name = htmlspecialchars($_SESSION['name'] ?? 'Student');

// Get logged-in student's ID
$student_query = mysqli_query($conn, "
    SELECT id, student_code
    FROM students
    WHERE user_id = $user_id
");

$student = mysqli_fetch_assoc($student_query);
$student_id = $student ? (int) $student['id'] : 0;

// Default values
$total_attendance = 0;
$present_count = 0;
$absent_count = 0;
$total_fee = 0;
$paid_fee = 0;
$remaining_fee = 0;
$total_results = 0;
$my_classes = null;

// Personal attendance summary
if ($student_id > 0) {

    $my_classes = mysqli_query($conn, "
        SELECT classes.class_name, sections.section_name, enrollments.enrollment_date
        FROM enrollments
        INNER JOIN classes ON enrollments.class_id = classes.id
        INNER JOIN sections ON enrollments.section_id = sections.id
        WHERE enrollments.student_id = $student_id
        AND enrollments.status = 'Active'
        ORDER BY classes.class_name ASC, sections.section_name ASC
    ");

    $attendance_query = mysqli_query($conn, "
        SELECT
            COUNT(*) AS total,
            SUM(LOWER(status) = 'present') AS present,
            SUM(LOWER(status) = 'absent') AS absent
        FROM attendance
        WHERE student_id = $student_id
    ");

    $attendance_data = mysqli_fetch_assoc($attendance_query);

    $total_attendance = (int) $attendance_data['total'];
    $present_count = (int) $attendance_data['present'];
    $absent_count = (int) $attendance_data['absent'];

    // Personal fees summary
    $fee_query = mysqli_query($conn, "
        SELECT
            COALESCE(SUM(amount), 0) AS total_fee,
            COALESCE(SUM(paid_amount), 0) AS paid_fee
        FROM fees
        WHERE student_id = $student_id
    ");

    $fee_data = mysqli_fetch_assoc($fee_query);

    $total_fee = (float) $fee_data['total_fee'];
    $paid_fee = (float) $fee_data['paid_fee'];
    $remaining_fee = $total_fee - $paid_fee;

    // Personal exam results count
    $result_query = mysqli_query($conn, "
        SELECT COUNT(*) AS total
        FROM results
        WHERE student_id = $student_id
    ");

    $result_data = mysqli_fetch_assoc($result_query);
    $total_results = (int) $result_data['total'];
}

// Latest attendance records
$latest_attendance = null;

if ($student_id > 0) {
    $latest_attendance = mysqli_query($conn, "
        SELECT attendance_date, status, remarks
        FROM attendance
        WHERE student_id = $student_id
        ORDER BY attendance_date DESC, id DESC
        LIMIT 5
    ");
}

// Latest fee records
$latest_fees = null;

if ($student_id > 0) {
    $latest_fees = mysqli_query($conn, "
        SELECT amount, paid_amount, due_date, status
        FROM fees
        WHERE student_id = $student_id
        ORDER BY id DESC
        LIMIT 5
    ");
}

// Latest exam results
$latest_results = null;

if ($student_id > 0) {
    $latest_results = mysqli_query($conn, "
        SELECT
            exams.exam_name,
            exams.total_marks,
            results.marks_obtained,
            results.grade,
            results.remarks
        FROM results
        INNER JOIN exams ON results.exam_id = exams.id
        WHERE results.student_id = $student_id
        ORDER BY results.id DESC
        LIMIT 5
    ");
}

// Student announcements
$announcement_query = mysqli_query($conn, "
    SELECT
        announcements.title,
        announcements.message,
        announcements.created_at,
        users.name AS posted_by_name
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    WHERE announcements.target_role IN ('all', 'student')
    ORDER BY announcements.id DESC
    LIMIT 5
");

$page_title = "AcademyHub - Student Dashboard";
$topbar_title = "Student Dashboard";
$topbar_subtitle = "Track your attendance, fees, exam results, and notices";
$base_path = "../";
$active_nav = "dashboard";

require_once "../includes/header.php";
?>

        <!-- Dashboard Summary -->
        <div class="dashboard-cards">

            <div class="dashboard-card">
                <h3>Total Attendance</h3>
                <p><?php echo $total_attendance; ?></p>
            </div>

            <div class="dashboard-card card-emerald">
                <h3>Present</h3>
                <p><?php echo $present_count; ?></p>
            </div>

            <div class="dashboard-card card-rose">
                <h3>Absent</h3>
                <p><?php echo $absent_count; ?></p>
            </div>

            <div class="dashboard-card card-sky">
                <h3>Total Results</h3>
                <p><?php echo $total_results; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Fee</h3>
                <p><?php echo number_format($total_fee, 2); ?></p>
            </div>

            <div class="dashboard-card card-emerald">
                <h3>Paid Fee</h3>
                <p><?php echo number_format($paid_fee, 2); ?></p>
            </div>

            <div class="dashboard-card card-amber">
                <h3>Remaining Fee</h3>
                <p><?php echo number_format($remaining_fee, 2); ?></p>
            </div>

        </div>

        <section class="student-container">
            <div class="page-actions">
                <h2 class="form-title" style="margin: 0;">My Enrolled Classes</h2>
                <a href="classes.php" class="back-button">View All Classes</a>
            </div>
            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Section / Batch</th>
                            <th>Enrollment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($my_classes && mysqli_num_rows($my_classes) > 0): ?>
                            <?php while ($class = mysqli_fetch_assoc($my_classes)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                    <td>                                    <?php echo htmlspecialchars($class['section_name']); ?></td>
                                    <td><?php echo htmlspecialchars($class['enrollment_date']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">You are not enrolled in an active class.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>


        <!-- Attendance Section -->
        <section id="attendance" class="student-container">

            <h2 class="form-title">My Recent Attendance</h2>

            <div class="table-wrapper">

                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($latest_attendance && mysqli_num_rows($latest_attendance) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($latest_attendance)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['attendance_date']); ?></td>
                                <td><?php echo htmlspecialchars($row['status']); ?></td>
                                <td><?php echo htmlspecialchars($row['remarks'] ?? ''); ?></td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3">No attendance records found.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </section>


        <!-- Fees Section -->
        <section id="fees" class="student-container">

            <h2 class="form-title">My Recent Fees</h2>

            <div class="table-wrapper">

                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Total Fee</th>
                            <th>Paid Amount</th>
                            <th>Remaining</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($latest_fees && mysqli_num_rows($latest_fees) > 0): ?>

                        <?php while ($fee = mysqli_fetch_assoc($latest_fees)): ?>
                            <tr>
                                <td><?php echo number_format($fee['amount'], 2); ?></td>
                                <td><?php echo number_format($fee['paid_amount'], 2); ?></td>
                                <td><?php echo number_format($fee['amount'] - $fee['paid_amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($fee['due_date']); ?></td>
                                <td><?php echo htmlspecialchars($fee['status']); ?></td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">No fee records found.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </section>


        <!-- Results Section -->
        <section id="results" class="student-container">

            <h2 class="form-title">My Recent Exam Results</h2>

            <div class="table-wrapper">

                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Exam</th>
                            <th>Total Marks</th>
                            <th>Obtained Marks</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($latest_results && mysqli_num_rows($latest_results) > 0): ?>

                        <?php while ($result = mysqli_fetch_assoc($latest_results)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($result['exam_name']); ?></td>
                                <td><?php echo htmlspecialchars($result['total_marks']); ?></td>
                                <td><?php echo htmlspecialchars($result['marks_obtained']); ?></td>
                                <td><?php echo htmlspecialchars($result['grade']); ?></td>
                                <td><?php echo htmlspecialchars($result['remarks'] ?? ''); ?></td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">No exam results found.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </section>


        <!-- Announcements Section -->
        <section id="announcements" class="student-container">

            <h2 class="form-title">Latest Announcements</h2>

            <?php if (mysqli_num_rows($announcement_query) > 0): ?>

                <?php while ($announcement = mysqli_fetch_assoc($announcement_query)): ?>

                    <div class="student-form">

                        <h3>
                            <?php echo htmlspecialchars($announcement['title']); ?>
                        </h3>

                        <p>
                            <?php echo nl2br(htmlspecialchars($announcement['message'])); ?>
                        </p>

                        <small>
                            Posted by:
                            <?php echo htmlspecialchars($announcement['posted_by_name']); ?>
                            |
                            <?php echo htmlspecialchars($announcement['created_at']); ?>
                        </small>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p>No announcements available.</p>

            <?php endif; ?>

        </section>

<?php require_once "../includes/footer.php"; ?>
