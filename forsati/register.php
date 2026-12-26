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
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errorKey = 'error_csrf';
    } elseif ($name === '' || $email === '' || $password === '') {
        $errorKey = 'error_required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorKey = 'error_invalid_email';
    } elseif (strlen($password) < 8) {
        $errorKey = 'error_password_short';
    } else {
        try {
            require __DIR__ . '/config/db.php';
            $duplicateQuery = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $duplicateQuery->execute(['email' => $email]);

            if ($duplicateQuery->fetch()) {
                $errorKey = 'error_email_exists';
            } else {
                $insertQuery = $pdo->prepare(
                    "INSERT INTO users (name, email, password, `role`) "
                    . "VALUES (:name, :email, :password, 'user')"
                );
                $insertQuery->execute([
                    'name' => $name,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                header('Location: login.php?registered=1');
                exit;
            }
        } catch (PDOException $exception) {
            error_log('Forsati registration error: ' . $exception->getMessage());
            $errorKey = $exception->getCode() === '23000'
                ? 'error_email_exists'
                : 'error_database';
        }
    }
}

$pageTitle = 'إنشاء حساب | فرصتي';
$pageTitleKey = 'register_title';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-page">
    <div class="container">
        <section class="auth-card reveal" aria-labelledby="register-heading">
            <h1 id="register-heading" data-i18n="register_heading">أنشئ حسابك</h1>
            <p data-i18n="register_description">أنشئ حساباً لتتمكن من التقديم على الفرص.</p>

            <?php if ($errorKey !== ''): ?>
                <div class="form-message form-message-error" role="alert" data-i18n="<?= escapeHtml($errorKey) ?>">
                    <?= escapeHtml($errorKey) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="register.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                <div class="form-field">
                    <label for="name" data-i18n="name_label">الاسم الكامل</label>
                    <input id="name" name="name" type="text" autocomplete="name" maxlength="120"
                           value="<?= escapeHtml($name) ?>" required>
                </div>
                <div class="form-field">
                    <label for="email" data-i18n="email_label">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="254"
                           value="<?= escapeHtml($email) ?>" required>
                </div>
                <div class="form-field">
                    <label for="password" data-i18n="password_label">كلمة المرور</label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                           minlength="8" required>
                </div>
                <button class="button button-primary" type="submit" data-i18n="register_submit">إنشاء حساب</button>
            </form>

            <p class="auth-switch">
                <span data-i18n="already_have_account">لديك حساب بالفعل؟</span>
                <a href="login.php" data-i18n="login_link">تسجيل الدخول</a>
            </p>
        </section>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
