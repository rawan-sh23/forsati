<?php

declare(strict_types=1);

require __DIR__ . '/includes/user_auth.php';

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$categoryId = $categoryId !== false && $categoryId !== null && $categoryId > 0
    ? $categoryId
    : null;
$categories = [];
$opportunities = [];
$latestOpportunities = [];
$statistics = ['programs' => 0, 'organizations' => 0, 'categories' => 0];
$selectedCategoryType = null;
$favoriteIds = [];
$currentUser = forsati_current_user();
$databaseAvailable = true;
$returnParameters = [];
if ($search !== '') {
    $returnParameters['q'] = $search;
}
if ($categoryId !== null) {
    $returnParameters['category'] = $categoryId;
}
$favoritesReturnTo = 'index.php' . ($returnParameters !== [] ? '?' . http_build_query($returnParameters) : '');

try {
    require __DIR__ . '/config/db.php';

    $categoryQuery = $pdo->prepare(
        'SELECT id, name_ar, name_en, type_key FROM categories ORDER BY name_ar'
    );
    $categoryQuery->execute();
    $categories = $categoryQuery->fetchAll();

    $conditions = [];
    $parameters = [];

    if ($search !== '') {
        $conditions[] = '(o.title_ar LIKE :search_ar OR o.title_en LIKE :search_en OR '
            . 'o.description_ar LIKE :description_ar OR o.description_en LIKE :description_en '
            . 'OR o.organization LIKE :organization)';
        $searchTerm = '%' . $search . '%';
        $parameters['search_ar'] = $searchTerm;
        $parameters['search_en'] = $searchTerm;
        $parameters['description_ar'] = $searchTerm;
        $parameters['description_en'] = $searchTerm;
        $parameters['organization'] = $searchTerm;
    }

    if ($categoryId !== null) {
        $conditions[] = 'o.category_id = :category_id';
        $parameters['category_id'] = $categoryId;
    }

    $sql = 'SELECT o.id, o.title_ar, o.title_en, o.description_ar, o.description_en, '
        . 'o.organization, o.location, o.deadline, o.event_date, o.country, o.university, '
        . 'o.course_instructor, o.course_duration, o.image, o.created_at, c.name_ar AS category_name_ar, '
        . 'c.name_en AS category_name_en, c.type_key AS category_type '
        . 'FROM opportunities o '
        . 'LEFT JOIN categories c ON c.id = o.category_id';

    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY o.created_at DESC, o.id DESC';
    $opportunityQuery = $pdo->prepare($sql);
    $opportunityQuery->execute($parameters);
    $opportunities = $opportunityQuery->fetchAll();

    $latestOpportunityQuery = $pdo->query(
        'SELECT o.id, o.title_ar, o.title_en, o.description_ar, o.description_en, '
        . 'o.organization, o.location, o.deadline, o.event_date, o.country, o.university, '
        . 'o.course_instructor, o.course_duration, o.image, o.created_at, '
        . 'c.name_ar AS category_name_ar, c.name_en AS category_name_en, c.type_key AS category_type '
        . 'FROM opportunities o '
        . 'LEFT JOIN categories c ON c.id = o.category_id '
        . 'ORDER BY o.created_at DESC, o.id DESC LIMIT 3'
    );
    $latestOpportunities = $latestOpportunityQuery->fetchAll();

    foreach ($categories as $category) {
        if ($categoryId !== null && (int) $category['id'] === $categoryId) {
            $selectedCategoryType = (string) $category['type_key'];
            break;
        }
    }

    $statistics = $pdo->query(
        'SELECT COUNT(*) AS programs, '
        . 'COUNT(DISTINCT NULLIF(TRIM(organization), \'\')) AS organizations, '
        . 'COUNT(DISTINCT category_id) AS categories '
        . 'FROM opportunities'
    )->fetch();

    if ($currentUser !== null) {
        $favoriteQuery = $pdo->prepare('SELECT opportunity_id FROM favorites WHERE user_id = :user_id');
        $favoriteQuery->execute(['user_id' => (int) $currentUser['id']]);
        $favoriteIds = array_fill_keys(
            array_map('intval', $favoriteQuery->fetchAll(PDO::FETCH_COLUMN)),
            true
        );
    }
} catch (PDOException $exception) {
    error_log('Forsati database error: ' . $exception->getMessage());
    $databaseAvailable = false;
}

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-slideshow" aria-hidden="true">
        <img class="hero-slide is-active" src="assets/images/hero/hero-whatsapp-1.jpeg" alt="">
        <img class="hero-slide" src="assets/images/hero/hero-whatsapp-2.jpeg" alt="">
        <img class="hero-slide" src="assets/images/hero/hero-focused-coding.png" alt="">
        <img class="hero-slide" src="assets/images/hero/hero-whatsapp-3.jpeg" alt="">
    </div>
    <div class="container hero-content">
        <p class="eyebrow" data-i18n="hero_eyebrow">فرصتك القادمة تبدأ من هنا</p>
        <h1 data-i18n="hero_title">اكتشف فرصتك، وابدأ رحلتك</h1>
        <p class="hero-description" data-i18n="hero_description">
            تصفّح فرص التدريب والعمل والتطوع والمنح، واختر ما يناسب طموحك.
        </p>
        <form class="search-form" method="get" action="index.php" role="search">
            <input type="hidden" name="from_search" value="1">
            <label class="search-input-wrap">
                <svg class="search-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M10.8 2a8.8 8.8 0 1 0 5.5 15.7l4.2 4.2 1.4-1.4-4.2-4.2A8.8 8.8 0 0 0 10.8 2Zm0 2a6.8 6.8 0 1 1 0 13.6 6.8 6.8 0 0 1 0-13.6Z"/>
                </svg>
                <input
                    type="search"
                    name="q"
                    value="<?= escapeHtml($search) ?>"
                    placeholder="ابحث عن فرصة أو جهة..."
                    data-i18n-placeholder="search_placeholder"
                    data-i18n-aria-label="search_aria"
                    aria-label="ابحث عن الفرص">
            </label>
            <button class="button button-lime" type="submit" data-i18n="search_button">ابحث الآن</button>
        </form>
    </div>
</section>

<div class="middle-visual-area">
<?php if ($databaseAvailable): ?>
    <section class="statistics-section reveal" aria-label="إحصائيات فرصتي" data-i18n-aria-label="statistics_aria">
        <div class="container statistics-grid">
            <article class="statistics-item">
                <strong class="stat-number" data-count="<?= escapeHtml($statistics['programs'] ?? 0) ?>">0</strong>
                <span class="stat-plus" aria-hidden="true">+</span>
                <span class="stat-label" data-i18n="statistics_programs">فرصة وبرنامج</span>
            </article>
            <article class="statistics-item">
                <strong class="stat-number" data-count="<?= escapeHtml($statistics['organizations'] ?? 0) ?>">0</strong>
                <span class="stat-plus" aria-hidden="true">+</span>
                <span class="stat-label" data-i18n="statistics_organizations">جهة مشاركة</span>
            </article>
            <article class="statistics-item">
                <strong class="stat-number" data-count="<?= escapeHtml($statistics['categories'] ?? 0) ?>">0</strong>
                <span class="stat-plus" aria-hidden="true">+</span>
                <span class="stat-label" data-i18n="statistics_categories">مجالات متنوعة</span>
            </article>
        </div>
    </section>
<?php endif; ?>

<section class="main-content">
    <div class="container">
        <section id="why-forsati" class="reveal why-forsati" aria-labelledby="why-forsati-heading">
            <div class="container">
                <div class="section-heading">
                    <div>
                        <h2 id="why-forsati-heading"
                            data-i18n="why_forsati_title"
                            data-i18n-ar="ليش فرصتي؟"
                            data-i18n-en="Why Forsati?">ليش فرصتي؟</h2>
                        <p data-i18n="why_forsati_subtitle"
                           data-i18n-ar="فرص حقيقية توصل فعلاً"
                           data-i18n-en="Real opportunities that actually reach">فرص حقيقية توصل فعلاً</p>
                    </div>
                </div>
                <p class="why-forsati-intro"
                   data-i18n="why_forsati_intro"
                   data-i18n-ar="نعرض لك الفرص الموثوقة من جهات ومؤسسات معتمدة، ونوفر روابط التقديم المباشرة بعيداً عن التقديمات العشوائية."
                   data-i18n-en="We provide trusted opportunities from certified organizations and direct application links, away from random applications.">
                    نعرض لك الفرص الموثوقة من جهات ومؤسسات معتمدة، ونوفر روابط التقديم المباشرة بعيداً عن التقديمات العشوائية.
                </p>
                <div class="why-forsati-grid">
                    <article class="why-card reveal">
                        <div class="why-card-icon">
                            <i class="fa-solid fa-user-tie" aria-hidden="true"></i>
                        </div>
                        <h3 data-i18n="why_forsati_card1_title"
                            data-i18n-ar="خبراء فرص متخصصون"
                            data-i18n-en="Specialized Opportunity Experts">خبراء فرص متخصصون</h3>
                        <p data-i18n="why_forsati_card1_desc"
                           data-i18n-ar="فريق متخصص ينظم ويخصص الفرص التي توافق عليها."
                           data-i18n-en="A specialized team organizes and customizes the opportunities you approve.">فريق متخصص ينظم ويخصص الفرص التي توافق عليها.</p>
                    </article>
                    <article class="why-card reveal">
                        <div class="why-card-icon">
                            <i class="fa-solid fa-hands-helping" aria-hidden="true"></i>
                        </div>
                        <h3 data-i18n="why_forsati_card2_title"
                            data-i18n-ar="تقديم بشري مخصص"
                            data-i18n-en="Personalized Human Application">تقديم بشري مخصص</h3>
                        <p data-i18n="why_forsati_card2_desc"
                           data-i18n-ar="نراجع متطلبات الفرصة ونتابع خطوات التقديم بعيداً عن التقديمات العشوائية."
                           data-i18n-en="We review the opportunity requirements and follow up on application steps, away from random applications.">نراجع متطلبات الفرصة ونتابع خطوات التقديم بعيداً عن التقديمات العشوائية.</p>
                    </article>
                    <article class="why-card reveal">
                        <div class="why-card-icon">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </div>
                        <h3 data-i18n="why_forsati_card3_title"
                            data-i18n-ar="اكتشاف شامل للفرص"
                            data-i18n-en="Comprehensive Opportunity Discovery">اكتشاف شامل للفرص</h3>
                        <p data-i18n="why_forsati_card3_desc"
                           data-i18n-ar="نبحث لك في جميع الشركات والمنصات عن البرامج المناسبة لتخصصك ومدينتك."
                           data-i18n-en="We search all companies and platforms for programs suitable for your major and city.">نبحث لك في جميع الشركات والمنصات عن البرامج المناسبة لتخصصك ومدينتك.</p>
                    </article>
                    <article class="why-card reveal">
                        <div class="why-card-icon">
                            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                        </div>
                        <h3 data-i18n="why_forsati_card4_title"
                            data-i18n-ar="متابعة حالة التقديم"
                            data-i18n-en="Application Status Tracking">متابعة حالة التقديم</h3>
                        <p data-i18n="why_forsati_card4_desc"
                           data-i18n-ar="نسجل المستجدات ونبلغك بالحالة والخطوات التالية عند وصول رد من الجهة."
                           data-i18n-en="We record updates and notify you of status and next steps when a response arrives.">نسجل المستجدات ونبلغك بالحالة والخطوات التالية عند وصول رد من الجهة.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="categories" class="reveal" aria-labelledby="categories-heading">
            <div class="section-heading">
                <div>
                    <h2 id="categories-heading" data-i18n="categories_title">تصفّح حسب التصنيف</h2>
                    <p data-i18n="categories_description">اختر مجالاً للعثور على الفرص المناسبة لك</p>
                </div>
            </div>

            <nav class="category-chips" aria-label="Category filter" data-i18n-aria-label="category_filter">
                <a class="chip <?= $categoryId === null ? 'is-active' : '' ?>"
                   href="index.php<?= $search !== '' ? '?q=' . rawurlencode($search) : '' ?>"
                   data-i18n="all_categories">كل الفرص</a>
                <?php foreach ($categories as $category): ?>
                    <?php
                    $categoryHref = 'index.php?category=' . rawurlencode((string) $category['id']);
                    if ($search !== '') {
                        $categoryHref .= '&q=' . rawurlencode($search);
                    }
                    ?>
                    <a class="chip <?= (int) $category['id'] === $categoryId ? 'is-active' : '' ?>"
                       href="<?= escapeHtml($categoryHref) ?>"
                       data-i18n-ar="<?= escapeHtml($category['name_ar']) ?>"
                       data-i18n-en="<?= escapeHtml($category['name_en']) ?>"><?= escapeHtml($category['name_ar']) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="category-results opportunity-grid">
                <?php if ($databaseAvailable && $opportunities === []): ?>
                    <div class="empty-state">
                        <h3 data-i18n="no_opportunities_title">لا توجد فرص مطابقة حالياً</h3>
                        <p data-i18n="no_opportunities">جرّب تغيير كلمات البحث أو اختيار تصنيف آخر.</p>
                    </div>
                <?php endif; ?>
                <?php foreach ($opportunities as $opportunity): ?>
                    <?php include __DIR__ . '/includes/opportunity_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="reveal latest-opportunities-section" aria-labelledby="latest-opportunities-heading">
            <div class="section-heading">
                <div>
                    <h2 id="latest-opportunities-heading" data-i18n="latest_opportunities_title">أحدث الفرص</h2>
                    <p data-i18n="latest_opportunities_description">فرص أضيفت مؤخراً</p>
                </div>
            </div>
            <div class="opportunity-grid latest-opportunities-grid" aria-live="polite">
                <?php foreach ($latestOpportunities as $opportunity): ?>
                    <?php include __DIR__ . '/includes/opportunity_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="reveal all-opportunities-section" aria-labelledby="opportunities-heading" hidden>
            <?php if (!$databaseAvailable): ?>
                <p class="database-message" role="alert" data-i18n="database_error">
                    تعذّر تحميل الفرص حالياً. يرجى المحاولة لاحقاً.
                </p>
            <?php endif; ?>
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

            <div class="opportunity-grid category-source-grid">
                <?php if ($databaseAvailable && $opportunities === []): ?>
                    <div class="empty-state">
                        <h3 data-i18n="no_opportunities_title">لا توجد فرص مطابقة حالياً</h3>
                        <p data-i18n="no_opportunities">جرّب تغيير كلمات البحث أو اختيار تصنيف آخر.</p>
                    </div>
                <?php endif; ?>

                <?php foreach ($opportunities as $opportunity): ?>
                    <?php
                    $deadlineTimestamp = !empty($opportunity['deadline'])
                        ? strtotime((string) $opportunity['deadline'])
                        : false;
                    $deadlineIso = $deadlineTimestamp !== false
                        ? date(DATE_ATOM, $deadlineTimestamp)
                        : '';
                    $imageUrl = trim((string) ($opportunity['image'] ?? ''));
                    $isCourse = ($opportunity['category_type'] ?? '') === 'course';
                    $isScholarship = ($opportunity['category_type'] ?? '') === 'scholarship';
                    $isVolunteer = ($opportunity['category_type'] ?? '') === 'volunteer';
                    $detailsUrl = ($isCourse ? 'course.php?id=' : 'opportunity.php?id=')
                        . rawurlencode((string) $opportunity['id']);
                    $eventDateTimestamp = !empty($opportunity['event_date'])
                        ? strtotime((string) $opportunity['event_date'])
                        : false;
                    ?>
                    <article class="opportunity-card reveal card-reveal <?= $isCourse ? 'course-card' : '' ?>">
                        <div class="card-image">
                            <?php if ($imageUrl !== ''): ?>
                                <img src="<?= escapeHtml($imageUrl) ?>"
                                     alt="<?= escapeHtml($opportunity['title_ar']) ?>"
                                     loading="lazy">
                            <?php endif; ?>
                            <?php if (!empty($opportunity['category_name_ar']) || !empty($opportunity['category_name_en'])): ?>
                                <span class="category-badge"
                                      data-i18n-ar="<?= escapeHtml($opportunity['category_name_ar']) ?>"
                                      data-i18n-en="<?= escapeHtml($opportunity['category_name_en']) ?>"><?= escapeHtml($opportunity['category_name_ar']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <?php if ($isScholarship): ?>
                                <div class="opportunity-tags">
                                    <?php if (!empty($opportunity['country'])): ?>
                                        <span class="opportunity-tag">
                                            <i class="fa-solid fa-earth-americas" aria-hidden="true"></i>
                                            <?= escapeHtml($opportunity['country']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($opportunity['university'])): ?>
                                        <span class="opportunity-tag">
                                            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                                            <?= escapeHtml($opportunity['university']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <h3>
                                <a href="<?= escapeHtml($detailsUrl) ?>"
                                   data-i18n-ar="<?= escapeHtml($opportunity['title_ar']) ?>"
                                   data-i18n-en="<?= escapeHtml($opportunity['title_en']) ?>"><?= escapeHtml($opportunity['title_ar']) ?></a>
                            </h3>
                            <?php if ($isCourse): ?>
                                <p class="course-description"
                                   data-i18n-ar="<?= escapeHtml($opportunity['description_ar']) ?>"
                                   data-i18n-en="<?= escapeHtml($opportunity['description_en']) ?>"><?= escapeHtml($opportunity['description_ar']) ?></p>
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
                            <?php if ($isVolunteer && $eventDateTimestamp !== false): ?>
                                <p class="volunteer-date">
                                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                    <span data-i18n="event_date_label">تاريخ الفعالية</span>
                                    <time datetime="<?= escapeHtml(date(DATE_ATOM, $eventDateTimestamp)) ?>"><?= escapeHtml(date('Y-m-d', $eventDateTimestamp)) ?></time>
                                </p>
                            <?php endif; ?>
                            <?php if ($isVolunteer && !empty($opportunity['location'])): ?>
                                <p class="volunteer-location">
                                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                    <?= escapeHtml($opportunity['location']) ?>
                                </p>
                            <?php endif; ?>
                            <div class="card-meta">
                                <?php if (!$isCourse && $deadlineTimestamp !== false): ?>
                                    <span class="deadline">
                                        <span data-i18n="deadline_label">آخر موعد:</span>
                                        <time datetime="<?= escapeHtml($deadlineIso) ?>"><?= escapeHtml(date('Y-m-d', $deadlineTimestamp)) ?></time>
                                    </span>
                                    <span class="countdown"
                                          data-deadline="<?= escapeHtml($deadlineIso) ?>"
                                          aria-live="polite"></span>
                                <?php elseif (!$isCourse): ?>
                                    <span class="deadline" data-i18n="no_deadline">لا يوجد موعد نهائي</span>
                                <?php endif; ?>
                            </div>
                            <a class="button button-primary"
                               href="<?= escapeHtml($detailsUrl) ?>"
                               data-i18n="details">التفاصيل</a>
                            <?php if ($currentUser !== null && isset($favoriteIds[(int) $opportunity['id']])): ?>
                                <span class="favorite-indicator" title="أُضيفت إلى المفضلة">
                                    <i class="fa-solid fa-heart" aria-hidden="true"></i>
                                    <span class="visually-hidden" data-i18n="already_favorite">أُضيفت إلى المفضلة</span>
                                </span>
                            <?php elseif ($currentUser !== null): ?>
                                <form class="favorite-action-form favorite-icon-form" method="post" action="favorites.php">
                                    <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="opportunity_id" value="<?= escapeHtml($opportunity['id']) ?>">
                                    <input type="hidden" name="return_to" value="<?= escapeHtml($favoritesReturnTo) ?>">
                                    <button class="button button-secondary favorite-icon-button" type="submit"
                                            aria-label="أضف إلى المفضلة" data-i18n-aria-label="add_to_favorites">
                                        <i class="fa-regular fa-heart" aria-hidden="true"></i>
                                        <span class="visually-hidden" data-i18n="add_to_favorites">أضف إلى المفضلة</span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a class="button button-secondary favorite-icon-button" href="login.php"
                                   aria-label="سجّل الدخول لإضافة إلى المفضلة" data-i18n-aria-label="login_to_favorite">
                                    <i class="fa-regular fa-heart" aria-hidden="true"></i>
                                    <span class="visually-hidden" data-i18n="login_to_favorite">سجّل الدخول لإضافة إلى المفضلة</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
