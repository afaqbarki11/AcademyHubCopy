
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];

$fee_query = mysqli_prepare($conn, "
    SELECT
        fees.id,
        fees.amount,
        fees.paid_amount,
        fees.due_date,
        fees.payment_date,
        fees.status,
        fees.remarks
    FROM fees
    INNER JOIN students ON fees.student_id = students.id
    WHERE students.user_id = ?
    ORDER BY fees.id DESC
");

mysqli_stmt_bind_param($fee_query, "i", $user_id);
mysqli_stmt_execute($fee_query);

$result = mysqli_stmt_get_result($fee_query);

$total_fee = 0;
$paid_fee = 0;
$remaining_fee = 0;

$fees = [];

while ($fee = mysqli_fetch_assoc($result)) {
    $fees[] = $fee;

    $total_fee += (float) $fee['amount'];
    $paid_fee += (float) $fee['paid_amount'];
}

$remaining_fee = $total_fee - $paid_fee;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - My Fees</title>
    
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">My Fee Records</h2>

    <div class="dashboard-cards">

        <div class="dashboard-card">
            <h3>Total Fee</h3>
            <p><?php echo number_format($total_fee, 2); ?></p>
        </div>

        <div class="dashboard-card">
            <h3>Paid Amount</h3>
            <p><?php echo number_format($paid_fee, 2); ?></p>
        </div>

        <div class="dashboard-card">
            <h3>Remaining Fee</h3>
            <p><?php echo number_format($remaining_fee, 2); ?></p>
        </div>

    </div>

    <br>

    <div class="table-wrapper">

        <table class="student-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Total Fee</th>
                    <th>Paid Amount</th>
                    <th>Remaining</th>
                    <th>Due Date</th>
                    <th>Payment Date</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($fees) > 0): ?>

                    <?php foreach ($fees as $fee): ?>

                        <tr>
                            <td><?php echo $fee['id']; ?></td>

                            <td>
                                <?php echo number_format($fee['amount'], 2); ?>
                            </td>

                            <td>
                                <?php echo number_format($fee['paid_amount'], 2); ?>
                            </td>

                            <td>
                                <?php echo number_format(
                                    $fee['amount'] - $fee['paid_amount'], 2
                                ); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fee['due_date']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fee['payment_date'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fee['status']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fee['remarks'] ?? ''); ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">No fee records found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <br>

    <a href="dashboard.php" class="back-button">Back to Dashboard</a>

</div>

</body>
</html>
