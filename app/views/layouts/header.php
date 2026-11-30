<?php
$routePath = current_route_path();
$logoSrc = asset_url('assets/images/logo.png');
$faviconSvg = asset_url('assets/images/favicon.svg');

$wishlistCount = 0;
try {
    if (!empty($_SESSION['user']['id'])) {
        $pdoNav = Database::connect();
        $ws = $pdoNav->prepare('SELECT COUNT(*) FROM wishlists w JOIN tours t ON t.id = w.tour_id WHERE w.user_id = ? AND t.status = "active"');
        $ws->execute([(int)$_SESSION['user']['id']]);
        $wishlistCount = (int)$ws->fetchColumn();
    }
} catch (Throwable $e) {
    $wishlistCount = 0;
}

$userRoleText = is_admin() ? 'Quản trị viên' : (is_staff() ? 'Nhân viên' : 'Thành viên');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($title ?? 'TiKaTravel - Khám phá hành trình') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= $faviconSvg ?>">
    <link rel="apple-touch-icon" href="<?= $logoSrc ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
    <noscript><style>.tika-page-loader{display:none!important}.tika-reveal{opacity:1!important;transform:none!important}</style></noscript>
</head>
<body class="is-page-loading">
<div class="tika-progress-bar" id="tikaProgressBar" aria-hidden="true"></div>
<div class="tika-page-loader" id="tikaPageLoader" role="status" aria-live="polite" aria-label="Đang tải trang TiKaTravel">
    <div class="tika-loader-card">
        <div class="tika-loader-orbit" aria-hidden="true">
            <svg class="tika-orbit-ring" viewBox="0 0 112 112" fill="none">
                <circle class="tika-orbit-track" cx="56" cy="56" r="46" stroke-width="2" stroke-dasharray="5 6"/>
                <circle class="tika-orbit-arc" cx="56" cy="56" r="46" stroke-width="2.6" stroke-linecap="round"/>
            </svg>
            <span class="tika-orbit-plane">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                </svg>
            </span>
            <img class="tika-loader-logo" src="<?= $logoSrc ?>" alt="TiKaTravel" width="54" height="54">
        </div>
        <div class="tika-loader-brand">TiKa<span>Travel</span></div>
        <div class="tika-loader-text" id="tikaLoaderText">Đang chuẩn bị hành trình...</div>
        <div class="tika-loader-track"><span></span></div>
    </div>
</div>

<!-- Thanh tiện ích thương hiệu phía trên -->
<div class="site-topbar">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <a class="topbar-item" href="tel:19006868">
                <?= svg_icon('phone', 12) ?>
                <span>Hotline: <b>1900 6868</b></span>
            </a>
            <span class="topbar-sep" aria-hidden="true"></span>
            <span class="topbar-item topbar-hours">
                <?= svg_icon('clock', 12) ?>
                <span>08:00 – 21:00 (Thứ 2 – CN)</span>
            </span>
        </div>
        <div class="topbar-right">
            <span class="topbar-item topbar-trust">
                <?= svg_icon('shield', 12) ?>
                <span>Thanh toán payOS &amp; VietQR tự động</span>
            </span>
            <span class="topbar-sep topbar-contact" aria-hidden="true"></span>
            <a class="topbar-item topbar-contact" href="<?= BASE_URL ?>/about#contact">
                <?= svg_icon('message', 12) ?>
                <span>Tư vấn 24/7</span>
            </a>
        </div>
    </div>
</div>

<header class="site-header" id="siteHeader">
    <div class="container nav">
        <a class="brand" href="<?= BASE_URL ?>/">
            <span class="brand-logo-wrap">
                <img class="brand-logo" src="<?= $logoSrc ?>" alt="TiKaTravel Logo" width="42" height="42">
            </span>
            <span class="brand-text">
                <span class="brand-name">TiKa<span class="brand-accent">Travel</span></span>
                <small>Đi để trải nghiệm</small>
            </span>
        </a>

        <div class="nav-mobile-tools">
            <button type="button" class="nav-icon-btn nav-search-trigger" data-search-trigger aria-label="Tìm nhanh tour" title="Tìm kiếm nhanh">
                <?= svg_icon('search', 17) ?>
            </button>
            <button type="button" class="nav-toggle" id="navToggle" aria-label="Mở menu điều hướng" aria-expanded="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
        </div>

        <div class="nav-drawer" id="navDrawer">
            <nav class="nav-links" id="mainNavLinks" aria-label="Điều hướng chính">
                <span class="nav-hover-wash" id="navHoverWash" aria-hidden="true"></span>
                <span class="nav-slider-indicator" id="navSliderIndicator" aria-hidden="true"></span>
                <a class="<?= $routePath === '/' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/">
                    <?= svg_icon('home', 14) ?> <span>Trang chủ</span>
                </a>
                <a class="<?= $routePath === '/tours' || $routePath === '/tour' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/tours">
                    <?= svg_icon('compass', 14) ?> <span>Khám phá tour</span>
                </a>
                <a class="<?= $routePath === '/promotions' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/promotions">
                    <?= svg_icon('ticket', 14) ?> <span>Khuyến mãi</span>
                </a>
                <a class="<?= $routePath === '/about' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/about">
                    <?= svg_icon('info', 14) ?> <span>Về chúng tôi</span>
                </a>
                <?php if (!empty($_SESSION['user'])): ?>
                    <a class="<?= str_starts_with($routePath, '/bookings') || str_starts_with($routePath, '/payments') ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/bookings">
                        <?= svg_icon('calendar', 14) ?> <span>Đơn đặt tour</span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="nav-actions">
                <button type="button" class="nav-icon-btn nav-search-desktop" id="navSearchToggle" data-search-trigger aria-label="Tìm nhanh tour" aria-expanded="false" title="Tìm kiếm tour nhanh">
                    <?= svg_icon('search', 16) ?>
                </button>

                <?php if (!empty($_SESSION['user'])): ?>
                    <a class="nav-icon-btn nav-wish-btn <?= $routePath === '/wishlist' ? 'is-active' : '' ?>" href="<?= BASE_URL ?>/wishlist" title="Tour yêu thích của bạn" aria-label="Tour yêu thích">
                        <?= svg_icon($routePath === '/wishlist' ? 'heart-fill' : 'heart', 16) ?>
                        <em class="nav-badge-dot" id="navWishlistBadge" <?= $wishlistCount <= 0 ? 'hidden' : '' ?>><?= $wishlistCount ?></em>
                        <span class="nav-icon-mobile-label">Yêu thích</span>
                    </a>

                    <?php if (is_admin()): ?>
                        <a class="nav-role-pill <?= str_starts_with($routePath, '/admin') ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/admin">
                            <?= svg_icon('sparkles', 13) ?> <span>Quản trị</span>
                        </a>
                    <?php elseif (is_staff()): ?>
                        <a class="nav-role-pill <?= str_starts_with($routePath, '/admin') ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/admin">
                            <?= svg_icon('briefcase', 13) ?> <span>Nhân viên</span>
                        </a>
                    <?php endif; ?>

                    <a class="user-chip <?= $routePath === '/account' ? 'user-chip-active' : '' ?>" href="<?= BASE_URL ?>/account" title="Quản lý tài khoản cá nhân">
                        <span class="user-avatar"><?= e(user_initials($_SESSION['user']['name'])) ?></span>
                        <span class="user-chip-meta">
                            <span class="welcome"><?= e($_SESSION['user']['name']) ?></span>
                            <small><?= e($userRoleText) ?></small>
                        </span>
                    </a>

                    <a class="nav-logout-btn" href="<?= BASE_URL ?><?= is_staff_or_admin() ? '/admin/logout' : '/auth/logout' ?>" title="Đăng xuất tài khoản">
                        <?= svg_icon('logout', 14) ?> <span>Thoát</span>
                    </a>
                <?php else: ?>
                    <a class="nav-login-link <?= $routePath === '/auth/login' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/auth/login">Đăng nhập</a>
                    <a class="btn btn-primary btn-nav-cta" href="<?= BASE_URL ?>/auth/register">
                        <span>Đăng ký ngay</span> <?= svg_icon('arrow-right', 13) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Thanh tìm kiếm nhanh có lọc kết quả trực tiếp theo từ khóa -->
    <div class="header-search-panel" id="headerSearchPanel" hidden aria-hidden="true">
        <div class="container header-search-inner">
            <form method="get" action="<?= BASE_URL ?>/tours" class="header-search-form" id="headerSearchForm">
                <span class="header-search-ico"><?= svg_icon('search', 18) ?></span>
                <input type="text" name="q" id="headerSearchInput" placeholder="Nhập điểm đến, tên tour hoặc loại hình (VD: Phú Quốc, Đà Lạt, Biển đảo, Thái Lan 4 ngày...)" autocomplete="off">
                <button type="submit" class="btn btn-primary btn-sm">Tìm tour</button>
                <button type="button" class="header-search-close" id="headerSearchClose" aria-label="Đóng thanh tìm kiếm">×</button>
            </form>
            <div class="header-search-results" id="headerSearchResults" hidden></div>
            <div class="header-search-suggest" id="headerSearchSuggest">
                <span>Gợi ý tìm nhanh:</span>
                <a href="<?= BASE_URL ?>/tours?q=Ph%C3%BA+Qu%E1%BB%91c">Phú Quốc</a>
                <a href="<?= BASE_URL ?>/tours?q=%C4%90%C3%A0+L%E1%BA%A1t">Đà Lạt</a>
                <a href="<?= BASE_URL ?>/tours?q=Quy+Nh%C6%A1n">Quy Nhơn</a>
                <a href="<?= BASE_URL ?>/tours?q=H%E1%BA%A1+Long">Hạ Long</a>
                <a href="<?= BASE_URL ?>/tours?q=Th%C3%A1i+Lan">Thái Lan</a>
                <a href="<?= BASE_URL ?>/tours?q=Singapore">Singapore</a>
            </div>
        </div>
    </div>
</header>
<main>
<div class="tika-toast-stack" id="tikaToastStack" aria-live="polite" aria-atomic="true"><?php flash(); ?></div>
