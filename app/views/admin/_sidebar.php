<?php
$adminActive = $adminActive ?? '';
$roleBadge = is_admin() ? 'Quản trị viên' : ($_SESSION['user']['staff_title'] ?? 'Nhân viên');
$newInqCount = 0;
$pendingPayCount = 0;
try {
    $pdoSide = Database::connect();
    $newInqCount = (int)$pdoSide->query('SELECT COUNT(*) FROM contact_messages WHERE status = "new"')->fetchColumn();
    $pendingPayCount = (int)$pdoSide->query('SELECT COUNT(*) FROM payments WHERE status = "pending_verification"')->fetchColumn();
} catch (Throwable $e) {
    $newInqCount = 0;
    $pendingPayCount = 0;
}
?>
<aside class="admin-side">
    <div class="admin-brand">
        <img class="brand-logo" src="<?= asset_url('assets/images/logo.png') ?>" alt="TiKaTravel" width="38" height="38">
        <div>
            <strong>TiKaTravel</strong>
            <small><?= is_admin() ? 'QUẢN TRỊ HỆ THỐNG' : 'KHU VỰC NHÂN VIÊN' ?></small>
        </div>
    </div>

    <div class="admin-role-card">
        <span class="user-avatar table-avatar"><?= e(user_initials($_SESSION['user']['name'] ?? 'U')) ?></span>
        <div style="min-width:0">
            <b><?= e($_SESSION['user']['name'] ?? '') ?></b>
            <small><?= e($roleBadge) ?></small>
        </div>
    </div>

    <nav class="admin-side-nav" id="adminSideNav" aria-label="Danh mục chức năng quản trị">
        <div class="admin-nav-group">VẬN HÀNH &amp; CSKH</div>
        <a class="<?= $adminActive === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin">
            <?= svg_icon('dashboard', 16) ?> <span>Tổng quan</span>
        </a>
        <a class="<?= $adminActive === 'bookings' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/bookings">
            <?= svg_icon('calendar', 16) ?> <span>Quản lý đặt tour</span>
        </a>
        <a class="<?= $adminActive === 'payments' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/payments">
            <?= svg_icon('wallet', 16) ?> <span>Giao dịch &amp; Đối soát</span>
            <?php if ($pendingPayCount > 0): ?><em class="nav-count-badge"><?= $pendingPayCount ?></em><?php endif; ?>
        </a>
        <a class="<?= $adminActive === 'inquiries' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/inquiries">
            <?= svg_icon('message', 16) ?> <span>Yêu cầu tư vấn</span>
            <?php if ($newInqCount > 0): ?><em class="nav-count-badge"><?= $newInqCount ?></em><?php endif; ?>
        </a>
        <a class="<?= $adminActive === 'tours' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/tours">
            <?= svg_icon('compass', 16) ?> <span>Tour &amp; Lịch trình</span>
        </a>
        <a class="<?= $adminActive === 'categories' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/categories">
            <?= svg_icon('layers', 16) ?> <span>Danh mục &amp; Điểm đến</span>
        </a>
        <a class="<?= $adminActive === 'reviews' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/reviews">
            <?= svg_icon('star', 16) ?> <span>Kiểm duyệt đánh giá</span>
        </a>
        <a class="<?= $adminActive === 'customers' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/customers">
            <?= svg_icon('users', 16) ?> <span>Quản lý khách hàng</span>
        </a>

        <?php if (is_admin()): ?>
            <div class="admin-nav-group">QUẢN TRỊ CẤP CAO (ADMIN)</div>
            <a class="<?= $adminActive === 'staff' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/staff">
                <?= svg_icon('briefcase', 16) ?> <span>Quản lý nhân viên</span>
            </a>
            <a class="<?= $adminActive === 'promotions' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/promotions">
                <?= svg_icon('tag', 16) ?> <span>Quản lý khuyến mãi</span>
            </a>
            <a class="<?= $adminActive === 'reports' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/reports">
                <?= svg_icon('chart', 16) ?> <span>Thống kê &amp; Báo cáo</span>
            </a>
            <a class="<?= $adminActive === 'demand' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/demand">
                <?= svg_icon('sparkles', 16) ?> <span>Dự báo nhu cầu AI</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="admin-side-foot">
        <a href="<?= BASE_URL ?>/tours"><?= svg_icon('arrow-left', 15) ?> <span>Giao diện khách hàng</span></a>
        <a class="admin-side-logout" href="<?= BASE_URL ?>/admin/logout"><?= svg_icon('logout', 15) ?> <span>Đăng xuất quản trị</span></a>
    </div>
</aside>
