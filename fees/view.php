
<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$fee_query = mysqli_query($conn, "
    SELECT
        fees.id,
        fees.student_id,
        fees.amount,
        fees.paid_amount,
        fees.due_date,
        fees.payment_date,
        fees.status,
        fees.remarks,
        users.name,
        students.student_code
    FROM fees
    INNER JOIN students ON fees.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    ORDER BY fees.id DESC
");

$page_title = "AcademyHub - Fees";
$topbar_title = "Fee Management";
$topbar_subtitle = "Track student fee invoices, payments, and balances";
$base_path = "../";
$active_nav = "fees_view";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <div class="page-actions">
            <h2 style="margin: 0;">Fee Management</h2>
            <div class="page-actions-group">
                <a href="add.php" class="add-button">+ Add New Fee</a>
                <a href="report.php" class="back-button">Fee Report</a>
                <a href="../admin/dashboard.php" class="back-button">Back to Dashboard</a>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="student-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student Code</th>
                        <th>Student Name</th>
                        <th>Total Fee</th>
                        <th>Paid Amount</th>
                        <th>Remaining</th>
                        <th>Due Date</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($fee_query) > 0) { ?>
                        <?php while ($fee = mysqli_fetch_assoc($fee_query)) { ?>
                            <tr>
                                <td><?php echo $fee['id']; ?></td>
                                <td><?php echo htmlspecialchars($fee['student_code']); ?></td>
                                <td><?php echo htmlspecialchars($fee['name']); ?></td>
                                <td><?php echo number_format($fee['amount'], 2); ?></td>
                                <td><?php echo number_format($fee['paid_amount'], 2); ?></td>
                                <td><?php echo number_format($fee['amount'] - $fee['paid_amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($fee['due_date']); ?></td>
                                <td><?php echo htmlspecialchars($fee['payment_date'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($fee['status']); ?></td>
                                <td><?php echo htmlspecialchars($fee['remarks'] ?? ''); ?></td>
                                <td>
                                    <a href="edit.php?id=<?php echo $fee['id']; ?>" class="edit-button">Edit</a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="11">No fee records found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once "../includes/footer.php"; ?>
