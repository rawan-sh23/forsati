<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';

$opportunityId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$opportunityId = $opportunityId !== false && $opportunityId !== null && $opportunityId > 0
    ? $opportunityId
    : null;

if ($opportunityId === null) {
    header('Location: opportunities.php?error=invalid_id');
    exit;
}

$dashboardTitle = 'تعديل الفرصة';
$dashboardTitleKey = 'dash_edit_title';
$activeDashboardPage = 'opportunities';
$formError = '';
$opportunity = null;
$categories = [];
$databaseAvailable = true;

try {
    require __DIR__ . '/../../config/db.php';
    $categoryQuery = $pdo->query(
        'SELECT id, name_ar, name_en, type_key FROM categories ORDER BY name_ar'
    );
    $categories = $categoryQuery->fetchAll();
    $query = $pdo->prepare('SELECT * FROM opportunities WHERE id = :id LIMIT 1');
    $query->execute(['id' => $opportunityId]);
    $opportunity = $query->fetch() ?: null;
    if ($opportunity !== null) {
        $videoQuery = $pdo->prepare(
            'SELECT video_url FROM opportunity_videos WHERE opportunity_id = :opportunity_id '
            . 'ORDER BY sort_order, id'
        );
        $videoQuery->execute(['opportunity_id' => $opportunityId]);
        $opportunity['course_videos'] = implode(
            PHP_EOL,
            $videoQuery->fetchAll(PDO::FETCH_COLUMN)
        );
    }
} catch (PDOException $exception) {
    error_log('Forsati opportunity edit lookup error: ' . $exception->getMessage());
    $formError = 'dash_edit_lookup_error';
    $databaseAvailable = false;
}

if ($opportunity === null && $formError === '') {
    header('Location: opportunities.php?error=not_found');
    exit;
}

$formValues = $opportunity ?? [];
$existingImage = (string) ($opportunity['image'] ?? '');
if (!empty($formValues['deadline'])) {
    $formValues['deadline'] = substr((string) $formValues['deadline'], 0, 10);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $opportunity !== null && $databaseAvailable) {
    $formValues = $_POST;
    if (!dashboard_csrf_valid()) {
        $formError = 'dash_form_expired';
    } else {
        require __DIR__ . '/_opportunity_input.php';
        $newImagePath = null;
        try {
            [$opportunityValues, $formError, $newImagePath] = dashboard_read_opportunity_input(
                $pdo,
                $_POST,
                $_FILES,
                $existingImage !== '' ? $existingImage : null
            );
            if ($formError === null) {
                $videoUrls = $opportunityValues['course_videos'];
                unset($opportunityValues['course_videos'], $opportunityValues['category_type']);
                $opportunityValues['id'] = $opportunityId;
                $pdo->beginTransaction();
                $update = $pdo->prepare(
                    'UPDATE opportunities SET title_ar = :title_ar, title_en = :title_en, '
                    . 'description_ar = :description_ar, description_en = :description_en, '
                    . 'category_id = :category_id, organization = :organization, '
                    . 'organization_whatsapp = :organization_whatsapp, location = :location, '
                    . 'country = :country, university = :university, deadline = :deadline, '
                    . 'event_date = :event_date, apply_link = :apply_link, '
                    . 'course_instructor = :course_instructor, course_duration = :course_duration, '
                    . 'image = :image WHERE id = :id'
                );
                $update->execute($opportunityValues);
                dashboard_save_opportunity_videos($pdo, $opportunityId, $videoUrls);
                $pdo->commit();
                if ($opportunityValues['image'] !== ($opportunity['image'] ?? null)) {
                    dashboard_delete_uploaded_opportunity_image((string) ($opportunity['image'] ?? ''));
                }
                header('Location: opportunities.php?saved=1');
                exit;
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            dashboard_delete_uploaded_opportunity_image($newImagePath);
            error_log('Forsati opportunity update error: ' . $exception->getMessage());
            $formError = 'dash_update_failed';
        }
    }
}

require __DIR__ . '/_header.php';
?>
<div class="dashboard-panel dashboard-form-card">
    <?php if ($formError !== ''): ?>
        <div class="alert alert-danger dashboard-alert" role="alert" data-i18n="<?= dashboard_h($formError) ?>">
            <?= dashboard_h(dashboard_message_fallback($formError)) ?>
        </div>
    <?php endif; ?>
    <?php if ($opportunity !== null): ?>
        <form method="post" action="edit_opportunity.php?id=<?= rawurlencode((string) $opportunityId) ?>"
              enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= dashboard_h($_SESSION['csrf_token']) ?>">
            <?php require __DIR__ . '/_opportunity_fields.php'; ?>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button class="btn btn-madar-lime" type="submit" data-i18n="dash_save_changes">حفظ التعديلات</button>
                <a class="btn btn-outline-secondary" href="opportunities.php" data-i18n="dash_cancel">إلغاء</a>
            </div>
        </form>
    <?php else: ?>
        <a class="btn btn-outline-secondary" href="opportunities.php" data-i18n="dash_back">العودة إلى الفرص</a>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
