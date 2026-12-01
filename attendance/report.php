
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$total_query = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Present') AS present_count,
        SUM(status = 'Absent') AS absent_count,
        SUM(status = 'Late') AS late_count
    FROM attendance
");

$student_query = mysqli_query($conn, "
    SELECT
        students.student_code,
        users.name,
        COUNT(attendance.id) AS total_days,
        SUM(attendance.status = 'Present') AS present_days,
        SUM(attendance.status = 'Absent') AS absent_days,
        SUM(attendance.status = 'Late') AS late_days
    FROM attendance
    INNER JOIN students ON attendance.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    GROUP BY students.id, students.student_code, users.name
    ORDER BY users.name ASC
");

$attendance_error = !$total_query || !$student_query;
if ($attendance_error) {
    error_log("Attendance report query failed: " . mysqli_error($conn));
}

$total_data = $total_query ? (mysqli_fetch_assoc($total_query) ?: []) : [];
$total_data = array_merge([
    'total' => 0,
    'present_count' => 0,
    'absent_count' => 0,
    'late_count' => 0
], $total_data);

$page_title = "AcademyHub - Attendance Report";
$topbar_title = "Attendance Report";
$topbar_subtitle = "Aggregated attendance metrics across all students";
$base_path = "../";
$active_nav = "attendance_report";

require_once "../includes/header.php";
?>

<div class="dashboard-cards">
    <div class="dashboard-card">
        <h3>Total Records</h3>
        <p><?php echo (int) ($total_data['total'] ?? 0); ?></p>
    </div>
    <div class="dashboard-card card-emerald">
        <h3>Present</h3>
        <p><?php echo (int) ($total_data['present_count'] ?? 0); ?></p>
    </div>
    <div class="dashboard-card card-rose">
        <h3>Absent</h3>
        <p><?php echo (int) ($total_data['absent_count'] ?? 0); ?></p>
    </div>
    <div class="dashboard-card card-amber">
        <h3>Late</h3>
        <p><?php echo (int) ($total_data['late_count'] ?? 0); ?></p>
    </div>
</div>

<div class="student-container">
    <div class="page-actions">
        <h2 style="margin: 0;">Student-wise Attendance</h2>
        <div class="page-actions-group">
            <a href="view.php" class="back-button">Back to Attendance Records</a>
            <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="student-table">
            <thead>
                <tr>
                    <th>Student Code</th>
                    <th>Student Name</th>
                    <th>Total Days</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Late</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$attendance_error && mysqli_num_rows($student_query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($student_query)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['student_code']); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo (int) $row['total_days']; ?></td>
                            <td><?php echo (int) ($row['present_days'] ?? 0); ?></td>
                            <td><?php echo (int) ($row['absent_days'] ?? 0); ?></td>
                            <td><?php echo (int) ($row['late_days'] ?? 0); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">
                            <?php echo $attendance_error ? 'Attendance report is temporarily unavailable.' : 'No attendance records found.'; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
