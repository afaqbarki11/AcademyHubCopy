
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$announcement_query = mysqli_query($conn, "
    SELECT
        announcements.id,
        announcements.title,
        announcements.message,
        announcements.target_role,
        announcements.created_at,
        users.name AS posted_by_name
    FROM announcements
    INNER JOIN users ON announcements.posted_by = users.id
    ORDER BY announcements.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements</title>

    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Announcements</h2>

    <a href="add.php" class="add-button">Add New Announcement</a>

    <br><br>

    <div class="table-wrapper">

        <table class="student-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Message</th>
                    <th>Target Audience</th>
                    <th>Posted By</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($announcement_query) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($announcement_query)): ?>

                        <tr>
                            <td><?php echo $row['id']; ?></td>

                            <td>
                                <?php echo htmlspecialchars($row['title']); ?>
                            </td>

                            <td>
                                <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(ucfirst($row['target_role'] === 'all' ? 'Everyone' : $row['target_role']));
                                ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['posted_by_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['created_at']); ?>
                            </td>

                            <td>
                                <a
                                    href="edit.php?id=<?php echo $row['id']; ?>"
                                    class="edit-button"
                                >
                                    Edit
                                </a>

                                <a
                                    href="delete.php?id=<?php echo $row['id']; ?>"
                                    class="delete-button"
                                >
                                    Delete
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No announcements found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <br>

    <a href="../admin/dashboard.php" class="back-button">
        Back to Dashboard
    </a>

</div>

</body>
</html>
