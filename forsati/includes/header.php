<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$currentUser = $_SESSION['user'] ?? null;
$username = is_array($currentUser)
    ? ($currentUser['name'] ?? $currentUser['username'] ?? '')
    : '';
$pageTitle = $pageTitle ?? 'فرصتي | اكتشف فرصتك القادمة';
$pageTitleKey = $pageTitleKey ?? 'page_title';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#03213D">
    <title data-i18n="<?= htmlspecialchars($pageTitleKey, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/png" href="assets/images/madar-mark.png">
    <script>
        if (localStorage.getItem("forsati-theme") === "dark") {
            document.documentElement.dataset.theme = "dark";
        } else {
            document.documentElement.dataset.theme = "light";
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="assets/css/style.css?v=38">
</head>
<body>
<header class="site-header">
    <nav class="navbar container" aria-label="التنقل الرئيسي" data-i18n-aria-label="main_navigation">
        <a class="brand" href="index.php" aria-label="العودة إلى الرئيسية" data-i18n-aria-label="brand_home">
            <img class="brand-symbol" src="assets/images/madar-tech-logo.png" alt="Madar Tech">
            <span data-i18n="brand">فرصتي</span>
        </a>

        <button class="menu-toggle" type="button" aria-label="فتح القائمة" data-i18n-aria-label="open_menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <div class="nav-content">
            <div class="nav-links">
                <a href="index.php" data-i18n="nav_home">الرئيسية</a>
                <a href="index.php#categories" data-i18n="nav_categories">التصنيفات</a>
                <a class="favorite-nav-link" href="favorites.php"
                   aria-label="المفضلة" data-i18n-aria-label="nav_favorites">
                    <i class="fa-solid fa-heart" aria-hidden="true"></i>
                    <span class="visually-hidden" data-i18n="nav_favorites">المفضلة</span>
                </a>
            </div>

            <div class="nav-actions">
                <button class="theme-toggle" type="button" aria-label="تبديل السمة"
                        data-i18n-aria-label="theme_toggle" aria-pressed="false">
                    <i class="fa-solid fa-moon" aria-hidden="true"></i>
                    <span class="visually-hidden" data-i18n="theme_toggle">تبديل السمة</span>
                </button>
                <button class="language-toggle" type="button" onclick="window.ForsatiI18n.toggleLanguage()" aria-label="تغيير اللغة" data-i18n-aria-label="switch_language">
                    <span data-i18n="language_switch">EN</span>
                </button>
                <?php if ($username !== ''): ?>
                    <span class="nav-greeting"><span data-i18n="welcome">مرحباً</span> <span class="nav-username"><?= htmlspecialchars((string) $username, ENT_QUOTES, 'UTF-8') ?></span></span>
                    <a class="button button-outline button-small" href="logout.php" data-i18n="logout">تسجيل الخروج</a>
                <?php else: ?>
                    <a class="button button-outline button-small" href="login.php" data-i18n="login">دخول</a>
                    <a class="button button-lime button-small" href="register.php" data-i18n="register">إنشاء حساب</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
<main>
