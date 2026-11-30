<section class="section container" style="padding:84px 0;text-align:center">
    <div class="panel" style="max-width:560px;margin:0 auto;padding:42px 32px">
        <div class="stat-ico stat-ico-amber" style="width:56px;height:56px;margin:0 auto 16px;border-radius:16px">
            <?= svg_icon('lock', 26) ?>
        </div>
        <h1 style="font-family:var(--font-display);font-size:30px;margin:0 0 10px">Không có quyền truy cập (403)</h1>
        <p class="muted" style="font-size:14px;line-height:1.7;margin:0 0 24px">
            <?= e($message ?? 'Tài khoản hiện tại không được phân quyền truy cập trang này.') ?>
        </p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
            <?php if (is_staff_or_admin()): ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/admin">Về bảng điều khiển</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/login">Đăng nhập Cổng Quản trị</a>
            <?php endif; ?>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/">Về trang chủ</a>
        </div>
    </div>
</section>
