
<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

// Total Fee Summary
$summary_query = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(amount), 0) AS total_fee,
        COALESCE(SUM(paid_amount), 0) AS total_paid,
        COALESCE(SUM(amount - paid_amount), 0) AS total_remaining,
        COUNT(*) AS total_records
    FROM fees
");

$summary = mysqli_fetch_assoc($summary_query);

// Payment Status Summary
$status_query = mysqli_query($conn, "
    SELECT
        status,
        COUNT(*) AS total
    FROM fees
    GROUP BY status
");

// Student-wise Fee Report
$report_query = mysqli_query($conn, "
    SELECT
        users.name,
        students.student_code,
        COUNT(fees.id) AS total_records,
        SUM(fees.amount) AS total_fee,
        SUM(fees.paid_amount) AS total_paid,
        SUM(fees.amount - fees.paid_amount) AS total_remaining
    FROM fees
    INNER JOIN students ON fees.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    GROUP BY students.id, users.name, students.student_code
    ORDER BY users.name ASC
");

$page_title = "AcademyHub - Fee Report";
$topbar_title = "Fee Management Report";
$topbar_subtitle = "Financial breakdown by payment status and student";
$base_path = "../";
$active_nav = "fees_report";

require_once "../includes/header.php";
?>

    <div class="dashboard-cards">
        <div class="dashboard-card">
            <h3>Total Records</h3>
            <p><?php echo (int) $summary['total_records']; ?></p>
        </div>
        <div class="dashboard-card">
            <h3>Total Fee</h3>
            <p><?php echo number_format($summary['total_fee'], 2); ?></p>
        </div>
        <div class="dashboard-card card-emerald">
            <h3>Total Paid</h3>
            <p><?php echo number_format($summary['total_paid'], 2); ?></p>
        </div>
        <div class="dashboard-card card-rose">
            <h3>Total Remaining</h3>
            <p><?php echo number_format($summary['total_remaining'], 2); ?></p>
        </div>
    </div>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Payment Status Summary</h2>
            <a href="view.php" class="back-button">Back to Fee Management</a>
        </div>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>Payment Status</th>
                        <th>Total Records</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($status_query) > 0) { ?>
                        <?php while ($status = mysqli_fetch_assoc($status_query)) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($status['status']); ?></td>
                                <td><?php echo $status['total']; ?></td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="2">No fee records found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <h3>Student-wise Fee Report</h3>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>Student Code</th>
                        <th>Student Name</th>
                        <th>Total Records</th>
                        <th>Total Fee</th>
                        <th>Total Paid</th>
                        <th>Remaining</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($report_query) > 0) { ?>
                        <?php while ($report = mysqli_fetch_assoc($report_query)) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($report['student_code']); ?></td>
                                <td><?php echo htmlspecialchars($report['name']); ?></td>
                                <td><?php echo $report['total_records']; ?></td>
                                <td><?php echo number_format($report['total_fee'], 2); ?></td>
                                <td><?php echo number_format($report['total_paid'], 2); ?></td>
                                <td><?php echo number_format($report['total_remaining'], 2); ?></td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="6">No fee records found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
