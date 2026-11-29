<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function hhCurrentUser(): ?array
{
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    $role = $_SESSION['vaiTro'] ?? null;

    if ($userId === false || $userId < 1 || !is_string($role) || $role === '') {
        return null;
    }

    return array(
        'id' => (int) $userId,
        'username' => isset($_SESSION['ten_dang_nhap']) && is_string($_SESSION['ten_dang_nhap'])
            ? $_SESSION['ten_dang_nhap']
            : '',
        'role' => $role,
    );
}

function hhIsLoggedIn(): bool
{
    return hhCurrentUser() !== null;
}

function hhRequireAuth(): array
{
    $user = hhCurrentUser();
    if ($user === null) {
        header('Location: /HappyHome/welcome.php');
        exit();
    }

    return $user;
}

function hhRequireRole(array $roles): array
{
    $user = hhRequireAuth();
    if (!in_array($user['role'], $roles, true)) {
        header('Location: /HappyHome/welcome.php');
        exit();
    }

    return $user;
}