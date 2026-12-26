<?php
$deadlineTimestamp = !empty($opportunity['deadline']) ? strtotime((string) $opportunity['deadline']) : false;
$deadlineIso = $deadlineTimestamp !== false ? date(DATE_ATOM, $deadlineTimestamp) : '';
$imageUrl = trim((string) ($opportunity['image'] ?? ''));
$isCourse = ($opportunity['category_type'] ?? '') === 'course';
$isScholarship = ($opportunity['category_type'] ?? '') === 'scholarship';
$isVolunteer = ($opportunity['category_type'] ?? '') === 'volunteer';
$detailsUrl = ($isCourse ? 'course.php?id=' : 'opportunity.php?id=') . rawurlencode((string) $opportunity['id']);
$eventDateTimestamp = !empty($opportunity['event_date']) ? strtotime((string) $opportunity['event_date']) : false;
?>
<article class="opportunity-card reveal card-reveal <?= $isCourse ? 'course-card' : '' ?>">
    <div class="card-image<?= $imageUrl === '' ? ' card-image-placeholder' : '' ?>">
        <?php if ($imageUrl !== ''): ?>
            <img src="<?= escapeHtml($imageUrl) ?>"
                 alt="<?= escapeHtml($opportunity['title_ar']) ?>"
                 loading="lazy"
                 decoding="async"
                 onerror="this.closest('.card-image')?.classList.add('card-image-error'); this.remove();">
        <?php else: ?>
            <div class="card-image-fallback" aria-hidden="true">
                <i class="fa-solid fa-<?= $isCourse ? 'book-open' : ($isScholarship ? 'graduation-cap' : ($isVolunteer ? 'hand-holding-heart' : 'briefcase')) ?>"></i>
            </div>
        <?php endif; ?>
        <?php if (!empty($opportunity['category_name_ar']) || !empty($opportunity['category_name_en'])): ?>
            <span class="category-badge" data-i18n-ar="<?= escapeHtml($opportunity['category_name_ar']) ?>" data-i18n-en="<?= escapeHtml($opportunity['category_name_en']) ?>"><?= escapeHtml($opportunity['category_name_ar']) ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if ($isScholarship): ?>
            <div class="opportunity-tags">
                <?php if (!empty($opportunity['country'])): ?><span class="opportunity-tag"><i class="fa-solid fa-earth-americas" aria-hidden="true"></i> <?= escapeHtml($opportunity['country']) ?></span><?php endif; ?>
                <?php if (!empty($opportunity['university'])): ?><span class="opportunity-tag"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> <?= escapeHtml($opportunity['university']) ?></span><?php endif; ?>
            </div>
        <?php endif; ?>
        <h3><a href="<?= escapeHtml($detailsUrl) ?>" data-i18n-ar="<?= escapeHtml($opportunity['title_ar']) ?>" data-i18n-en="<?= escapeHtml($opportunity['title_en']) ?>"><?= escapeHtml($opportunity['title_ar']) ?></a></h3>
        <?php if ($isCourse): ?>
            <p class="course-description" data-i18n-ar="<?= escapeHtml($opportunity['description_ar']) ?>" data-i18n-en="<?= escapeHtml($opportunity['description_en']) ?>"><?= escapeHtml($opportunity['description_ar']) ?></p>
            <div class="course-meta">
                <?php if (!empty($opportunity['course_instructor'])): ?><span><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i> <?= escapeHtml($opportunity['course_instructor']) ?></span><?php endif; ?>
                <?php if (!empty($opportunity['course_duration'])): ?><span><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= escapeHtml($opportunity['course_duration']) ?></span><?php endif; ?>
            </div>
        <?php elseif (!empty($opportunity['organization'])): ?>
            <p class="organization"><?= escapeHtml($opportunity['organization']) ?></p>
        <?php endif; ?>
        <?php if ($isVolunteer && $eventDateTimestamp !== false): ?><p class="volunteer-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i><span data-i18n="event_date_label">تاريخ الفعالية</span><time datetime="<?= escapeHtml(date(DATE_ATOM, $eventDateTimestamp)) ?>"><?= escapeHtml(date('Y-m-d', $eventDateTimestamp)) ?></time></p><?php endif; ?>
        <?php if ($isVolunteer && !empty($opportunity['location'])): ?><p class="volunteer-location"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= escapeHtml($opportunity['location']) ?></p><?php endif; ?>
        <div class="card-meta">
            <?php if (!$isCourse && $deadlineTimestamp !== false): ?>
                <span class="deadline"><span data-i18n="deadline_label">آخر موعد:</span><time datetime="<?= escapeHtml($deadlineIso) ?>"><?= escapeHtml(date('Y-m-d', $deadlineTimestamp)) ?></time></span>
                <span class="countdown" data-deadline="<?= escapeHtml($deadlineIso) ?>" aria-live="polite"></span>
            <?php elseif (!$isCourse): ?>
                <span class="deadline" data-i18n="no_deadline">لا يوجد موعد نهائي</span>
            <?php endif; ?>
        </div>
        <div class="card-actions">
            <a class="button button-primary card-details-button" href="<?= escapeHtml($detailsUrl) ?>" data-i18n="details">التفاصيل</a>
            <?php if ($currentUser !== null && isset($favoriteIds[(int) $opportunity['id']])): ?>
                <span class="favorite-indicator" title="أُضيفت إلى المفضلة"><i class="fa-solid fa-heart" aria-hidden="true"></i><span class="visually-hidden" data-i18n="already_favorite">أُضيفت إلى المفضلة</span></span>
            <?php elseif ($currentUser !== null): ?>
                <form class="favorite-action-form favorite-icon-form" method="post" action="favorites.php">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="opportunity_id" value="<?= escapeHtml($opportunity['id']) ?>">
                    <input type="hidden" name="return_to" value="<?= escapeHtml($favoritesReturnTo) ?>">
                    <button class="button button-secondary favorite-icon-button" type="submit" aria-label="أضف إلى المفضلة" data-i18n-aria-label="add_to_favorites"><i class="fa-regular fa-heart" aria-hidden="true"></i><span class="visually-hidden" data-i18n="add_to_favorites">أضف إلى المفضلة</span></button>
                </form>
            <?php else: ?>
                <a class="button button-secondary favorite-icon-button" href="login.php" aria-label="سجّل الدخول لإضافة إلى المفضلة" data-i18n-aria-label="login_to_favorite"><i class="fa-regular fa-heart" aria-hidden="true"></i><span class="visually-hidden" data-i18n="login_to_favorite">سجّل الدخول لإضافة إلى المفضلة</span></a>
            <?php endif; ?>
        </div>
    </div>
</article>
