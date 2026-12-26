<?php

declare(strict_types=1);

require __DIR__ . '/includes/user_auth.php';
require __DIR__ . '/includes/youtube.php';

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$currentUser = forsati_current_user();
$courseId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$course = null;
$videos = [];
$favorite = false;
$databaseError = false;

if ($courseId !== false && $courseId !== null && $courseId > 0) {
    try {
        require __DIR__ . '/config/db.php';
        $query = $pdo->prepare(
            'SELECT o.*, c.name_ar AS category_name_ar, c.name_en AS category_name_en '
            . 'FROM opportunities o '
            . 'INNER JOIN categories c ON c.id = o.category_id '
            . 'WHERE o.id = :id AND c.type_key = :type_key LIMIT 1'
        );
        $query->execute(['id' => $courseId, 'type_key' => 'course']);
        $course = $query->fetch() ?: null;

        if ($course !== null) {
            $videoQuery = $pdo->prepare(
                'SELECT video_url FROM opportunity_videos '
                . 'WHERE opportunity_id = :opportunity_id ORDER BY sort_order, id'
            );
            $videoQuery->execute(['opportunity_id' => $courseId]);
            $videos = $videoQuery->fetchAll();

            if ($currentUser !== null) {
                $favoriteQuery = $pdo->prepare(
                    'SELECT 1 FROM favorites WHERE user_id = :user_id AND opportunity_id = :opportunity_id LIMIT 1'
                );
                $favoriteQuery->execute([
                    'user_id' => (int) $currentUser['id'],
                    'opportunity_id' => $courseId,
                ]);
                $favorite = (bool) $favoriteQuery->fetchColumn();
            }
        }
    } catch (PDOException $exception) {
        error_log('Forsati course lookup error: ' . $exception->getMessage());
        $databaseError = true;
    }
}

$pageTitle = 'تفاصيل الدورة | فرصتي';
$pageTitleKey = 'course_title';
require __DIR__ . '/includes/header.php';
?>
<section class="detail-page">
    <div class="container">
        <?php if ($course === null): ?>
            <div class="detail-card reveal visible" role="status">
                <h1 data-i18n="<?= $databaseError ? 'error_database' : 'course_not_found' ?>">
                    <?= $databaseError
                        ? 'تعذّر إكمال الطلب حالياً. يرجى المحاولة لاحقاً.'
                        : 'عذراً، لم يتم العثور على هذه الدورة.' ?>
                </h1>
                <a class="button button-primary mt-3" href="index.php" data-i18n="back_to_opportunities">العودة إلى الفرص</a>
            </div>
        <?php else: ?>
            <?php $imageUrl = trim((string) ($course['image'] ?? '')); ?>
            <article class="detail-card course-detail-card reveal visible">
                <?php if ($imageUrl !== ''): ?>
                    <img class="course-detail-image" src="<?= escapeHtml($imageUrl) ?>"
                         alt="<?= escapeHtml($course['title_ar']) ?>" loading="lazy">
                <?php endif; ?>
                <span class="detail-category"
                      data-i18n-ar="<?= escapeHtml($course['category_name_ar']) ?>"
                      data-i18n-en="<?= escapeHtml($course['category_name_en']) ?>"><?= escapeHtml($course['category_name_ar']) ?></span>
                <h1 data-i18n-ar="<?= escapeHtml($course['title_ar']) ?>"
                    data-i18n-en="<?= escapeHtml($course['title_en']) ?>"><?= escapeHtml($course['title_ar']) ?></h1>

                <div class="detail-facts course-detail-facts">
                    <?php if (!empty($course['course_instructor'])): ?>
                        <div class="detail-fact">
                            <strong data-i18n="course_instructor">المدرّب</strong>
                            <span><?= escapeHtml($course['course_instructor']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($course['course_duration'])): ?>
                        <div class="detail-fact">
                            <strong data-i18n="course_duration">مدة الدورة</strong>
                            <span><?= escapeHtml($course['course_duration']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <section class="detail-description">
                    <h2 data-i18n="course_description">وصف الدورة</h2>
                    <p data-i18n-ar="<?= escapeHtml($course['description_ar']) ?>"
                       data-i18n-en="<?= escapeHtml($course['description_en']) ?>"><?= escapeHtml($course['description_ar']) ?></p>
                </section>

                <section class="course-videos-section" aria-labelledby="course-videos-heading">
                    <h2 id="course-videos-heading" data-i18n="course_videos_title">فيديوهات الدورة</h2>
                    <?php
                    $validVideos = [];
                    foreach ($videos as $video) {
                        $embedUrl = forsati_youtube_embed_url((string) $video['video_url']);
                        if ($embedUrl !== null) {
                            $validVideos[] = $embedUrl;
                        }
                    }
                    ?>
                    <?php if ($validVideos !== []): ?>
                        <div class="course-video-grid">
                            <?php foreach ($validVideos as $index => $embedUrl): ?>
                                <div class="course-video">
                                    <iframe src="<?= escapeHtml($embedUrl) ?>"
                                            title="<?= escapeHtml($course['title_ar']) ?> - <?= $index + 1 ?>"
                                            loading="lazy"
                                            referrerpolicy="strict-origin-when-cross-origin"
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                            allowfullscreen></iframe>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="course-videos-empty" data-i18n="course_videos_empty">ستضاف فيديوهات هذه الدورة قريباً.</p>
                    <?php endif; ?>
                </section>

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
                    <p class="form-message form-message-success" role="status"
                       data-i18n="<?= escapeHtml($favoriteMessageKey) ?>"><?= escapeHtml($favoriteMessageKey) ?></p>
                <?php endif; ?>
                <div class="detail-actions">
                    <?php if ($currentUser !== null && !$favorite): ?>
                        <form class="favorite-detail-form" method="post" action="favorites.php">
                            <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="opportunity_id" value="<?= escapeHtml($course['id']) ?>">
                            <input type="hidden" name="return_to" value="course.php?id=<?= escapeHtml($course['id']) ?>">
                            <button class="button button-secondary favorite-icon-button" type="submit"
                                    aria-label="أضف إلى المفضلة" data-i18n-aria-label="add_to_favorites">
                                <i class="fa-regular fa-heart" aria-hidden="true"></i>
                                <span class="visually-hidden" data-i18n="add_to_favorites">أضف إلى المفضلة</span>
                            </button>
                        </form>
                    <?php elseif ($currentUser !== null): ?>
                        <span class="favorite-indicator" title="أُضيفت إلى المفضلة">
                            <i class="fa-solid fa-heart" aria-hidden="true"></i>
                            <span class="visually-hidden" data-i18n="already_favorite">أُضيفت إلى المفضلة</span>
                        </span>
                    <?php else: ?>
                        <a class="button button-secondary favorite-icon-button" href="login.php"
                           aria-label="سجّل الدخول لإضافة إلى المفضلة" data-i18n-aria-label="login_to_favorite">
                            <i class="fa-regular fa-heart" aria-hidden="true"></i>
                            <span class="visually-hidden" data-i18n="login_to_favorite">سجّل الدخول لإضافة إلى المفضلة</span>
                        </a>
                    <?php endif; ?>
                    <a class="button button-primary"
                       href="index.php?category=<?= rawurlencode((string) $course['category_id']) ?>#categories"
                       data-i18n="back_to_courses">العودة إلى الدورات</a>
                </div>
            </article>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
