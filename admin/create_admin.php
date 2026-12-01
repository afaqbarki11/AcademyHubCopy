<?php
session_start();

require_once "../config/db_connect.php";
require_once "../config/auth.php";

require_head_admin($conn);

$message = "";
$message_type = "error";
$created_admin_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $delete_id = filter_input(INPUT_POST, 'admin_id', FILTER_VALIDATE_INT);

        if (!$delete_id || $delete_id === (int) $_SESSION['user_id']) {
            $message = "You cannot delete your own Head Admin account.";
        } else {
            $check_stmt = mysqli_prepare($conn, "
                SELECT id, is_head_admin
                FROM users
                WHERE id = ? AND role = 'admin'
                LIMIT 1
            ");
            mysqli_stmt_bind_param($check_stmt, "i", $delete_id);
            mysqli_stmt_execute($check_stmt);
            $target = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt));
            mysqli_stmt_close($check_stmt);

            if (!$target) {
                $message = "Admin account not found.";
            } elseif ((int) $target['is_head_admin'] === 1) {
                $message = "Head Admin accounts cannot be deleted.";
            } else {
                $del_stmt = mysqli_prepare($conn, "
                    DELETE FROM users
                    WHERE id = ? AND role = 'admin' AND is_head_admin = 0
                ");
                mysqli_stmt_bind_param($del_stmt, "i", $delete_id);

                if (mysqli_stmt_execute($del_stmt)) {
                    $message = "Admin account (ID: " . $delete_id . ") deleted successfully.";
                    $message_type = "success";
                } else {
                    $message = "Unable to delete the Admin account.";
                }
                mysqli_stmt_close($del_stmt);
            }
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Enter a valid name and email address.";
        } elseif (strlen($password) < 8) {
            $message = "The password must contain at least 8 characters.";
        } elseif (!hash_equals($password, $confirm_password)) {
            $message = "The passwords do not match.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($check_stmt, "s", $email);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);

            if (mysqli_fetch_assoc($check_result)) {
                $message = "A user with this email address already exists.";
                mysqli_stmt_close($check_stmt);
            } else {
                mysqli_stmt_close($check_stmt);

                $insert_stmt = mysqli_prepare($conn, "
                    INSERT INTO users (name, email, password, role, is_head_admin)
                    VALUES (?, ?, ?, 'admin', 0)
                ");
                mysqli_stmt_bind_param(
                    $insert_stmt,
                    "sss",
                    $name,
                    $email,
                    $hashed_password
                );

                if (mysqli_stmt_execute($insert_stmt)) {
                    $created_admin_id = mysqli_insert_id($conn);
                    $message = "Admin account created successfully! Share Admin ID #" . $created_admin_id . " with the new admin to sign in.";
                    $message_type = "success";
                } else {
                    $message = "Unable to create the Admin account.";
                }

                mysqli_stmt_close($insert_stmt);
            }
        }
    }
}

$admins_query = mysqli_query($conn, "
    SELECT id, name, email, is_head_admin, created_at
    FROM users
    WHERE role = 'admin'
    ORDER BY is_head_admin DESC, id ASC
");

$page_title = "AcademyHub - Manage Admins";
$topbar_title = "Admin Management";
$topbar_subtitle = "Head Admin exclusive workspace to create and manage admin accounts";
$base_path = "../";
$active_nav = "create_admin";
$is_head_admin = true;

require_once "../includes/header.php";
?>

    <?php if ($message !== ""): ?>
        <div class="<?php echo $message_type === 'success' ? 'success-message' : 'error-message'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-split-grid">
        <section class="student-container">
            <h2 class="form-title">Create New Admin</h2>
            <p class="info-message">
                Admins created here receive standard Admin access. Only the Head Admin can add or remove other administrators.
            </p>

            <form method="POST" class="student-form">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="create">

                <label for="admin-name">Full Name</label>
                <input type="text" id="admin-name" name="name" placeholder="e.g. Sara Khan" required autocomplete="name">

                <label for="admin-email">Email Address</label>
                <input type="email" id="admin-email" name="email" placeholder="admin@academyhub.com" required autocomplete="email">

                <label for="admin-password">Password (min 8 characters)</label>
                <input type="password" id="admin-password" name="password" minlength="8" required autocomplete="new-password">

                <label for="admin-confirm">Confirm Password</label>
                <input type="password" id="admin-confirm" name="confirm_password" minlength="8" required autocomplete="new-password">

                <div class="form-actions">
                    <button type="submit">Create Admin Account</button>
                    <a href="dashboard.php" class="back-button">Back to Dashboard</a>
                </div>
            </form>
        </section>

        <section class="student-container">
            <h2 class="form-title">Administrator Directory</h2>
            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Admin ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role Level</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($admins_query && mysqli_num_rows($admins_query) > 0): ?>
                            <?php while ($admin = mysqli_fetch_assoc($admins_query)): ?>
                                <tr>
                                    <td><strong>#<?php echo (int) $admin['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($admin['name']); ?></td>
                                    <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                    <td>
                                        <?php if ((int) $admin['is_head_admin'] === 1): ?>
                                            <span class="role-badge badge-head-admin">Head Admin</span>
                                        <?php else: ?>
                                            <span class="role-badge badge-admin">Admin</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($admin['created_at']); ?></td>
                                    <td>
                                        <?php if ((int) $admin['is_head_admin'] === 1): ?>
                                            <span class="role-badge badge-neutral">Protected</span>
                                        <?php else: ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove admin #<?php echo (int) $admin['id']; ?>?');">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="admin_id" value="<?php echo (int) $admin['id']; ?>">
                                                <button type="submit" class="delete-button">Remove</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">No administrator accounts found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

<?php require_once "../includes/footer.php"; ?>
