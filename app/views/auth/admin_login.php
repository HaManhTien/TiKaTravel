<?php
$logoSrc = asset_url('assets/images/logo.png');
$faviconSvg = asset_url('assets/images/favicon.svg');
$isCustomerLoggedIn = !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'customer';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($title ?? 'Cổng Quản trị & Nhân viên – TiKaTravel') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= $faviconSvg ?>">
    <link rel="apple-touch-icon" href="<?= $logoSrc ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
    <noscript><style>.tika-page-loader{display:none!important}</style></noscript>
</head>
<body class="admin-login-body is-page-loading">
<div class="tika-progress-bar" id="tikaProgressBar" aria-hidden="true"></div>
<div class="tika-page-loader tika-page-loader-dark" id="tikaPageLoader" role="status" aria-live="polite" aria-label="Đang tải cổng quản trị TiKaTravel">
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
        <div class="tika-loader-text" id="tikaLoaderText">Đang tải cổng quản trị...</div>
        <div class="tika-loader-track"><span></span></div>
    </div>
</div>
<div class="tika-toast-stack" id="tikaToastStack" aria-live="polite" aria-atomic="true"><?php flash(); ?></div>

<main class="admin-login-page">
    <div class="admin-login-shell">
        <div class="admin-login-aside">
            <a class="brand footer-brand" href="<?= BASE_URL ?>/">
                <img class="brand-logo" src="<?= $logoSrc ?>" alt="TiKaTravel" width="44" height="44">
                <span class="brand-text">
                    <span class="brand-name">TiKa<span class="brand-accent-light">Travel</span></span>
                    <small>CỔNG QUẢN TRỊ NỘI BỘ</small>
                </span>
            </a>

            <div class="admin-login-copy">
                <span class="admin-portal-pill"><?= svg_icon('shield', 13) ?> KHU VỰC PHÂN QUYỀN BẢO MẬT</span>
                <h1>Hệ thống điều hành &amp; quản trị TiKaTravel</h1>
                <p>Trung tâm quản lý tour, đợt khởi hành, đối soát giao dịch payOS, chăm sóc khách hàng, báo cáo doanh thu và dự báo nhu cầu AI.</p>

                <div class="admin-role-highlights">
                    <div>
                        <b><?= svg_icon('briefcase', 15) ?> Nhân viên điều hành</b>
                        <span>Quản lý đơn đặt tour, đối soát chuyển khoản, tư vấn khách hàng &amp; cập nhật lịch trình.</span>
                    </div>
                    <div>
                        <b><?= svg_icon('sparkles', 15) ?> Quản trị viên (Admin)</b>
                        <span>Toàn quyền hệ thống, quản lý nhân sự, khuyến mãi, báo cáo tài chính &amp; dự báo AI.</span>
                    </div>
                </div>
            </div>

            <a class="admin-back-link" href="<?= BASE_URL ?>/">
                <?= svg_icon('arrow-left', 14) ?> Quay về trang chủ khách hàng
            </a>
        </div>

        <div class="admin-login-card">
            <div class="eyebrow"><?= svg_icon('lock', 13) ?> ĐĂNG NHẬP NỘI BỘ</div>
            <h2>Đăng nhập Quản trị &amp; Nhân viên</h2>
            <p class="muted" style="margin:0 0 18px;font-size:13.5px">Sử dụng tài khoản nội bộ được cấp để truy cập bảng điều khiển.</p>

            <?php if ($isCustomerLoggedIn): ?>
                <div class="admin-switch-notice">
                    <b>Bạn đang đăng nhập tài khoản Khách hàng (<?= e($_SESSION['user']['email']) ?>)</b>
                    <p>Hãy đăng xuất tài khoản khách hoặc nhập trực tiếp tài khoản Nhân viên / Quản trị viên bên dưới để chuyển phiên làm việc.</p>
                    <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/logout">Đăng xuất tài khoản khách</a>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/admin/login" class="stack-form" id="adminLoginForm">
                <?= csrf_field() ?>

                <label for="adminEmail">Email nội bộ *</label>
                <input type="email" name="email" id="adminEmail" required placeholder="name@tikatravel.vn" autocomplete="username" autofocus>

                <label for="adminPassword">Mật khẩu *</label>
                <div class="pass-wrap">
                    <input type="password" name="password" id="adminPassword" required placeholder="Nhập mật khẩu" autocomplete="current-password">
                    <button type="button" class="pass-toggle" data-toggle-pass="adminPassword" title="Hiện/ẩn mật khẩu"><?= svg_icon('eye', 16) ?></button>
                </div>

                <button class="btn btn-primary btn-block" style="margin-top:10px">
                    <?= svg_icon('shield', 15) ?> Đăng nhập Cổng Quản trị
                </button>
            </form>

            <div class="admin-login-foot">
                <span>Bạn là khách hàng muốn đặt tour?</span>
                <a href="<?= BASE_URL ?>/auth/login">Đăng nhập Khách hàng →</a>
            </div>
        </div>
    </div>
</main>

<script src="<?= asset_url('assets/js/app.js') ?>"></script>
</body>
</html>
