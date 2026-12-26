<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';

$dashboardTitle = 'إدارة الفرص';
$dashboardTitleKey = 'dash_opportunities_title';
$activeDashboardPage = 'opportunities';
$opportunities = [];
$databaseError = false;

try {
    require __DIR__ . '/../../config/db.php';
    $query = $pdo->query(
        'SELECT o.id, o.title_ar, o.title_en, o.organization, o.course_instructor, '
        . 'COALESCE(o.event_date, o.deadline) AS display_date, '
        . 'c.name_ar AS category_name_ar, c.name_en AS category_name_en, c.type_key AS category_type '
        . 'FROM opportunities o '
        . 'LEFT JOIN categories c ON c.id = o.category_id '
        . 'ORDER BY o.id DESC'
    );
    $opportunities = $query->fetchAll();
} catch (PDOException $exception) {
    error_log('Forsati opportunities list error: ' . $exception->getMessage());
    $databaseError = true;
}

$formError = '';
$formValues = [];
$categories = [];
if ($databaseError) {
    $formError = 'dash_db_connection_error';
} else {
    try {
        $categories = $pdo->query(
            'SELECT id, name_ar, name_en, type_key FROM categories ORDER BY name_ar'
        )->fetchAll();
    } catch (PDOException $exception) {
        error_log('Forsati opportunity categories error: ' . $exception->getMessage());
        $formError = 'dash_category_load_error';
    }
}

if (!$databaseError && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'create') {
    $formValues = $_POST;
    if (!dashboard_csrf_valid()) {
        $formError = 'dash_form_expired';
    } else {
        require __DIR__ . '/_opportunity_input.php';
        $newImagePath = null;
        try {
            [$opportunityValues, $formError, $newImagePath] = dashboard_read_opportunity_input($pdo, $_POST, $_FILES);
            if ($formError === null) {
                $videoUrls = $opportunityValues['course_videos'];
                unset($opportunityValues['course_videos'], $opportunityValues['category_type']);
                $pdo->beginTransaction();
                $insert = $pdo->prepare(
                    'INSERT INTO opportunities '
                    . '(title_ar, title_en, description_ar, description_en, category_id, '
                    . 'organization, organization_whatsapp, location, country, university, '
                    . 'deadline, event_date, apply_link, course_instructor, course_duration, image) '
                    . 'VALUES (:title_ar, :title_en, :description_ar, :description_en, :category_id, '
                    . ':organization, :organization_whatsapp, :location, :country, :university, '
                    . ':deadline, :event_date, :apply_link, :course_instructor, :course_duration, :image)'
                );
                $insert->execute($opportunityValues);
                dashboard_save_opportunity_videos(
                    $pdo,
                    (int) $pdo->lastInsertId(),
                    $videoUrls
                );
                $pdo->commit();
                header('Location: opportunities.php?saved=1');
                exit;
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            dashboard_delete_uploaded_opportunity_image($newImagePath);
            error_log('Forsati opportunity create error: ' . $exception->getMessage());
            $formError = 'dash_save_failed';
        }
    }
}

require __DIR__ . '/_header.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <p class="mb-0 text-secondary" data-i18n="dash_opportunities_intro">إدارة الفرص المنشورة وإضافة فرص جديدة.</p>
    <a class="btn btn-madar-lime" id="open-add-opportunity" href="#add-opportunity" role="button"
       aria-expanded="<?= isset($_GET['add']) ? 'true' : 'false' ?>" aria-controls="add-opportunity"
       data-i18n="dash_add_new">إضافة فرصة جديدة</a>
</div>

<?php if (isset($_GET['saved'])): ?>
    <div class="alert alert-success dashboard-alert" role="status" data-i18n="dash_saved">تم حفظ الفرصة بنجاح.</div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert alert-success dashboard-alert" role="status" data-i18n="dash_deleted">تم حذف الفرصة.</div>
<?php endif; ?>
<?php
$dashboardErrors = [
    'admin_only' => 'dash_admin_only',
    'invalid_id' => 'dash_opportunity_id_error',
    'not_found' => 'dash_missing_opportunity',
    'delete_request' => 'dash_delete_request_error',
    'delete_failed' => 'dash_delete_error',
];
$dashboardError = is_string($_GET['error'] ?? null) ? ($_GET['error']) : '';
if (isset($dashboardErrors[$dashboardError])):
?>
    <div class="alert alert-danger dashboard-alert" role="alert"
         data-i18n="<?= dashboard_h($dashboardErrors[$dashboardError]) ?>">
        <?= dashboard_h(dashboard_message_fallback($dashboardErrors[$dashboardError])) ?>
    </div>
<?php endif; ?>
<?php if ($databaseError): ?>
    <div class="alert alert-danger dashboard-alert" role="alert" data-i18n="dash_list_error">تعذّر تحميل الفرص من قاعدة البيانات.</div>
<?php endif; ?>

<section class="collapse <?= isset($_GET['add']) ? 'show' : '' ?> mb-4" id="add-opportunity">
    <div class="dashboard-panel dashboard-form-card">
        <h2 data-i18n="dash_add_heading">إضافة فرصة جديدة</h2>
        <?php if ($formError !== ''): ?>
            <div class="alert alert-danger dashboard-alert" role="alert" data-i18n="<?= dashboard_h($formError) ?>">
                <?= dashboard_h(dashboard_message_fallback($formError)) ?>
            </div>
        <?php endif; ?>
        <form method="post" action="opportunities.php?add=1" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= dashboard_h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="form_action" value="create">
            <?php require __DIR__ . '/_opportunity_fields.php'; ?>
            <button class="btn btn-madar-lime mt-3" type="submit" <?= $databaseError ? 'disabled' : '' ?> data-i18n="dash_save">حفظ الفرصة</button>
        </form>
    </div>
</section>

<div class="dashboard-table-wrap">
    <table class="table dashboard-table table-hover">
        <thead>
        <tr>
            <th scope="col" data-i18n="dash_table_number">#</th>
            <th scope="col" data-i18n="dash_table_opportunity">الفرصة</th>
            <th scope="col" data-i18n="dash_category">التصنيف</th>
            <th scope="col" data-i18n="dash_organization">الجهة</th>
            <th scope="col" data-i18n="dash_deadline">آخر موعد</th>
            <th scope="col" data-i18n="dash_actions">الإجراءات</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($opportunities === [] && !$databaseError): ?>
            <tr><td class="text-center text-secondary py-4" colspan="6" data-i18n="dash_empty_opportunities">لا توجد فرص مضافة بعد.</td></tr>
        <?php endif; ?>
        <?php foreach ($opportunities as $opportunity): ?>
            <tr>
                <td><?= dashboard_h($opportunity['id']) ?></td>
                <td>
                    <strong><?= dashboard_h($opportunity['title_ar']) ?></strong>
                    <div class="small text-secondary"><?= dashboard_h($opportunity['title_en']) ?></div>
                </td>
                <td data-i18n-ar="<?= dashboard_h($opportunity['category_name_ar'] ?? '') ?>"
                    data-i18n-en="<?= dashboard_h($opportunity['category_name_en'] ?? '') ?>"><?= dashboard_h($opportunity['category_name_ar'] ?? '—') ?></td>
                <td><?= dashboard_h($opportunity['course_instructor'] ?: ($opportunity['organization'] ?? '—')) ?></td>
                <td><?= dashboard_h($opportunity['display_date'] ?? '—') ?></td>
                <td>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="edit_opportunity.php?id=<?= rawurlencode((string) $opportunity['id']) ?>" data-i18n="dash_edit">تعديل</a>
                        <form method="post" action="delete_opportunity.php"
                              data-confirm="هل أنت متأكد من حذف هذه الفرصة؟" data-i18n-confirm="dash_confirm_delete">
                            <input type="hidden" name="csrf_token" value="<?= dashboard_h($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="id" value="<?= dashboard_h($opportunity['id']) ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit" data-i18n="dash_delete">حذف</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
