<?php
[$bLabel, $bClass] = booking_status_label($booking['status']);
[$pLabel, $pClass] = payment_status_label($booking['payment_status']);
$isPaid = $booking['payment_status'] === 'paid';
?>
<section class="page-banner page-banner-hero page-banner-compact no-print">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('check-circle', 13) ?> BIÊN LAI THANH TOÁN &amp; VÉ ĐIỆN TỬ</div>
        <h1>Đơn đặt tour #<?= (int)$booking['id'] ?></h1>
        <p><?= $isPaid ? 'Đơn đặt tour đã được thanh toán và xác nhận thành công.' : 'Thông tin phiếu giữ chỗ và trạng thái thanh toán hiện tại.' ?></p>
        <div class="checkout-steps">
            <span class="step-done"><?= svg_icon('check-circle', 14) ?> 1. Đặt tour</span>
            <span class="step-sep">→</span>
            <span class="step-done"><?= svg_icon('check-circle', 14) ?> 2. Thanh toán</span>
            <span class="step-sep">→</span>
            <span class="step-active">3. Biên lai &amp; Vé điện tử</span>
        </div>
    </div>
</section>

<section class="section container" style="padding-top:34px">
    <div class="panel receipt-card">
        <div class="receipt-brand-header">
            <div class="brand">
                <img class="brand-logo" src="<?= asset_url('assets/images/logo.png') ?>" alt="TiKaTravel" width="46" height="46">
                <span class="brand-text">
                    <span class="brand-name">TiKa<span class="brand-accent">Travel</span></span>
                    <small>BIÊN LAI &amp; VÉ ĐIỆN TỬ (E-VOUCHER)</small>
                </span>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <?php if ($isPaid): ?>
                    <span class="paid-stamp">✓ ĐÃ THANH TOÁN</span>
                <?php endif; ?>
                <span class="status <?= $bClass ?>"><?= e($bLabel) ?></span>
                <span class="status <?= $pClass ?>"><?= e($pLabel) ?></span>
            </div>
        </div>

        <div class="receipt-top-grid">
            <div>
                <div class="eyebrow" style="margin-bottom:4px">HÀNH TRÌNH ĐÃ ĐẶT</div>
                <h2 style="margin:0 0 6px"><?= e($booking['tour_name']) ?></h2>
                <div class="muted" style="line-height:1.7">
                    <?= svg_icon('map-pin', 13) ?> <?= e($booking['destination']) ?> · Khởi hành từ <b><?= e($booking['departure_location'] ?? 'TP. Hồ Chí Minh') ?></b><br>
                    <?= svg_icon('calendar', 13) ?> Ngày khởi hành: <b><?= vi_weekday($booking['departure_date']) ?>, <?= format_date($booking['departure_date']) ?></b><?= !empty($booking['return_date']) ? ' → <b>' . format_date($booking['return_date']) . '</b>' : '' ?> (<?= (int)$booking['days'] ?> ngày · <?= e($booking['transport'] ?? 'Xe du lịch') ?>)
                </div>
            </div>
            <div class="receipt-qr-ticket">
                <svg viewBox="0 0 80 80" width="76" height="76" aria-hidden="true">
                    <rect width="80" height="80" rx="6" fill="#fff"/>
                    <rect x="6" y="6" width="20" height="20" rx="2" fill="none" stroke="#0f2a35" stroke-width="3.5"/>
                    <rect x="11" y="11" width="10" height="10" fill="#0f2a35"/>
                    <rect x="54" y="6" width="20" height="20" rx="2" fill="none" stroke="#0f2a35" stroke-width="3.5"/>
                    <rect x="59" y="11" width="10" height="10" fill="#0f2a35"/>
                    <rect x="6" y="54" width="20" height="20" rx="2" fill="none" stroke="#0f2a35" stroke-width="3.5"/>
                    <rect x="11" y="59" width="10" height="10" fill="#0f2a35"/>
                    <path d="M34 8h6v6h-6zm10 4h6v10h-6zM34 22h10v6H34zm-24 14h8v8H10zm14 0h10v6H24zm16 0h10v10H40zm16-2h14v8H56zM34 52h10v8H34zm16 0h8v10h-8zm12 2h12v10H62zM34 66h12v8H34zm18 0h20v8H52z" fill="#0f2a35"/>
                </svg>
                <code>TIKA-<?= str_pad((string)$booking['id'], 5, '0', STR_PAD_LEFT) ?></code>
            </div>
        </div>

        <div class="summary-kv">
            <div><span>Khách hàng / Người liên hệ</span><b><?= e($booking['contact_name'] ?: $booking['customer_name']) ?> (<?= e($booking['contact_phone'] ?: ($booking['customer_phone'] ?: $booking['customer_email'])) ?>)</b></div>
            <div><span>Mã giao dịch gần nhất</span><b><code><?= e($payment['transaction_code'] ?? '—') ?></code><?= !empty($payment['gateway_ref']) ? ' · Ref: <code>' . e($payment['gateway_ref']) . '</code>' : '' ?></b></div>
            <div><span>Phương thức thanh toán</span><b><?= e(payment_method_label($booking['payment_method'])) ?></b></div>
            <div><span>Thời gian xác nhận</span><b><?= !empty($payment['paid_at']) ? format_date($payment['paid_at'], 'd/m/Y H:i') : 'Đang chờ xử lý / đối soát' ?></b></div>
            <div><span>Số lượng hành khách</span><b><?= (int)$booking['adults'] ?> người lớn<?= (int)$booking['children'] > 0 ? ', ' . (int)$booking['children'] . ' trẻ em (giảm 30%)' : '' ?></b></div>
            <div><span>Tạm tính</span><b><?= money($booking['subtotal']) ?></b></div>
            <div><span>Giảm giá khuyến mãi</span><b><?= (float)$booking['discount_amount'] > 0 ? '-' . money($booking['discount_amount']) . ' (' . e($booking['promo_code']) . ')' : '0₫' ?></b></div>
            <div class="price-summary-total"><span>Tổng số tiền</span><b><?= money($booking['total_amount']) ?></b></div>
        </div>

        <?php if (!empty($payment['proof_image'])): ?>
            <div class="proof-preview-box">
                <small class="muted">Ảnh biên lai chuyển khoản đã đính kèm:</small>
                <a href="<?= BASE_URL . '/' . e($payment['proof_image']) ?>" target="_blank" rel="noopener">
                    <img src="<?= BASE_URL . '/' . e($payment['proof_image']) ?>" alt="Ảnh biên lai chuyển khoản">
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($payment['note'])): ?>
            <p class="muted" style="margin-top:14px">Ghi chú giao dịch: <?= e($payment['note']) ?></p>
        <?php endif; ?>

        <div class="no-print" style="display:flex;gap:12px;flex-wrap:wrap;margin-top:22px">
            <?php if (!$isPaid && $booking['status'] !== 'cancelled' && (int)$booking['user_id'] === (int)$_SESSION['user']['id']): ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/payments/checkout?booking_id=<?= (int)$booking['id'] ?>">Đổi phương thức / Thanh toán ngay</a>
            <?php endif; ?>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/bookings">Về lịch sử đặt tour</a>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/bookings/detail?id=<?= (int)$booking['id'] ?>">Xem chi tiết đơn</a>
            <button type="button" class="btn btn-outline" onclick="window.print()">In biên lai / Lưu PDF</button>
        </div>
    </div>
</section>
