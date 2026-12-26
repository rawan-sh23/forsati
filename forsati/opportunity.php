<?php

declare(strict_types=1);

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/includes/user_auth.php';
$currentUser = forsati_current_user();

$opportunityId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$opportunity = null;
$databaseError = false;

if ($opportunityId !== false && $opportunityId !== null && $opportunityId > 0) {
    try {
        require __DIR__ . '/config/db.php';
        $query = $pdo->prepare(
            'SELECT o.*, '
            . 'c.name_ar AS category_name_ar, c.name_en AS category_name_en, '
            . 'c.type_key AS category_type '
            . 'FROM opportunities o '
            . 'LEFT JOIN categories c ON c.id = o.category_id '
            . 'WHERE o.id = :id LIMIT 1'
        );
        $query->execute(['id' => $opportunityId]);
        $opportunity = $query->fetch() ?: null;
    } catch (PDOException $exception) {
        error_log('Forsati opportunity lookup error: ' . $exception->getMessage());
        $databaseError = true;
    }
}

if (($opportunity['category_type'] ?? '') === 'course') {
    header('Location: course.php?id=' . rawurlencode((string) $opportunity['id']));
    exit;
}

$pageTitle = 'تفاصيل الفرصة | فرصتي';
$pageTitleKey = 'opportunity_title';
require __DIR__ . '/includes/header.php';
?>
<section class="detail-page">
    <div class="container">
        <?php if ($opportunity === null): ?>
            <div class="detail-card reveal visible" role="status">
                <h1 data-i18n="<?= $databaseError ? 'error_database' : 'opportunity_not_found' ?>">
                    <?= $databaseError
                        ? 'تعذّر إكمال الطلب حالياً. يرجى المحاولة لاحقاً.'
                        : 'عذراً، لم يتم العثور على هذه الفرصة.' ?>
                </h1>
                <div class="detail-actions">
                    <a class="button button-primary" href="index.php" data-i18n="back_to_opportunities">العودة إلى الفرص</a>
                </div>
            </div>
        <?php else: ?>
            <?php
            $deadlineTimestamp = !empty($opportunity['deadline'])
                ? strtotime((string) $opportunity['deadline'])
                : false;
            $deadlineIso = $deadlineTimestamp !== false
                ? date(DATE_ATOM, $deadlineTimestamp)
                : '';
            $eventDateTimestamp = !empty($opportunity['event_date'])
                ? strtotime((string) $opportunity['event_date'])
                : false;
            $isScholarship = ($opportunity['category_type'] ?? '') === 'scholarship';
            $isVolunteer = ($opportunity['category_type'] ?? '') === 'volunteer';
            $applyUrl = trim((string) (
                $opportunity['apply_link']
                ?? $opportunity['application_link']
                ?? $opportunity['application_url']
                ?? ''
            ));
            $applyScheme = strtolower((string) parse_url($applyUrl, PHP_URL_SCHEME));
            $applyUrlIsValid = filter_var($applyUrl, FILTER_VALIDATE_URL)
                && in_array($applyScheme, ['http', 'https'], true);
            ?>
            <article class="detail-card reveal">
                <?php
                $favoriteMessages = [
                    'added' => 'favorite_added',
                    'exists' => 'favorite_exists',
                    'removed' => 'favorite_removed',
                ];
                $favoriteStatus = is_string($_GET['favorite'] ?? null) ? $_GET['favorite'] : '';
                $favoriteMessageKey = $favoriteMessages[$favoriteStatus] ?? '';
                ?>
                <?php if ($favoriteMessageKey !== ''): ?>
                    <p class="form-message form-message-success" role="status" data-i18n="<?= escapeHtml($favoriteMessageKey) ?>">
                        <?= escapeHtml($favoriteMessageKey) ?>
                    </p>
                <?php endif; ?>
                <?php if (!empty($opportunity['category_name_ar']) || !empty($opportunity['category_name_en'])): ?>
                    <span class="detail-category"
                          data-i18n-ar="<?= escapeHtml($opportunity['category_name_ar']) ?>"
                          data-i18n-en="<?= escapeHtml($opportunity['category_name_en']) ?>"><?= escapeHtml($opportunity['category_name_ar']) ?></span>
                <?php endif; ?>
                <h1 data-i18n-ar="<?= escapeHtml($opportunity['title_ar']) ?>"
                    data-i18n-en="<?= escapeHtml($opportunity['title_en']) ?>"><?= escapeHtml($opportunity['title_ar']) ?></h1>

                <div class="detail-facts">
                    <?php if ($isScholarship): ?>
                        <div class="detail-fact">
                            <strong data-i18n="country_label">بلد المنحة</strong>
                            <span><?= escapeHtml($opportunity['country'] ?? '—') ?></span>
                        </div>
                        <div class="detail-fact">
                            <strong data-i18n="university_label">الجامعة</strong>
                            <span><?= escapeHtml($opportunity['university'] ?? '—') ?></span>
                        </div>
                    <?php else: ?>
                        <?php if (!empty($opportunity['organization'])): ?>
                            <div class="detail-fact">
                                <strong data-i18n="organization_label">الجهة</strong>
                                <span><?= escapeHtml($opportunity['organization']) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!$isVolunteer || !empty($opportunity['location'])): ?>
                            <div class="detail-fact">
                                <strong data-i18n="location_label">الموقع</strong>
                                <span><?= escapeHtml($opportunity['location'] ?? '—') ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($isVolunteer && $eventDateTimestamp !== false): ?>
                        <div class="detail-fact">
                            <strong data-i18n="event_date_label">تاريخ الفعالية</strong>
                            <time datetime="<?= escapeHtml(date(DATE_ATOM, $eventDateTimestamp)) ?>">
                                <?= escapeHtml(date('Y-m-d', $eventDateTimestamp)) ?>
                            </time>
                        </div>
                    <?php endif; ?>
                    <div class="detail-fact">
                        <strong data-i18n="opportunity_deadline_label">آخر موعد للتقديم</strong>
                        <?php if ($deadlineTimestamp !== false): ?>
                            <time datetime="<?= escapeHtml($deadlineIso) ?>"><?= escapeHtml(date('Y-m-d', $deadlineTimestamp)) ?></time>
                        <?php else: ?>
                            <span data-i18n="no_deadline">لا يوجد موعد نهائي</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($deadlineTimestamp !== false): ?>
                        <div class="detail-fact">
                            <strong data-i18n="countdown_heading">الوقت المتبقي</strong>
                            <span class="countdown countdown-large"
                                  data-deadline="<?= escapeHtml($deadlineIso) ?>"
                                  aria-live="polite"></span>
                        </div>
                    <?php endif; ?>
                </div>

                <section class="detail-description">
                    <h2 data-i18n="description_label">وصف الفرصة</h2>
                    <p data-i18n-ar="<?= escapeHtml($opportunity['description_ar']) ?>"
                       data-i18n-en="<?= escapeHtml($opportunity['description_en']) ?>"><?= escapeHtml($opportunity['description_ar']) ?></p>
                </section>

                <div class="detail-actions">
                    <?php if (($isScholarship || $isVolunteer) && $applyUrlIsValid): ?>
                        <a class="button button-lime"
                           href="<?= escapeHtml($applyUrl) ?>"
                           target="_blank" rel="noopener noreferrer"
                           data-i18n="external_application">رابط التقديم الخارجي</a>
                    <?php elseif ($currentUser !== null): ?>
                        <a class="button button-lime"
                           href="apply.php?opportunity_id=<?= rawurlencode((string) $opportunity['id']) ?>"
                           data-i18n="apply_now">قدّم الآن</a>
                    <?php else: ?>
                        <a class="button button-primary"
                           href="login.php"
                           data-i18n="login_required">سجّل الدخول للتقديم على هذه الفرصة.</a>
                    <?php endif; ?>
                    <?php if ($currentUser !== null): ?>
                        <form class="favorite-detail-form" method="post" action="favorites.php">
                            <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="opportunity_id" value="<?= escapeHtml($opportunity['id']) ?>">
                            <input type="hidden" name="return_to" value="opportunity.php?id=<?= escapeHtml($opportunity['id']) ?>">
                            <button class="button button-secondary" type="submit"
                                    aria-label="أضف إلى المفضلة" data-i18n-aria-label="add_to_favorites">
                                <i class="fa-regular fa-heart" aria-hidden="true"></i>
                                <span class="visually-hidden" data-i18n="add_to_favorites">أضف إلى المفضلة</span>
                            </button>
                        </form>
                    <?php else: ?>
                        <a class="button button-secondary" href="login.php"
                           aria-label="سجّل الدخول لإضافة إلى المفضلة"
                           data-i18n-aria-label="login_to_favorite">
                            <i class="fa-regular fa-heart" aria-hidden="true"></i>
                            <span class="visually-hidden" data-i18n="login_to_favorite">سجّل الدخول لإضافة إلى المفضلة</span>
                        </a>
                    <?php endif; ?>
                    <?php if (!$isScholarship && !$isVolunteer && $applyUrlIsValid): ?>
                        <a class="text-link"
                           href="<?= escapeHtml($applyUrl) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           data-i18n="external_application">رابط التقديم الخارجي</a>
                    <?php endif; ?>
                    <a class="text-link" href="index.php" data-i18n="back_to_opportunities">العودة إلى الفرص</a>
                </div>
            </article>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
