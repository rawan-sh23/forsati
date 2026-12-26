<?php

declare(strict_types=1);

$dashboardTitle = $dashboardTitle ?? 'لوحة التحكم';
$dashboardTitleKey = $dashboardTitleKey ?? 'dash_title';
$activeDashboardPage = $activeDashboardPage ?? 'index';
$dashboardName = (string) ($dashboardUser['name'] ?? '');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#03213D">
    <title data-i18n="<?= dashboard_h($dashboardTitleKey) ?>"><?= dashboard_h($dashboardTitle) ?> | فرصتي</title>
    <script>
        if (localStorage.getItem("forsati-theme") === "dark") {
            document.documentElement.dataset.theme = "dark";
        }
    </script>
    <link rel="icon" type="image/png" href="../../assets/images/madar-mark.png">
    <link rel="preload" href="../../assets/fonts/dahab-arabic-itf-regular.otf" as="font" type="font/otf" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css"
          data-bootstrap-stylesheet
          data-bootstrap-ltr="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          data-bootstrap-rtl="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css"
          rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" referrerpolicy="no-referrer">
    <link href="../css/dashboard.css" rel="stylesheet">
</head>
<body class="dashboard-body">
<div class="dashboard-shell">
    <aside class="dashboard-sidebar">
        <a class="dashboard-brand" href="index.php"><img src="../../assets/images/madar-mark.png" alt="Madar Tech"> <span data-i18n="brand">فرصتي</span></a>
        <div class="sidebar-user">
            <span class="sidebar-user-label" data-i18n="dash_logged_as">مسجل الدخول باسم</span>
            <strong><?= dashboard_h($dashboardName) ?></strong>
        </div>
        <nav class="sidebar-nav" aria-label="القائمة الرئيسية" data-i18n-aria-label="dash_main_menu">
            <a class="<?= $activeDashboardPage === 'index' ? 'active' : '' ?>" href="index.php" data-i18n="dash_dashboard_nav">لوحة التحكم</a>
            <a class="<?= $activeDashboardPage === 'opportunities' ? 'active' : '' ?>" href="opportunities.php" data-i18n="dash_opportunities_nav">الفرص</a>
            <?php if ($dashboardRole === 'admin'): ?>
                <a class="<?= $activeDashboardPage === 'users' ? 'active' : '' ?>" href="users.php" data-i18n="dash_users_nav">المستخدمون</a>
            <?php endif; ?>
            <a href="../../logout.php" data-i18n="dash_logout">تسجيل الخروج</a>
        </nav>
        <a class="sidebar-home-link" href="../../index.php" data-i18n="dash_back_to_site">العودة إلى الموقع</a>
    </aside>
    <main class="dashboard-main">
        <div class="dashboard-topbar">
            <div>
                <span class="dashboard-eyebrow" data-i18n="dash_brand">فرصتي | الإدارة</span>
                <h1 data-i18n="<?= dashboard_h($dashboardTitleKey) ?>"><?= dashboard_h($dashboardTitle) ?></h1>
            </div>
            <div class="dashboard-topbar-actions">
                <button class="dashboard-theme-toggle theme-toggle" type="button"
                        aria-label="تبديل السمة" data-i18n-aria-label="theme_toggle"
                        aria-pressed="false">
                    <i class="fa-solid fa-moon" aria-hidden="true"></i>
                    <span class="visually-hidden" data-i18n="theme_toggle">تبديل السمة</span>
                </button>
                <button class="dashboard-language-toggle" type="button"
                        aria-label="تغيير اللغة" data-i18n-aria-label="dash_language_aria"
                        onclick="window.ForsatiI18n.toggleLanguage()">
                    <span data-i18n="dash_language">EN</span>
                </button>
                <span class="dashboard-role" data-i18n="<?= $dashboardRole === 'admin' ? 'dash_role_admin' : 'dash_role_editor' ?>">
                    <?= $dashboardRole === 'admin' ? 'مدير' : 'محرر' ?>
                </span>
            </div>
        </div>
