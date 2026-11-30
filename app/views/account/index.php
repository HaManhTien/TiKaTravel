<section class="page-banner page-banner-hero page-banner-compact">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('users', 13) ?> KHÁCH HÀNG · QUẢN LÝ TÀI KHOẢN</div>
        <h1>Xin chào, <?= e($user['name']) ?></h1>
        <p>Cập nhật thông tin cá nhân, bảo mật mật khẩu và quản lý các đánh giá tour đã gửi.</p>
    </div>
</section>

<section class="section container" style="padding-top:34px">
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr)">
        <div class="stat-card">
            <div class="stat-card-top"><span>Tổng đơn đặt tour</span><span class="stat-ico"><?= svg_icon('calendar', 18) ?></span></div>
            <b><?= (int)$stats['total_bookings'] ?></b>
        </div>
        <div class="stat-card">
            <div class="stat-card-top"><span>Chuyến đi hoàn thành</span><span class="stat-ico stat-ico-green"><?= svg_icon('check-circle', 18) ?></span></div>
            <b><?= (int)$stats['completed_bookings'] ?></b>
        </div>
        <div class="stat-card">
            <div class="stat-card-top"><span>Tổng chi tiêu xác nhận</span><span class="stat-ico stat-ico-amber"><?= svg_icon('wallet', 18) ?></span></div>
            <b><?= money($stats['total_spent']) ?></b>
        </div>
    </div>

    <div class="two-col-grid">
        <form method="post" action="<?= BASE_URL ?>/account/update" class="form-card stack-form">
            <?= csrf_field() ?>
            <h2 style="margin:0 0 6px;font-family:var(--font-display)">Thông tin cá nhân</h2>

            <label>Email đăng nhập</label>
            <input value="<?= e($user['email']) ?>" disabled>

            <label>Họ và tên *</label>
            <input name="name" value="<?= e($user['name']) ?>" required>

            <label>Số điện thoại</label>
            <input name="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="09xxxxxxxx">

            <label>Tỉnh / Thành phố</label>
            <?php
            $curAddr = trim((string)($user['address'] ?? ''));
            $allProvinces = array_merge(...array_values(vietnam_provinces()));
            ?>
            <select name="address">
                <option value="">— Chọn Tỉnh / Thành phố —</option>
                <?php if ($curAddr !== '' && !in_array($curAddr, $allProvinces, true)): ?>
                    <option value="<?= e($curAddr) ?>" selected><?= e($curAddr) ?></option>
                <?php endif; ?>
                <?php foreach (vietnam_provinces() as $group => $items): ?>
                    <optgroup label="<?= e($group) ?>">
                        <?php foreach ($items as $prov): ?>
                            <option value="<?= e($prov) ?>" <?= $curAddr === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>

            <div style="margin-top:6px"><button class="btn btn-primary">Lưu thông tin cá nhân</button></div>
        </form>

        <form method="post" action="<?= BASE_URL ?>/account/password" class="form-card stack-form">
            <?= csrf_field() ?>
            <h2 style="margin:0 0 6px;font-family:var(--font-display)">Đổi mật khẩu</h2>

            <label>Mật khẩu hiện tại *</label>
            <input type="password" name="current_password" required>

            <label>Mật khẩu mới (ít nhất 8 ký tự) *</label>
            <input type="password" name="new_password" minlength="8" required>

            <label>Xác nhận mật khẩu mới *</label>
            <input type="password" name="confirm_password" minlength="8" required>

            <div style="margin-top:6px"><button class="btn btn-primary">Cập nhật mật khẩu</button></div>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head" style="margin-bottom:14px">
            <h2 style="margin:0">Đánh giá tour của bạn (<?= count($reviews) ?>)</h2>
            <a href="<?= BASE_URL ?>/bookings">Xem lịch sử đặt tour <?= svg_icon('arrow-right', 13) ?></a>
        </div>
        <?php if ($reviews): ?>
            <div class="review-list">
                <?php foreach ($reviews as $r): ?>
                    <div class="review-item">
                        <div>
                            <a class="text-link" href="<?= BASE_URL ?>/tour?id=<?= (int)$r['tour_id'] ?>"><?= e($r['tour_name']) ?></a>
                            <span class="rating-stars"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></span>
                            <small class="muted"> · <?= format_date($r['created_at']) ?></small>
                            <p style="margin:6px 0 0;color:var(--ink-soft)"><?= e($r['content']) ?></p>
                        </div>
                        <form method="post" action="<?= BASE_URL ?>/reviews/delete" onsubmit="return confirm('Xóa đánh giá này?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="return_to" value="/account">
                            <button class="btn btn-sm btn-danger-outline">Xóa</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">Bạn chưa gửi đánh giá nào. Hãy trải nghiệm tour và chia sẻ cảm nhận nhé!</div>
        <?php endif; ?>
    </div>
</section>
