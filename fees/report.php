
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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Report - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <h2>Fee Management Report</h2>

        <h3>Total Fee Summary</h3>

        <div class="table-wrapper">

            <table class="student-table">

                <thead>
                    <tr>
                        <th>Total Records</th>
                        <th>Total Fee</th>
                        <th>Total Paid</th>
                        <th>Total Remaining</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td><?php echo $summary['total_records']; ?></td>

                        <td>
                            <?php echo number_format($summary['total_fee'], 2); ?>
                        </td>

                        <td>
                            <?php echo number_format($summary['total_paid'], 2); ?>
                        </td>

                        <td>
                            <?php echo number_format($summary['total_remaining'], 2); ?>
                        </td>
                    </tr>
                </tbody>

            </table>

        </div>

        <h3>Payment Status Summary</h3>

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
                                <td>
                                    <?php echo htmlspecialchars($status['status']); ?>
                                </td>

                                <td>
                                    <?php echo $status['total']; ?>
                                </td>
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

                                <td>
                                    <?php echo htmlspecialchars($report['student_code']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($report['name']); ?>
                                </td>

                                <td>
                                    <?php echo $report['total_records']; ?>
                                </td>

                                <td>
                                    <?php echo number_format($report['total_fee'], 2); ?>
                                </td>

                                <td>
                                    <?php echo number_format($report['total_paid'], 2); ?>
                                </td>

                                <td>
                                    <?php echo number_format($report['total_remaining'], 2); ?>
                                </td>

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

        <br>

        <a href="view.php" class="back-button">Back to Fee Management</a>

    </div>

</body>
</html>
