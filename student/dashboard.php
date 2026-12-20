
<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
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
$total_fee = 0;
$paid_fee = 0;
$remaining_fee = 0;
$total_results = 0;
$my_classes = null;

// Active class summary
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
$announcement_stmt = mysqli_prepare($conn, "
    SELECT
        announcements.id,
        announcements.title,
        announcements.message,
        announcements.created_at,
        users.name AS posted_by_name
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    LEFT JOIN announcement_reads
        ON announcement_reads.announcement_id = announcements.id
        AND announcement_reads.user_id = ?
    WHERE announcements.target_role IN ('all', 'student')
    AND announcements.teacher_deleted_at IS NULL
    AND (
        announcements.target_class_id IS NULL
        OR EXISTS (
            SELECT 1
            FROM enrollments
            INNER JOIN students ON enrollments.student_id = students.id
            WHERE students.user_id = ?
            AND enrollments.class_id = announcements.target_class_id
            AND enrollments.status = 'Active'
        )
    )
    AND (
        announcement_reads.read_at IS NULL
        OR announcement_reads.read_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
    )
    ORDER BY announcements.id DESC
    LIMIT 5
");
mysqli_stmt_bind_param($announcement_stmt, "ii", $user_id, $user_id);
mysqli_stmt_execute($announcement_stmt);
$announcement_result = mysqli_stmt_get_result($announcement_stmt);
$dashboard_announcements = [];
while ($announcement = mysqli_fetch_assoc($announcement_result)) {
    $dashboard_announcements[] = $announcement;
}
mysqli_stmt_close($announcement_stmt);

// Latest class notes and assignments
$materials_stmt = mysqli_prepare($conn, "
    SELECT class_materials.id, class_materials.title, class_materials.description,
        class_materials.category, class_materials.original_file_name,
        class_materials.uploaded_at, classes.class_name
    FROM class_materials
    INNER JOIN classes ON class_materials.class_id = classes.id
    WHERE EXISTS (
        SELECT 1
        FROM students
        INNER JOIN enrollments ON enrollments.student_id = students.id
        WHERE students.user_id = ?
        AND enrollments.class_id = class_materials.class_id
        AND enrollments.status = 'Active'
    )
    ORDER BY class_materials.uploaded_at DESC, class_materials.id DESC
    LIMIT 5
");
mysqli_stmt_bind_param($materials_stmt, "i", $user_id);
mysqli_stmt_execute($materials_stmt);
$dashboard_materials = mysqli_stmt_get_result($materials_stmt);

if (count($dashboard_announcements) > 0) {
    $mark_announcement_read = mysqli_prepare($conn, "
        INSERT IGNORE INTO announcement_reads (user_id, announcement_id)
        VALUES (?, ?)
    ");
    foreach ($dashboard_announcements as $announcement) {
        $announcement_id = (int) $announcement['id'];
        mysqli_stmt_bind_param($mark_announcement_read, "ii", $user_id, $announcement_id);
        mysqli_stmt_execute($mark_announcement_read);
    }
    mysqli_stmt_close($mark_announcement_read);
}

$page_title = "AcademyHub - Student Dashboard";
$topbar_title = "Student Dashboard";
$topbar_subtitle = "Track your fees, exam results, and notices";
$base_path = "../";
$active_nav = "dashboard";

require_once "../includes/header.php";
?>

        <!-- Dashboard Summary -->
        <div class="dashboard-cards">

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
                                    <td><?php echo htmlspecialchars($class['section_name']); ?></td>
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

            <?php if (count($dashboard_announcements) > 0): ?>

                <?php foreach ($dashboard_announcements as $announcement): ?>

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

                <?php endforeach; ?>

            <?php else: ?>

                <p>No announcements available.</p>

            <?php endif; ?>

        </section>

        <section class="student-container">
            <div class="page-actions">
                <h2 class="form-title" style="margin: 0;">Latest Notes and Assignments</h2>
                <a href="materials.php" class="back-button">View All Materials</a>
            </div>
            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Class</th>
                            <th>File</th>
                            <th>Download</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($dashboard_materials) > 0): ?>
                            <?php while ($material = mysqli_fetch_assoc($dashboard_materials)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($material['title']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($material['category'])); ?></td>
                                    <td><?php echo htmlspecialchars($material['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($material['original_file_name']); ?></td>
                                    <td><a href="../materials/download.php?id=<?php echo (int) $material['id']; ?>" class="add-button">Download</a></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5">No notes or assignments are available for your active classes.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

<?php require_once "../includes/footer.php"; ?>
