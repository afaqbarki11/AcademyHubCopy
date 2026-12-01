<?php

function require_role(string ...$roles): void
{
    if (!isset($_SESSION['user_id'], $_SESSION['role']) || !in_array($_SESSION['role'], $roles, true)) {
        header("Location: ../login.php");
        exit();
    }
}

function is_head_admin(mysqli $conn): bool
{
    if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        $_SESSION['is_head_admin'] = 0;
        return false;
    }

    $user_id = (int) $_SESSION['user_id'];
    $stmt = mysqli_prepare($conn, "
        SELECT is_head_admin
        FROM users
        WHERE id = ? AND role = 'admin'
        LIMIT 1
    ");

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    $is_head = $row && (int) $row['is_head_admin'] === 1;
    $_SESSION['is_head_admin'] = $is_head ? 1 : 0;

    return $is_head;
}

function require_head_admin(mysqli $conn): void
{
    require_role('admin');

    if (!is_head_admin($conn)) {
        header("Location: dashboard.php?error=head_admin_only");
        exit();
    }
}
