<?php
$routePath = current_route_path();
$logoSrc = asset_url('assets/images/logo.png');
$faviconSvg = asset_url('assets/images/favicon.svg');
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
</head>
<body>
<header class="site-header" id="siteHeader">
    <div class="container nav">
        <a class="brand" href="<?= BASE_URL ?>/">
            <img class="brand-logo" src="<?= $logoSrc ?>" alt="TiKaTravel Logo" width="40" height="40">
            <span class="brand-text">
                <span class="brand-name">TiKa<span class="brand-accent">Travel</span></span>
                <small>Đi để trải nghiệm</small>
            </span>
        </a>

        <button type="button" class="nav-toggle" id="navToggle" aria-label="Mở menu điều hướng" aria-expanded="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>

        <div class="nav-drawer" id="navDrawer">
            <nav class="nav-links" aria-label="Điều hướng chính">
                <a class="<?= $routePath === '/' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/">Trang chủ</a>
                <a class="<?= $routePath === '/tours' || $routePath === '/tour' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/tours">Khám phá tour</a>
                <a class="<?= $routePath === '/about' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/about">Về chúng tôi</a>
                <?php if (!empty($_SESSION['user'])): ?>
                    <a class="<?= $routePath === '/wishlist' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/wishlist">Yêu thích</a>
                    <a class="<?= str_starts_with($routePath, '/bookings') || str_starts_with($routePath, '/payments') ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/bookings">Đơn đặt tour</a>
                    <?php if (is_admin()): ?>
                        <a class="nav-role-pill <?= str_starts_with($routePath, '/admin') ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/admin">
                            <?= svg_icon('sparkles', 13) ?> <span>Quản trị</span>
                        </a>
                    <?php elseif (is_staff()): ?>
                        <a class="nav-role-pill <?= str_starts_with($routePath, '/admin') ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/admin">
                            <?= svg_icon('briefcase', 13) ?> <span>Nhân viên</span>
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>

            <div class="nav-actions">
                <?php if (!empty($_SESSION['user'])): ?>
                    <a class="user-chip <?= $routePath === '/account' ? 'user-chip-active' : '' ?>" href="<?= BASE_URL ?>/account" title="Quản lý tài khoản của bạn">
                        <span class="user-avatar"><?= e(user_initials($_SESSION['user']['name'])) ?></span>
                        <span class="welcome"><?= e($_SESSION['user']['name']) ?></span>
                    </a>
                    <a class="nav-logout-btn" href="<?= BASE_URL ?><?= is_staff_or_admin() ? '/admin/logout' : '/auth/logout' ?>" title="Đăng xuất">
                        <?= svg_icon('logout', 14) ?> <span>Thoát</span>
                    </a>
                <?php else: ?>
                    <a class="nav-login-link <?= $routePath === '/auth/login' ? 'nav-active' : '' ?>" href="<?= BASE_URL ?>/auth/login">Đăng nhập</a>
                    <a class="btn btn-primary btn-nav-cta" href="<?= BASE_URL ?>/auth/register">Đăng ký</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
<main>
<div class="tika-toast-stack" id="tikaToastStack" aria-live="polite" aria-atomic="true"><?php flash(); ?></div>
