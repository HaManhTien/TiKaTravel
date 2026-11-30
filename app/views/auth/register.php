<section class="auth-wrap">
    <div class="auth-split">
        <div class="auth-visual">
            <a class="brand footer-brand" href="<?= BASE_URL ?>/">
                <img class="brand-logo" src="<?= asset_url('assets/images/logo.png') ?>" alt="TiKaTravel" width="44" height="44">
                <span class="brand-text">
                    <span class="brand-name">TiKa<span class="brand-accent-light">Travel</span></span>
                    <small>ĐI ĐỂ TRẢI NGHIỆM</small>
                </span>
            </a>
            <div class="auth-visual-body">
                <h2>Tham gia cộng đồng<br>khám phá TiKaTravel.</h2>
                <p>Tạo tài khoản miễn phí trong 30 giây để mở khóa ưu đãi thành viên và đặt tour dễ dàng.</p>
                <ul class="auth-perks">
                    <li><?= svg_icon('ticket', 16) ?> Nhận ngay mã ưu đãi <b>TIKA10</b> giảm 10%</li>
                    <li><?= svg_icon('calendar', 16) ?> Quản lý toàn bộ lịch sử đặt tour &amp; hóa đơn</li>
                    <li><?= svg_icon('star', 16) ?> Đánh giá, chia sẻ trải nghiệm sau mỗi chuyến đi</li>
                </ul>
            </div>
        </div>

        <form method="post" class="auth-form-pane">
            <?= csrf_field() ?>
            <div class="eyebrow">BẮT ĐẦU HÀNH TRÌNH</div>
            <h1>Đăng ký tài khoản</h1>
            <p>Điền thông tin cơ bản để tạo tài khoản khách hàng.</p>

            <div class="form-grid">
                <div class="full">
                    <label>Họ và tên *</label>
                    <input name="name" required placeholder="Nguyễn Văn A">
                </div>
                <div class="full">
                    <label>Email *</label>
                    <input type="email" name="email" required placeholder="you@example.com">
                </div>
                <div>
                    <label>Số điện thoại</label>
                    <input name="phone" placeholder="09xxxxxxxx">
                </div>
                <div>
                    <label>Tỉnh / Thành phố</label>
                    <select name="address">
                        <option value="">— Chọn Tỉnh / Thành phố —</option>
                        <?php foreach (vietnam_provinces() as $group => $items): ?>
                            <optgroup label="<?= e($group) ?>">
                                <?php foreach ($items as $prov): ?>
                                    <option value="<?= e($prov) ?>"><?= e($prov) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Mật khẩu (≥ 8 ký tự) *</label>
                    <input type="password" name="password" minlength="8" required placeholder="••••••••">
                </div>
                <div>
                    <label>Xác nhận mật khẩu *</label>
                    <input type="password" name="password_confirm" minlength="8" required placeholder="••••••••">
                </div>
            </div>

            <button class="btn btn-primary btn-block" style="margin-top:14px">Tạo tài khoản <?= svg_icon('arrow-right', 15) ?></button>
            <p class="auth-foot">Đã có tài khoản? <a href="<?= BASE_URL ?>/auth/login">Đăng nhập</a></p>
        </form>
    </div>
</section>
