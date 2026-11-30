</main>
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-about">
                <a class="brand footer-brand" href="<?= BASE_URL ?>/">
                    <img class="brand-logo" src="<?= asset_url('assets/images/logo.png') ?>" alt="TiKaTravel Logo" width="42" height="42">
                    <span class="brand-text">
                        <span class="brand-name">TiKa<span class="brand-accent-light">Travel</span></span>
                        <small>Đi để trải nghiệm</small>
                    </span>
                </a>
                <p class="footer-desc">
                    Đồng hành cùng bạn trên mọi hành trình khám phá Việt Nam và quốc tế với lịch trình tinh chọn, giá niêm yết minh bạch và đội ngũ chăm sóc tận tâm.
                </p>
                <div class="footer-highlights">
                    <span><?= svg_icon('check-circle', 13) ?> Lịch khởi hành rõ ràng</span>
                    <span><?= svg_icon('shield', 13) ?> Thanh toán an toàn</span>
                </div>
            </div>

            <div class="footer-col">
                <h4 class="footer-heading">Khám phá</h4>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>/">Trang chủ</a></li>
                    <li><a href="<?= BASE_URL ?>/tours">Tất cả tour du lịch</a></li>
                    <li><a href="<?= BASE_URL ?>/promotions">Mã khuyến mãi &amp; Ưu đãi</a></li>
                    <li><a href="<?= BASE_URL ?>/tours?category_id=1">Tour Biển đảo</a></li>
                    <li><a href="<?= BASE_URL ?>/tours?category_id=2">Nghỉ dưỡng cao cấp</a></li>
                    <li><a href="<?= BASE_URL ?>/tours?category_id=6">Tour Quốc tế</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4 class="footer-heading">Khách hàng</h4>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>/about">Về chúng tôi</a></li>
                    <li><a href="<?= BASE_URL ?>/about#contact">Liên hệ &amp; Tư vấn</a></li>
                    <li><a href="<?= BASE_URL ?>/wishlist">Tour yêu thích</a></li>
                    <li><a href="<?= BASE_URL ?>/bookings">Lịch sử đặt tour</a></li>
                    <li><a href="<?= BASE_URL ?>/account">Tài khoản cá nhân</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4 class="footer-heading">Liên hệ &amp; Hỗ trợ</h4>
                <ul class="footer-contact">
                    <li>
                        <span class="footer-ico"><?= svg_icon('map-pin', 14) ?></span>
                        <span>12 Nguyễn Văn Bảo, Gò Vấp, TP. Hồ Chí Minh</span>
                    </li>
                    <li>
                        <span class="footer-ico"><?= svg_icon('phone', 14) ?></span>
                        <span>Hotline: <b>1900 6868</b> (08:00 – 21:00)</span>
                    </li>
                    <li>
                        <span class="footer-ico"><?= svg_icon('mail', 14) ?></span>
                        <span>support@tikatravel.vn</span>
                    </li>
                    <li>
                        <span class="footer-ico"><?= svg_icon('clock', 14) ?></span>
                        <span>Thứ 2 – Chủ nhật (kể cả ngày Lễ)</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p class="footer-copy">© <?= date('Y') ?> TiKaTravel. Bảo lưu mọi quyền.</p>
            <div class="footer-payments" aria-label="Phương thức thanh toán hỗ trợ">
                <span>payOS</span>
                <span>MB Bank</span>
                <span>VietQR</span>
                <span>Tiền mặt</span>
            </div>
        </div>
    </div>
</footer>

<div class="tika-modal-backdrop" id="tikaConfirmModal" hidden aria-hidden="true">
    <div class="tika-modal" role="dialog" aria-modal="true" aria-labelledby="tikaModalTitle">
        <div class="tika-modal-head">
            <div class="tika-modal-icon" id="tikaModalIcon"><?= svg_icon('alert', 22) ?></div>
            <button type="button" class="tika-modal-x" id="tikaModalX" aria-label="Đóng">×</button>
        </div>
        <h3 id="tikaModalTitle">Xác nhận thao tác</h3>
        <p id="tikaModalMessage">Bạn có chắc chắn muốn thực hiện thao tác này?</p>
        <div class="tika-modal-actions">
            <button type="button" class="btn btn-outline" id="tikaModalCancel">Hủy bỏ</button>
            <button type="button" class="btn btn-primary" id="tikaModalOk">Xác nhận</button>
        </div>
    </div>
</div>

<script src="<?= asset_url('assets/js/app.js') ?>"></script>
</body>
</html>
