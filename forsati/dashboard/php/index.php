<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';

$dashboardTitle = 'لوحة التحكم';
$dashboardTitleKey = 'dash_title';
$activeDashboardPage = 'index';
$stats = null;
$databaseError = false;

try {
    require __DIR__ . '/../../config/db.php';
    $stats = $pdo->query(
        'SELECT '
        . '(SELECT COUNT(*) FROM users) AS total_users, '
        . '(SELECT COUNT(*) FROM opportunities) AS total_opportunities, '
        . '(SELECT COUNT(*) FROM applications) AS total_applications'
    )->fetch();
} catch (PDOException $exception) {
    error_log('Forsati dashboard statistics error: ' . $exception->getMessage());
    $databaseError = true;
}

require __DIR__ . '/_header.php';
?>
<?php if (($_GET['error'] ?? '') === 'admin_only'): ?>
    <div class="alert alert-warning dashboard-alert" role="alert" data-i18n="dash_admin_only">هذه الصفحة متاحة للمدير فقط.</div>
<?php endif; ?>
<?php if ($databaseError): ?>
    <div class="alert alert-danger dashboard-alert" role="alert" data-i18n="dash_statistics_error">تعذّر تحميل الإحصائيات. يرجى التحقق من اتصال قاعدة البيانات.</div>
<?php else: ?>
    <section class="row g-3 g-lg-4" aria-label="إحصائيات لوحة التحكم" data-i18n-aria-label="dash_statistics_aria">
        <div class="col-md-4">
            <article class="dashboard-card">
                <span class="dashboard-card-label" data-i18n="dash_total_users">إجمالي المستخدمين</span>
                <strong class="dashboard-card-number" data-count="<?= dashboard_h($stats['total_users']) ?>">0</strong>
            </article>
        </div>
        <div class="col-md-4">
            <article class="dashboard-card">
                <span class="dashboard-card-label" data-i18n="dash_total_opportunities">إجمالي الفرص</span>
                <strong class="dashboard-card-number" data-count="<?= dashboard_h($stats['total_opportunities']) ?>">0</strong>
            </article>
        </div>
        <div class="col-md-4">
            <article class="dashboard-card">
                <span class="dashboard-card-label" data-i18n="dash_total_applications">إجمالي طلبات التقديم</span>
                <strong class="dashboard-card-number" data-count="<?= dashboard_h($stats['total_applications']) ?>">0</strong>
            </article>
        </div>
    </section>
    <section class="dashboard-panel mt-4">
        <h2 data-i18n="dash_welcome">مرحباً بك في لوحة إدارة فرصتي</h2>
        <p class="mb-0 text-secondary" data-i18n="dash_intro">استخدم القائمة للوصول إلى إدارة الفرص ومراجعة المستخدمين.</p>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>
