
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
?>

<?php
require_once "../config/db_connect.php";

$summary_query = mysqli_query($conn, "
    SELECT
        (SELECT COUNT(*) FROM students) AS total_students,
        (SELECT COUNT(*) FROM teachers) AS total_teachers,
        (SELECT COUNT(*) FROM classes) AS total_classes,
        (SELECT COALESCE(SUM(amount), 0) FROM fees) AS total_fees,
        (SELECT COALESCE(SUM(paid_amount), 0) FROM fees) AS total_paid,
        (SELECT COUNT(*) FROM attendance) AS total_attendance
");

$summary_data = $summary_query ? mysqli_fetch_assoc($summary_query) : null;
if (!$summary_data) {
    error_log("Admin dashboard summary query failed: " . mysqli_error($conn));
    $summary_data = [
        'total_students' => 0,
        'total_teachers' => 0,
        'total_classes' => 0,
        'total_fees' => 0,
        'total_paid' => 0,
        'total_attendance' => 0
    ];
}

$total_students = (int) ($summary_data['total_students'] ?? 0);
$total_teachers = (int) ($summary_data['total_teachers'] ?? 0);
$total_classes = (int) ($summary_data['total_classes'] ?? 0);
$total_fees = (float) ($summary_data['total_fees'] ?? 0);
$total_paid = (float) ($summary_data['total_paid'] ?? 0);
$total_attendance = (int) ($summary_data['total_attendance'] ?? 0);
$total_remaining = $total_fees - $total_paid;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Admin Dashboard</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <h2>AcademyHub</h2>

        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="../students/view.php">Students</a>
        <a href="../teachers/view.php">Teachers</a>
        <a href="../classes/view.php">Classes</a>
        <div class="dropdown">
    <a href="javascript:void(0)" class="dropdown-button" onclick="toggleDropdown(this)">
        Attendance
        <span class="dropdown-arrow">⌄</span>
    </a>

    <div class="dropdown-content">
        <a href="../attendance/mark.php">Mark Attendance</a>
        <a href="../attendance/view.php">Attendance Records</a>
        <a href="../attendance/report.php">Attendance Report</a>
    </div>
</div>
        
<div class="dropdown">

    <a href="javascript:void(0)" class="dropdown-button" onclick="toggleDropdown(this)">
        Fees
        <span class="dropdown-arrow">⌄</span>
    </a>

    <div class="dropdown-content">
        <a href="../fees/view.php">Fees List</a>
        <a href="../fees/report.php">Fee Report</a>
    </div>

</div>

       
<div class="dropdown">

    <a href="javascript:void(0)" class="dropdown-button" onclick="toggleDropdown(this)">
        Exams
        <span class="dropdown-arrow">⌄</span>
    </a>

    <div class="dropdown-content">
        <a href="../exams/add_exam.php">Add Exam</a>
        <a href="../exams/view_exams.php">Exam Records</a>
        <a href="../exams/add_result.php">Add Result</a>
        <a href="../exams/view_results.php">View Results</a>
    </div>

</div>

        <a href="../announcements/view.php">Announcements</a>
        <a href="create_admin.php">Create Admin</a>
        <a href="../change_password.php">Change Password</a>

        <form action="../logout.php" method="POST" class="logout-form">
            <?php echo csrf_input(); ?>
            <button type="submit" class="logout-link">Logout</button>
        </form>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <h2>Admin Dashboard</h2>

            <p>
                Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>
            </p>
        </div>

        <h2>Dashboard Overview</h2>

        <br>

        <div class="dashboard-cards">

            <div class="dashboard-card">
                <h3>Total Students</h3>
                <p><?php echo $total_students; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Teachers</h3>
               <p><?php echo $total_teachers; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Classes</h3>
               <p><?php echo $total_classes; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Fees</h3>
                <p><?php echo number_format($total_fees, 2); ?></p>
            </div>


            <div class="dashboard-card">
                <h3>Paid Amount</h3>
                <p><?php echo number_format($total_paid, 2); ?></p>
            </div>
            
            <div class="dashboard-card">
                <h3>Remaining Amount</h3>
                <p><?php echo number_format($total_remaining, 2); ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Attendance Records</h3>
                <p><?php echo $total_attendance; ?></p>
            </div>

            </div>

        </div>

    </main>

</div>

 
<script>
function toggleDropdown(element) {
    element.parentElement.classList.toggle("active");
}
</script>

</body>
</html>
