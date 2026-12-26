<?php

declare(strict_types=1);

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorKey = '';
$email = '';
$showRegistrationSuccess = isset($_GET['registered']) && $_GET['registered'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errorKey = 'error_csrf';
    } elseif ($email === '' || $password === '') {
        $errorKey = 'error_required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorKey = 'error_invalid_email';
    } else {
        try {
            require __DIR__ . '/config/db.php';
            $query = $pdo->prepare(
                'SELECT id, name, email, password, `role` FROM users WHERE email = :email LIMIT 1'
            );
            $query->execute(['email' => $email]);
            $user = $query->fetch();

            if (!$user || !password_verify($password, (string) $user['password'])) {
                $errorKey = 'error_login';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => (string) $user['name'],
                    'email' => (string) $user['email'],
                    'role' => (string) $user['role'],
                ];
                unset($_SESSION['csrf_token']);

                $role = strtolower((string) $user['role']);
                header('Location: ' . (in_array($role, ['admin', 'editor'], true)
                    ? 'dashboard/php/index.php'
                    : 'index.php'));
                exit;
            }
        } catch (PDOException $exception) {
            error_log('Forsati login error: ' . $exception->getMessage());
            $errorKey = 'error_database';
        }
    }
}

$pageTitle = 'تسجيل الدخول | فرصتي';
$pageTitleKey = 'login_title';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-page">
    <div class="container">
        <section class="auth-card reveal" aria-labelledby="login-heading">
            <h1 id="login-heading" data-i18n="login_heading">مرحباً بعودتك</h1>
            <p data-i18n="login_description">سجّل الدخول لمتابعة فرصك.</p>

            <?php if ($showRegistrationSuccess): ?>
                <div class="form-message form-message-success" role="status" data-i18n="registration_success">
                    تم إنشاء حسابك بنجاح. يمكنك الآن تسجيل الدخول.
                </div>
            <?php endif; ?>
            <?php if ($errorKey !== ''): ?>
                <div class="form-message form-message-error" role="alert" data-i18n="<?= escapeHtml($errorKey) ?>">
                    <?= escapeHtml($errorKey) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                <div class="form-field">
                    <label for="email" data-i18n="email_label">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="254"
                           value="<?= escapeHtml($email) ?>" required>
                </div>
                <div class="form-field">
                    <label for="password" data-i18n="password_label">كلمة المرور</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="button button-primary" type="submit" data-i18n="login_submit">تسجيل الدخول</button>
            </form>

            <p class="auth-switch">
                <span data-i18n="no_account">ليس لديك حساب؟</span>
                <a href="register.php" data-i18n="register_link">إنشاء حساب</a>
            </p>
        </section>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
