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
                <h2>Hành trình trong mơ,<br>bắt đầu chỉ từ một cú chạm.</h2>
                <p>Đăng nhập để đặt tour nhanh chóng, lưu hành trình yêu thích, áp dụng mã ưu đãi độc quyền và theo dõi chuyến đi mọi lúc.</p>
                <ul class="auth-perks">
                    <li><?= svg_icon('check-circle', 16) ?> 16+ tour chọn lọc trong nước &amp; quốc tế</li>
                    <li><?= svg_icon('shield', 16) ?> Thanh toán tự động qua payOS, VietQR &amp; biên lai điện tử</li>
                    <li><?= svg_icon('heart', 16) ?> Lưu tour yêu thích &amp; đánh giá sau chuyến đi</li>
                </ul>
            </div>
        </div>

        <form method="post" class="auth-form-pane" id="loginForm">
            <?= csrf_field() ?>
            <div class="eyebrow">CHÀO MỪNG TRỞ LẠI</div>
            <h1>Đăng nhập</h1>
            <p>Nhập thông tin tài khoản của bạn để tiếp tục.</p>

            <label>Email</label>
            <input type="email" name="email" id="loginEmail" required placeholder="you@example.com" autofocus>

            <label>Mật khẩu</label>
            <div class="pass-wrap">
                <input type="password" name="password" id="loginPassword" required placeholder="Nhập mật khẩu">
                <button type="button" class="pass-toggle" data-toggle-pass="loginPassword" title="Hiện/ẩn mật khẩu"><?= svg_icon('eye', 16) ?></button>
            </div>

            <button class="btn btn-primary btn-block">Đăng nhập <?= svg_icon('arrow-right', 15) ?></button>

            <p class="auth-foot">Chưa có tài khoản? <a href="<?= BASE_URL ?>/auth/register">Đăng ký ngay</a></p>
        </form>
    </div>
</section>
