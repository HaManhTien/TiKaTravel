<?php
[$bLabel, $bClass] = booking_status_label($booking['status']);
[$pLabel, $pClass] = payment_status_label($booking['payment_status']);
$canCancel = in_array($booking['status'], ['pending', 'confirmed'], true) && $booking['departure_date'] > date('Y-m-d') && (int)$booking['user_id'] === (int)($_SESSION['user']['id'] ?? 0);
?>
<section class="page-banner page-banner-hero page-banner-compact">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('calendar', 13) ?> CHI TIẾT ĐƠN ĐẶT TOUR</div>
        <h1>Đơn #<?= (int)$booking['id'] ?> · <?= e($booking['tour_name']) ?></h1>
        <p>Đặt lúc <?= format_date($booking['created_at'], 'd/m/Y H:i') ?> · Điểm đến: <?= e($booking['destination']) ?></p>
    </div>
</section>

<section class="section container detail-layout" style="padding-top:34px">
    <div>
        <div class="panel" style="margin-top:0">
            <div class="panel-head">
                <h2 style="margin:0">Thông tin chuyến đi</h2>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <span class="status <?= $bClass ?>"><?= e($bLabel) ?></span>
                    <span class="status <?= $pClass ?>"><?= e($pLabel) ?></span>
                </div>
            </div>
            <div class="summary-kv" style="margin-top:16px">
                <div><span>Tour</span><b><a class="text-link" href="<?= BASE_URL ?>/tour?id=<?= (int)$booking['tour_id'] ?>"><?= e($booking['tour_name']) ?></a></b></div>
                <div><span>Nơi khởi hành / Phương tiện</span><b><?= e($booking['departure_location'] ?? 'TP. Hồ Chí Minh') ?> · <?= e($booking['transport'] ?? 'Xe du lịch') ?></b></div>
                <div><span>Ngày khởi hành</span><b><?= vi_weekday($booking['departure_date']) ?>, <?= format_date($booking['departure_date']) ?><?= !empty($booking['return_date']) ? ' → ' . format_date($booking['return_date']) : '' ?> (<?= (int)$booking['days'] ?> ngày)</b></div>
                <div><span>Số lượng khách</span><b><?= (int)$booking['adults'] ?> người lớn<?= (int)$booking['children'] > 0 ? ', ' . (int)$booking['children'] . ' trẻ em' : '' ?> (Tổng <?= (int)$booking['quantity'] ?> khách)</b></div>
                <div><span>Người liên hệ</span><b><?= e($booking['contact_name'] ?: $booking['customer_name']) ?> · <?= e($booking['contact_phone'] ?: ($booking['customer_phone'] ?? '—')) ?></b></div>
                <div><span>Ghi chú</span><b><?= e($booking['note'] ?: 'Không có') ?></b></div>
                <?php if (!empty($booking['processed_by_name'])): ?>
                    <div><span>Nhân sự xử lý</span><b><?= e($booking['processed_by_name']) ?></b></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <h2>Lịch sử giao dịch thanh toán</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Mã giao dịch</th><th>Phương thức</th><th>Số tiền</th><th>Trạng thái</th><th>Thời gian</th><th>Ghi chú</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p):
                            [$pl, $pc] = payment_status_label($p['status']);
                        ?>
                            <tr>
                                <td><code><?= e($p['transaction_code']) ?></code></td>
                                <td><?= e(payment_method_label($p['method'])) ?></td>
                                <td><b><?= money($p['amount']) ?></b></td>
                                <td><span class="status <?= $pc ?>"><?= e($pl) ?></span></td>
                                <td><?= format_date($p['paid_at'] ?: $p['created_at'], 'd/m/Y H:i') ?></td>
                                <td><?= e($p['note'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($itineraries): ?>
        <div class="panel">
            <h2>Lịch trình tour tóm tắt</h2>
            <div class="timeline timeline-connected">
                <?php foreach ($itineraries as $it): ?>
                    <div class="timeline-item">
                        <div class="timeline-day">Ngày <?= (int)$it['day_number'] ?></div>
                        <div class="timeline-content">
                            <h4><?= e($it['title']) ?></h4>
                            <p><?= nl2br(e($it['description'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <aside class="booking-card booking-card-accent">
        <div class="eyebrow">CHI PHÍ ĐƠN HÀNG</div>
        <div class="summary-kv">
            <div><span>Đơn giá người lớn</span><b><?= money($booking['unit_price']) ?></b></div>
            <div><span>Tạm tính</span><b><?= money($booking['subtotal']) ?></b></div>
            <div><span>Khuyến mãi</span><b><?= (float)$booking['discount_amount'] > 0 ? '-' . money($booking['discount_amount']) : '0₫' ?></b></div>
            <div class="price-summary-total"><span>Tổng cộng</span><b><?= money($booking['total_amount']) ?></b></div>
        </div>

        <div class="stack-form" style="margin-top:16px">
            <?php if ($booking['status'] !== 'cancelled' && $booking['payment_status'] === 'unpaid' && (int)$booking['user_id'] === (int)$_SESSION['user']['id']): ?>
                <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>/payments/checkout?booking_id=<?= (int)$booking['id'] ?>">Thanh toán ngay</a>
            <?php elseif ($booking['payment_status'] === 'paid'): ?>
                <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>/payments/receipt?booking_id=<?= (int)$booking['id'] ?>">Xem biên lai</a>
            <?php endif; ?>
            <?php if (in_array($booking['status'], ['confirmed', 'completed'], true)): ?>
                <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>/tour?id=<?= (int)$booking['tour_id'] ?>#reviews">Viết đánh giá tour</a>
            <?php endif; ?>
            <?php if ($canCancel): ?>
                <form method="post" action="<?= BASE_URL ?>/bookings/cancel" onsubmit="return confirm('Xác nhận hủy đơn đặt tour #<?= (int)$booking['id'] ?>?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
                    <button class="btn btn-danger-outline btn-block">Hủy đặt tour</button>
                </form>
            <?php endif; ?>
            <a class="btn btn-outline btn-block" href="<?= is_staff_or_admin() ? (BASE_URL . '/admin/bookings') : (BASE_URL . '/bookings') ?>"><?= svg_icon('arrow-left', 14) ?> Quay lại danh sách</a>
        </div>
    </aside>
</section>
