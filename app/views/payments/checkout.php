<?php
$transferContent = 'TIKA' . (int)$booking['id'];
$amountInt = (int)round((float)$booking['total_amount']);
$vietQrUrl = vietqr_url((float)$booking['total_amount'], $transferContent);
?>
<section class="page-banner page-banner-hero page-banner-compact">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('wallet', 13) ?> THANH TOÁN ĐƠN ĐẶT TOUR</div>
        <h1>Thanh toán đơn #<?= (int)$booking['id'] ?></h1>
        <p>Chọn phương thức thanh toán phù hợp để hoàn tất xác nhận hành trình của bạn.</p>
        <div class="checkout-steps">
            <span class="step-done"><?= svg_icon('check-circle', 14) ?> 1. Đặt tour</span>
            <span class="step-sep">→</span>
            <span class="step-active">2. Thanh toán</span>
            <span class="step-sep">→</span>
            <span>3. Biên lai &amp; Vé điện tử</span>
        </div>
    </div>
</section>

<section class="section container detail-layout" style="padding-top:34px">
    <div>
        <form method="post" action="<?= BASE_URL ?>/payments/process" enctype="multipart/form-data" class="form-card stack-form" id="paymentForm">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">

            <h2 style="margin:0 0 4px;font-family:var(--font-display)">Chọn phương thức thanh toán</h2>
            <p class="muted" style="margin:0 0 10px">Khuyên dùng <b>payOS</b> để quét mã VietQR chính thức — tự động xác nhận nhận tiền và xuất vé điện tử sau 1–3 giây.</p>

            <?php $selectedMethod = in_array($booking['payment_method'], ['payos', 'bank', 'cash'], true) ? $booking['payment_method'] : 'payos'; ?>
            <div class="payment-options">
                <label class="pay-option">
                    <input type="radio" name="payment_method" value="payos" <?= $selectedMethod === 'payos' ? 'checked' : '' ?>>
                    <span class="pay-badge pay-payos">payOS</span>
                    <div>
                        <b>Cổng thanh toán payOS (VietQR Tự động 24/7)</b>
                        <small>Tạo mã VietQR payOS ngay tại trang này (<?= e(PAYMENT_BANK_NAME) ?>) — tự động xác nhận đơn &amp; xuất vé sau 1–3 giây.</small>
                    </div>
                </label>

                <label class="pay-option">
                    <input type="radio" name="payment_method" value="bank" <?= $selectedMethod === 'bank' ? 'checked' : '' ?>>
                    <span class="pay-badge pay-bank">VietQR</span>
                    <div>
                        <b>Chuyển khoản ngân hàng (Gửi biên lai đối soát)</b>
                        <small>Quét mã VietQR <?= e(PAYMENT_BANK_NAME) ?> điền sẵn số tiền &amp; nội dung, đính kèm ảnh biên lai để nhân viên đối soát duyệt đơn.</small>
                    </div>
                </label>

                <label class="pay-option">
                    <input type="radio" name="payment_method" value="cash" <?= $selectedMethod === 'cash' ? 'checked' : '' ?>>
                    <span class="pay-badge pay-cash">TIỀN MẶT</span>
                    <div>
                        <b>Thanh toán tiền mặt tại văn phòng TiKaTravel</b>
                        <small>Giữ chỗ trước và thanh toán trực tiếp tại quầy giao dịch chậm nhất 48 giờ trước ngày khởi hành.</small>
                    </div>
                </label>
            </div>

            <!-- Khung mã QR payOS hiển thị TRỰC TIẾP tại trang này (không nhảy sang trang khác) -->
            <?php $hasActivePayos = !empty($activePayos) && is_array($activePayos); ?>
            <div class="payos-inline-box <?= $hasActivePayos ? 'is-ready' : '' ?>"
                 id="payosInlineBox"
                 data-booking-id="<?= (int)$booking['id'] ?>"
                 data-active-tx="<?= $hasActivePayos ? e($activePayos['tx_code']) : '' ?>"
                 data-remaining-sec="<?= $hasActivePayos ? (int)$activePayos['remaining_seconds'] : 0 ?>"
                 style="<?= $selectedMethod === 'payos' && $hasActivePayos ? '' : 'display:none' ?>">
                <div class="payos-inline-head">
                    <div class="payos-live-status" id="payosLiveStatus">
                        <span class="payos-pulse"></span>
                        <span>Đang chờ chuyển khoản · Tự động kiểm tra mỗi 3 giây</span>
                    </div>
                    <div class="payos-timer-pill">
                        <span>Hết hạn sau</span>
                        <b id="payosCountdown"><?= $hasActivePayos ? sprintf('%02d:%02d', intdiv((int)$activePayos['remaining_seconds'], 60), (int)$activePayos['remaining_seconds'] % 60) : '15:00' ?></b>
                    </div>
                </div>

                <div class="vietqr-layout payos-inline-grid">
                    <div class="payos-qr-frame">
                        <img id="payosQrImg"
                             src="<?= $hasActivePayos ? e($activePayos['qr_url']) : '' ?>"
                             data-fallback="<?= $hasActivePayos ? e($activePayos['qr_fallback_url']) : '' ?>"
                             alt="Mã VietQR payOS thanh toán đơn #<?= (int)$booking['id'] ?>">
                        <div class="payos-qr-caption">
                            <b>VietQR · payOS</b>
                            <span>Quét bằng App Ngân hàng hoặc MoMo</span>
                        </div>
                    </div>

                    <div class="vietqr-details">
                        <b style="color:#0b7a4b;font-size:14.5px">Quét mã QR để thanh toán tự động</b>
                        <div class="copy-row">
                            <span>Ngân hàng: <b id="payosBankName"><?= e($hasActivePayos ? $activePayos['bank_name'] : PAYMENT_BANK_NAME) ?></b></span>
                        </div>
                        <div class="copy-row">
                            <span>Số tài khoản: <code id="payosAccNo"><?= e($hasActivePayos ? $activePayos['account_number'] : '') ?></code></span>
                            <button type="button" class="btn btn-sm btn-outline" id="payosCopyAcc" data-copy-text="<?= e($hasActivePayos ? $activePayos['account_number'] : '') ?>"><?= svg_icon('copy', 12) ?> Chép</button>
                        </div>
                        <div class="copy-row">
                            <span>Chủ tài khoản: <b id="payosAccName"><?= e($hasActivePayos ? $activePayos['account_name'] : PAYMENT_ACCOUNT_NAME) ?></b></span>
                        </div>
                        <div class="copy-row">
                            <span>Số tiền chính xác: <b id="payosAmountText" style="color:var(--teal-dark)"><?= e($hasActivePayos ? $activePayos['amount_formatted'] : money($booking['total_amount'])) ?></b></span>
                            <button type="button" class="btn btn-sm btn-outline" id="payosCopyAmt" data-copy-text="<?= $hasActivePayos ? (int)$activePayos['amount'] : $amountInt ?>"><?= svg_icon('copy', 12) ?> Chép</button>
                        </div>
                        <div class="copy-row">
                            <span>Nội dung CK: <code id="payosDescText"><?= e($hasActivePayos ? $activePayos['description'] : $transferContent) ?></code></span>
                            <button type="button" class="btn btn-sm btn-outline" id="payosCopyDesc" data-copy-text="<?= e($hasActivePayos ? $activePayos['description'] : $transferContent) ?>"><?= svg_icon('copy', 12) ?> Chép</button>
                        </div>
                        <div class="payos-inline-actions">
                            <button type="button" class="btn btn-sm btn-primary" id="btnPayosCheckNow">↻ Tôi đã chuyển khoản – Kiểm tra ngay</button>
                            <button type="button" class="btn btn-sm btn-danger-outline" id="btnPayosCancelQr">Hủy mã QR này</button>
                        </div>
                    </div>
                </div>
                <div class="payos-inline-msg" id="payosInlineMsg"></div>
            </div>

            <!-- Khung hướng dẫn Chuyển khoản VietQR + Upload biên lai -->
            <div class="bank-info-box" id="bankInfoBox">
                <div class="vietqr-layout">
                    <div class="vietqr-img-wrap">
                        <img src="<?= e($vietQrUrl) ?>" alt="Mã VietQR MB Bank thanh toán đơn #<?= (int)$booking['id'] ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div class="vietqr-fallback" style="display:none">
                            <b>VietQR · <?= e(PAYMENT_BANK_CODE) ?></b>
                            <small><?= e(PAYMENT_ACCOUNT_NO) ?></small>
                            <span><?= money($booking['total_amount']) ?></span>
                        </div>
                    </div>
                    <div class="vietqr-details">
                        <b style="color:var(--teal-dark);font-size:14px">Thông tin chuyển khoản tự động (VietQR)</b>
                        <div class="copy-row">
                            <span>Ngân hàng: <b><?= e(PAYMENT_BANK_NAME) ?></b></span>
                        </div>
                        <div class="copy-row">
                            <span>Số tài khoản: <code><?= e(PAYMENT_ACCOUNT_NO) ?></code></span>
                            <button type="button" class="btn btn-sm btn-outline" data-copy-text="<?= e(PAYMENT_ACCOUNT_NO) ?>"><?= svg_icon('copy', 12) ?> Chép</button>
                        </div>
                        <div class="copy-row">
                            <span>Chủ tài khoản: <b><?= e(PAYMENT_ACCOUNT_NAME) ?></b></span>
                        </div>
                        <div class="copy-row">
                            <span>Số tiền chính xác: <b><?= money($booking['total_amount']) ?></b></span>
                            <button type="button" class="btn btn-sm btn-outline" data-copy-text="<?= $amountInt ?>"><?= svg_icon('copy', 12) ?> Chép</button>
                        </div>
                        <div class="copy-row">
                            <span>Nội dung CK: <code><?= e($transferContent) ?></code></span>
                            <button type="button" class="btn btn-sm btn-outline" data-copy-text="<?= e($transferContent) ?>"><?= svg_icon('copy', 12) ?> Chép</button>
                        </div>
                    </div>
                </div>

                <div class="form-grid" style="margin-top:14px">
                    <div>
                        <label>Mã giao dịch / ghi chú chuyển khoản</label>
                        <input name="reference_note" placeholder="VD: Đã chuyển MB Bank lúc 14:30">
                    </div>
                    <div>
                        <label>Ảnh chụp biên lai chuyển khoản (JPG/PNG, tối đa 3MB)</label>
                        <input type="file" name="proof_image" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>
            </div>

            <!-- Khung hướng dẫn Tiền mặt tại văn phòng -->
            <div class="cash-info-box" id="cashInfoBox" style="display:none">
                <b><?= svg_icon('map-pin', 15) ?> Thanh toán trực tiếp tại văn phòng TiKaTravel</b>
                <p style="margin:6px 0">Địa chỉ: <b>12 Nguyễn Văn Bảo, Quận Gò Vấp, TP. Hồ Chí Minh</b> · Giờ làm việc: <b>08:00 – 21:00</b> (T2 – CN).</p>
                <p class="muted" style="margin:0">Vui lòng đọc mã đơn <code>#<?= (int)$booking['id'] ?></code> cho nhân viên quầy. Đơn giữ chỗ tối đa 48 giờ trước ngày khởi hành (<?= format_date($booking['departure_date']) ?>).</p>
            </div>

            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:10px">
                <button class="btn btn-primary" id="btnCheckoutSubmit"><?= svg_icon('shield', 15) ?> Tiến hành thanh toán <?= money($booking['total_amount']) ?></button>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/bookings">Quay lại lịch sử đặt tour</a>
            </div>
        </form>

        <?php if (!empty($attempts)): ?>
        <div class="panel">
            <h2 style="font-size:18px">Lịch sử các lần giao dịch của đơn #<?= (int)$booking['id'] ?></h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Mã GD</th><th>Phương thức</th><th>Số tiền</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
                    <tbody>
                        <?php foreach ($attempts as $att):
                            [$al, $ac] = payment_status_label($att['status']);
                        ?>
                            <tr>
                                <td><code><?= e($att['transaction_code']) ?></code></td>
                                <td><?= e(payment_method_label($att['method'])) ?></td>
                                <td><b><?= money($att['amount']) ?></b></td>
                                <td><span class="status <?= $ac ?>"><?= e($al) ?></span></td>
                                <td class="muted">
                                    <?= e($att['note'] ?? '') ?>
                                    <?php if ($att['method'] === 'payos' && $att['status'] === 'processing'): ?>
                                        <div style="margin-top:6px">
                                            <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/payments/payos-check?tx=<?= urlencode($att['transaction_code']) ?>">Kiểm tra trạng thái payOS</a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <aside class="booking-card booking-card-accent">
        <div class="eyebrow">TÓM TẮT ĐƠN ĐẶT TOUR</div>
        <h3 style="margin:0 0 8px"><?= e($booking['tour_name']) ?></h3>
        <p class="muted" style="margin:0 0 14px"><?= svg_icon('map-pin', 13) ?> <?= e($booking['destination']) ?> · <?= svg_icon('clock', 13) ?> <?= (int)$booking['days'] ?> ngày</p>

        <div class="summary-kv">
            <div><span>Mã đơn</span><b>#<?= (int)$booking['id'] ?></b></div>
            <div><span>Người liên hệ</span><b><?= e($booking['contact_name'] ?: $booking['customer_name']) ?></b></div>
            <div><span>Ngày khởi hành</span><b><?= format_date($booking['departure_date']) ?></b></div>
            <div><span>Số khách</span><b><?= (int)$booking['adults'] ?> NL<?= (int)$booking['children'] > 0 ? ' + ' . (int)$booking['children'] . ' TE' : '' ?></b></div>
            <div><span>Đơn giá người lớn</span><b><?= money($booking['unit_price']) ?></b></div>
            <div><span>Tạm tính</span><b><?= money($booking['subtotal']) ?></b></div>
            <?php if ((float)$booking['discount_amount'] > 0): ?>
                <div><span>Khuyến mãi (<?= e($booking['promo_code']) ?>)</span><b style="color:#146c43">-<?= money($booking['discount_amount']) ?></b></div>
            <?php endif; ?>
            <div class="price-summary-total"><span>Tổng thanh toán</span><b><?= money($booking['total_amount']) ?></b></div>
        </div>
    </aside>
</section>
