<?php

declare(strict_types=1);

require __DIR__ . '/includes/user_auth.php';
$user = forsati_require_login();
$userId = (int) $user['id'];

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function favoriteReturnTarget(string $candidate): string
{
    if ($candidate === 'favorites.php' || $candidate === 'index.php') {
        return $candidate;
    }

    if (preg_match('/\Aindex\.php\?[A-Za-z0-9_%=&.+-]*\z/', $candidate)) {
        return $candidate;
    }

    if (preg_match('/\Aopportunity\.php\?id=[1-9][0-9]*\z/', $candidate)) {
        return $candidate;
    }

    if (preg_match('/\Acourse\.php\?id=[1-9][0-9]*\z/', $candidate)) {
        return $candidate;
    }

    return 'favorites.php';
}

$pageTitle = 'فرصي المفضلة | فرصتي';
$pageTitleKey = 'favorites_title';
$opportunities = [];
$messageKey = '';
$databaseError = false;
$pdo = null;

$favoriteMessages = [
    'added' => 'favorite_added',
    'exists' => 'favorite_exists',
    'removed' => 'favorite_removed',
];
$favoriteStatus = is_string($_GET['favorite'] ?? null) ? $_GET['favorite'] : '';
if (isset($favoriteMessages[$favoriteStatus])) {
    $messageKey = $favoriteMessages[$favoriteStatus];
}

try {
    require __DIR__ . '/config/db.php';
} catch (PDOException $exception) {
    error_log('Forsati favorites connection error: ' . $exception->getMessage());
    $databaseError = true;
}

if (!$databaseError && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $opportunityId = filter_var($_POST['opportunity_id'] ?? null, FILTER_VALIDATE_INT);

    if (!forsati_csrf_valid()) {
        $messageKey = 'error_csrf';
    } elseif (!in_array($action, ['add', 'remove'], true)
        || $opportunityId === false || $opportunityId === null || $opportunityId < 1) {
        $messageKey = 'opportunity_missing';
    } else {
        try {
            if ($action === 'remove') {
                $remove = $pdo->prepare(
                    'DELETE FROM favorites WHERE user_id = :user_id AND opportunity_id = :opportunity_id'
                );
                $remove->execute([
                    'user_id' => $userId,
                    'opportunity_id' => $opportunityId,
                ]);
                $returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : 'favorites.php';
                $returnTarget = favoriteReturnTarget($returnTo);
                $separator = strpos($returnTarget, '?') === false ? '?' : '&';
                header('Location: ' . $returnTarget . $separator . 'favorite=removed');
                exit;
            } else {
                $pdo->beginTransaction();
                $opportunityLock = $pdo->prepare(
                    'SELECT id FROM opportunities WHERE id = :id FOR UPDATE'
                );
                $opportunityLock->execute(['id' => $opportunityId]);

                if (!$opportunityLock->fetch()) {
                    $pdo->commit();
                    $messageKey = 'opportunity_missing';
                } else {
                    $existing = $pdo->prepare(
                        'SELECT 1 FROM favorites '
                        . 'WHERE user_id = :user_id AND opportunity_id = :opportunity_id LIMIT 1'
                    );
                    $existing->execute([
                        'user_id' => $userId,
                        'opportunity_id' => $opportunityId,
                    ]);

                    if ($existing->fetchColumn() !== false) {
                        $pdo->commit();
                        $messageKey = 'favorite_exists';
                    } else {
                        $insert = $pdo->prepare(
                            'INSERT INTO favorites (user_id, opportunity_id) '
                            . 'VALUES (:user_id, :opportunity_id)'
                        );
                        $insert->execute([
                            'user_id' => $userId,
                            'opportunity_id' => $opportunityId,
                        ]);
                        $pdo->commit();
                        $returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : 'favorites.php';
                        $returnTarget = favoriteReturnTarget($returnTo);
                        $separator = strpos($returnTarget, '?') === false ? '?' : '&';
                        header('Location: ' . $returnTarget . $separator . 'favorite=added');
                        exit;
                    }
                }
            }

            if ($action === 'add' && $messageKey === 'favorite_exists') {
                $returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : 'favorites.php';
                $returnTarget = favoriteReturnTarget($returnTo);
                $separator = strpos($returnTarget, '?') === false ? '?' : '&';
                header('Location: ' . $returnTarget . $separator . 'favorite=exists');
                exit;
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Forsati favorites update error: ' . $exception->getMessage());
            $messageKey = 'favorite_error';
        }
    }
}

if (!$databaseError) {
    try {
        $query = $pdo->prepare(
            'SELECT DISTINCT o.id, o.title_ar, o.title_en, o.organization, o.course_instructor, '
            . 'o.course_duration, o.deadline, o.image, '
            . 'c.name_ar AS category_name_ar, c.name_en AS category_name_en, c.type_key AS category_type '
            . 'FROM favorites f '
            . 'INNER JOIN opportunities o ON o.id = f.opportunity_id '
            . 'LEFT JOIN categories c ON c.id = o.category_id '
            . 'WHERE f.user_id = :user_id '
            . 'ORDER BY o.deadline IS NULL, o.deadline ASC, o.id DESC'
        );
        $query->execute(['user_id' => $userId]);
        $opportunities = $query->fetchAll();
    } catch (PDOException $exception) {
        error_log('Forsati favorites list error: ' . $exception->getMessage());
        $databaseError = true;
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="main-content">
    <div class="container">
        <div class="section-heading">
            <div>
                <h1 data-i18n="favorites_heading">فرصي المفضلة</h1>
                <p data-i18n="favorites_description">الفرص التي حفظتها للعودة إليها لاحقاً.</p>
            </div>
        </div>

        <?php if ($databaseError): ?>
            <p class="database-message" role="alert" data-i18n="favorite_error">تعذّر تحديث المفضلة. يرجى المحاولة لاحقاً.</p>
        <?php elseif ($messageKey !== ''): ?>
            <p class="form-message form-message-success" role="status" data-i18n="<?= escapeHtml($messageKey) ?>">
                <?= escapeHtml($messageKey) ?>
            </p>
        <?php endif; ?>

        <div class="opportunity-grid">
            <?php if (!$databaseError && $opportunities === []): ?>
                <div class="empty-state">
                    <h3 data-i18n="favorites_empty">لم تضف أي فرص إلى المفضلة بعد.</h3>
                </div>
            <?php endif; ?>
            <?php foreach ($opportunities as $opportunity): ?>
                <?php
                $deadlineTimestamp = !empty($opportunity['deadline'])
                    ? strtotime((string) $opportunity['deadline'])
                    : false;
                $deadlineIso = $deadlineTimestamp !== false ? date(DATE_ATOM, $deadlineTimestamp) : '';
                $detailsPage = ($opportunity['category_type'] ?? '') === 'course'
                    ? 'course.php'
                    : 'opportunity.php';
                $isCourse = ($opportunity['category_type'] ?? '') === 'course';
                ?>
                <article class="opportunity-card reveal card-reveal">
                    <div class="card-image">
                        <?php if (!empty($opportunity['image'])): ?>
                            <img src="<?= escapeHtml($opportunity['image']) ?>"
                                 alt="<?= escapeHtml($opportunity['title_ar']) ?>" loading="lazy">
                        <?php endif; ?>
                        <?php if (!empty($opportunity['category_name_ar']) || !empty($opportunity['category_name_en'])): ?>
                            <span class="category-badge"
                                  data-i18n-ar="<?= escapeHtml($opportunity['category_name_ar']) ?>"
                                  data-i18n-en="<?= escapeHtml($opportunity['category_name_en']) ?>"><?= escapeHtml($opportunity['category_name_ar']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <h3 data-i18n-ar="<?= escapeHtml($opportunity['title_ar']) ?>"
                            data-i18n-en="<?= escapeHtml($opportunity['title_en']) ?>"><?= escapeHtml($opportunity['title_ar']) ?></h3>
                        <?php if ($isCourse): ?>
                            <div class="course-meta">
                                <?php if (!empty($opportunity['course_instructor'])): ?>
                                    <span><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i> <?= escapeHtml($opportunity['course_instructor']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($opportunity['course_duration'])): ?>
                                    <span><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= escapeHtml($opportunity['course_duration']) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php elseif (!empty($opportunity['organization'])): ?>
                            <p class="organization"><?= escapeHtml($opportunity['organization']) ?></p>
                        <?php endif; ?>
                        <div class="card-meta">
                            <?php if ($deadlineTimestamp !== false): ?>
                                <span class="deadline">
                                    <span data-i18n="deadline_label">آخر موعد:</span>
                                    <time datetime="<?= escapeHtml($deadlineIso) ?>"><?= escapeHtml(date('Y-m-d', $deadlineTimestamp)) ?></time>
                                </span>
                                <span class="countdown" data-deadline="<?= escapeHtml($deadlineIso) ?>" aria-live="polite"></span>
                            <?php else: ?>
                                <span class="deadline" data-i18n="no_deadline">لا يوجد موعد نهائي</span>
                            <?php endif; ?>
                        </div>
                        <a class="button button-primary" href="<?= escapeHtml($detailsPage) ?>?id=<?= rawurlencode((string) $opportunity['id']) ?>"
                           data-i18n="details">التفاصيل</a>
                        <form class="favorite-action-form" method="post" action="favorites.php">
                            <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="opportunity_id" value="<?= escapeHtml($opportunity['id']) ?>">
                            <input type="hidden" name="return_to" value="favorites.php">
                            <button class="button button-secondary favorite-icon-button" type="submit"
                                    aria-label="إزالة من المفضلة" data-i18n-aria-label="remove_favorite">
                                <i class="fa-solid fa-heart-crack" aria-hidden="true"></i>
                                <span class="visually-hidden" data-i18n="remove_favorite">إزالة من المفضلة</span>
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
