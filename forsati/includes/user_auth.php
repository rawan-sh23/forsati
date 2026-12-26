<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function forsati_current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;
    $userId = is_array($user)
        ? filter_var($user['id'] ?? null, FILTER_VALIDATE_INT)
        : false;
    if (!is_array($user) || $userId === false || $userId === null || $userId < 1) {
        return null;
    }

    return $user;
}

function forsati_require_login(): array
{
    $user = forsati_current_user();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }

    return $user;
}

function forsati_csrf_valid(): bool
{
    return hash_equals(
        (string) ($_SESSION['csrf_token'] ?? ''),
        (string) ($_POST['csrf_token'] ?? '')
    );
}
