<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_admin(): void {
    if (empty($_SESSION['admin_id'])) {
        redirect(BASE_URL . '/admin/login.php');
    }
}

function admin_login(string $email, string $password): bool {
    $pdo  = get_db();
    $stmt = $pdo->prepare('SELECT id, password FROM admins WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        return true;
    }
    return false;
}

function admin_logout(): void {
    session_destroy();
    redirect(BASE_URL . '/admin/login.php');
}