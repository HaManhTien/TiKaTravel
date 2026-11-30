<section class="page-banner page-banner-hero page-banner-compact">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('calendar', 13) ?> KHÁCH HÀNG · QUẢN LÝ LỊCH SỬ ĐẶT TOUR</div>
        <h1>Lịch sử đặt tour của bạn</h1>
        <p>Theo dõi trạng thái đơn, thanh toán trực tuyến, xem biên lai, hủy đơn hoặc gửi đánh giá sau chuyến đi.</p>

        <div class="status-tabs status-tabs-hero">
            <?php
            $tabs = [
                '' => 'Tất cả',
                'pending' => 'Chờ xác nhận',
                'confirmed' => 'Đã xác nhận',
                'completed' => 'Hoàn thành',
                'cancelled' => 'Đã hủy',
            ];
            foreach ($tabs as $val => $label):
            ?>
                <a class="tab-pill <?= $activeStatus === $val ? 'active' : '' ?>" href="<?= BASE_URL ?>/bookings<?= $val !== '' ? '?status=' . $val : '' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section container" style="padding-top:34px">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Tour &amp; Điểm đến</th>
                    <th>Khởi hành &amp; Khách</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái đơn</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b):
                    [$bLabel, $bClass] = booking_status_label($b['status']);
                    [$pLabel, $pClass] = payment_status_label($b['payment_status']);
                    $canCancel = in_array($b['status'], ['pending', 'confirmed'], true) && $b['departure_date'] > date('Y-m-d');
                ?>
                    <tr>
                        <td class="cell-nowrap"><b>#<?= (int)$b['id'] ?></b></td>
                        <td>
                            <div class="table-tour-cell">
                                <?php if (!empty($b['tour_image'])): ?>
                                    <img class="table-thumb" src="<?= e($b['tour_image']) ?>" alt="">
                                <?php endif; ?>
                                <div>
                                    <a class="text-link" href="<?= BASE_URL ?>/tour?id=<?= (int)$b['tour_id'] ?>"><?= e($b['tour_name']) ?></a>
                                    <div class="muted"><?= e($b['destination']) ?> · <?= (int)$b['days'] ?> ngày</div>
                                </div>
                            </div>
                        </td>
                        <td class="cell-nowrap">
                            <b><?= format_date($b['departure_date']) ?></b>
                            <div class="muted"><?= (int)$b['quantity'] ?> khách</div>
                        </td>
                        <td class="cell-nowrap">
                            <b style="color:var(--teal-dark)"><?= money($b['total_amount']) ?></b>
                            <?php if ((float)$b['discount_amount'] > 0): ?>
                                <div class="muted">Mã <?= e($b['promo_code']) ?> (-<?= money($b['discount_amount']) ?>)</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status <?= $pClass ?>"><?= e($pLabel) ?></span>
                            <div class="muted" style="margin-top:3px"><?= e(payment_method_label($b['payment_method'])) ?></div>
                        </td>
                        <td><span class="status <?= $bClass ?>"><?= e($bLabel) ?></span></td>
                        <td>
                            <div class="action-group">
                                <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/bookings/detail?id=<?= (int)$b['id'] ?>">Chi tiết</a>
                                <?php if ($b['status'] !== 'cancelled' && in_array($b['payment_status'], ['unpaid', 'pending_verification'], true)): ?>
                                    <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/payments/checkout?booking_id=<?= (int)$b['id'] ?>">
                                        <?= $b['payment_status'] === 'pending_verification' ? 'Đổi PT / Thanh toán' : 'Thanh toán' ?>
                                    </a>
                                <?php elseif ($b['payment_status'] === 'paid'): ?>
                                    <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/payments/receipt?booking_id=<?= (int)$b['id'] ?>">Biên lai</a>
                                <?php endif; ?>
                                <?php if (in_array($b['status'], ['confirmed', 'completed'], true)): ?>
                                    <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/tour?id=<?= (int)$b['tour_id'] ?>#reviews">Đánh giá</a>
                                <?php endif; ?>
                                <?php if ($canCancel): ?>
                                    <form method="post" action="<?= BASE_URL ?>/bookings/cancel" style="display:inline" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn đặt tour #<?= (int)$b['id'] ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                        <button class="btn btn-sm btn-danger-outline">Hủy</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$bookings): ?>
            <div class="empty">Chưa có đơn đặt tour nào trong mục này. <a class="text-link" href="<?= BASE_URL ?>/tours">Khám phá tour ngay →</a></div>
        <?php endif; ?>
    </div>
</section>
