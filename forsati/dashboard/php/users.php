<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';
dashboard_require_admin();

$dashboardTitle = 'إدارة المستخدمين';
$dashboardTitleKey = 'dash_users_title';
$activeDashboardPage = 'users';
$users = [];
$message = '';
$messageType = 'success';
$databaseAvailable = true;

try {
    require __DIR__ . '/../../config/db.php';
} catch (PDOException $exception) {
    error_log('Forsati users database connection error: ' . $exception->getMessage());
    $message = 'dash_db_connection_error';
    $messageType = 'danger';
    $databaseAvailable = false;
}

if ($databaseAvailable && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $role = (string) ($_POST['role'] ?? '');

    if (!dashboard_csrf_valid()) {
        $message = 'dash_form_expired';
        $messageType = 'danger';
    } elseif ($userId === false || $userId === null || $userId < 1
        || !in_array($role, ['admin', 'editor', 'user'], true)) {
        $message = 'dash_invalid_role';
        $messageType = 'danger';
    } elseif ($userId === (int) ($dashboardUser['id'] ?? 0) && $role !== 'admin') {
        $message = 'dash_self_role_change';
        $messageType = 'warning';
    } else {
        try {
            $update = $pdo->prepare('UPDATE users SET `role` = :role WHERE id = :id');
            $update->execute(['role' => $role, 'id' => $userId]);
            if ($update->rowCount() > 0) {
                $message = 'dash_role_updated';
            } else {
                $message = 'dash_role_no_change';
            }
        } catch (PDOException $exception) {
            error_log('Forsati user role update error: ' . $exception->getMessage());
            $message = 'dash_role_update_error';
            $messageType = 'danger';
        }
    }
}

if ($databaseAvailable) {
    try {
        $users = $pdo->query('SELECT id, name, email, `role` FROM users ORDER BY id DESC')->fetchAll();
    } catch (PDOException $exception) {
        error_log('Forsati users list error: ' . $exception->getMessage());
        $message = 'dash_users_load_error';
        $messageType = 'danger';
    }
}

require __DIR__ . '/_header.php';
?>
<?php if ($message !== ''): ?>
    <div class="alert alert-<?= dashboard_h($messageType) ?> dashboard-alert" role="status"
         data-i18n="<?= dashboard_h($message) ?>"><?= dashboard_h(dashboard_message_fallback($message)) ?></div>
<?php endif; ?>
<div class="dashboard-table-wrap">
    <table class="table dashboard-table table-hover">
        <thead>
        <tr>
            <th scope="col" data-i18n="dash_users_id">#</th>
            <th scope="col" data-i18n="dash_user_name">الاسم</th>
            <th scope="col" data-i18n="dash_email">البريد الإلكتروني</th>
            <th scope="col" data-i18n="dash_current_role">الصلاحية</th>
            <th scope="col" data-i18n="dash_update_role">تحديث الصلاحية</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= dashboard_h($user['id']) ?></td>
                <td><?= dashboard_h($user['name']) ?></td>
                <td><?= dashboard_h($user['email']) ?></td>
                <td data-i18n="<?= $user['role'] === 'admin' ? 'dash_role_admin_option' : ($user['role'] === 'editor' ? 'dash_role_editor_option' : 'dash_role_user') ?>">
                    <?= dashboard_h($user['role']) ?>
                </td>
                <td>
                    <form class="d-flex flex-wrap gap-2" method="post" action="users.php">
                        <input type="hidden" name="csrf_token" value="<?= dashboard_h($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="user_id" value="<?= dashboard_h($user['id']) ?>">
                        <select class="form-select form-select-sm" name="role" aria-label="صلاحية المستخدم"
                                data-i18n-aria-label="dash_user_role_aria"
                                style="width:auto; min-width:130px">
                            <?php foreach (['user' => 'dash_role_user', 'editor' => 'dash_role_editor_option', 'admin' => 'dash_role_admin_option'] as $roleValue => $roleLabel): ?>
                                <option value="<?= dashboard_h($roleValue) ?>"
                                    data-i18n="<?= dashboard_h($roleLabel) ?>"
                                    <?= $user['role'] === $roleValue ? 'selected' : '' ?>>
                                    <?= dashboard_h(dashboard_message_fallback($roleLabel)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-madar" type="submit" data-i18n="dash_update">تحديث</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($users === []): ?>
            <tr><td class="text-center text-secondary py-4" colspan="5" data-i18n="dash_empty_users">لا يوجد مستخدمون.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
