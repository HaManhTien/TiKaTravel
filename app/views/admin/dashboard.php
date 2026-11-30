<?php $adminActive = 'dashboard'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow"><?= is_admin() ? 'BẢNG ĐIỀU KHIỂN QUẢN TRỊ VIÊN' : 'KHÔNG GIAN VẬN HÀNH NHÂN VIÊN' ?></div>
                <h1><?= is_admin() ? 'Tổng quan toàn hệ thống' : 'Bảng công việc vận hành hôm nay' ?></h1>
                <p>
                    <?= is_admin()
                        ? 'Theo dõi nhân sự, doanh thu, đơn đặt tour, yêu cầu CSKH và phân tích dự báo từ Hệ thống AI.'
                        : 'Xử lý nhanh các đơn đặt tour chờ xác nhận, đối soát chuyển khoản và phản hồi yêu cầu tư vấn khách hàng.' ?>
                </p>
            </div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <?php if (is_admin()): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/staff"><?= svg_icon('briefcase', 15) ?> Nhân sự (<?= (int)$stats['staff'] ?>)</a>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/reports"><?= svg_icon('chart', 15) ?> Báo cáo</a>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/demand"><?= svg_icon('sparkles', 15) ?> Dự báo AI</a>
                <?php else: ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/inquiries"><?= svg_icon('message', 15) ?> Tư vấn mới (<?= (int)$stats['new_inquiries'] ?>)</a>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/bookings?status=pending"><?= svg_icon('calendar', 15) ?> Duyệt đơn chờ</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (is_admin()): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-top"><span>Khách hàng &amp; Nhân sự</span><span class="stat-ico"><?= svg_icon('users', 18) ?></span></div>
                    <b><?= (int)$stats['users'] ?> <small class="muted">KH · <?= (int)$stats['staff'] ?> NV</small></b>
                    <small class="muted">Đội ngũ đang hoạt động</small>
                </div>
                <div class="stat-card">
                    <div class="stat-card-top"><span>Tour &amp; Điểm đến</span><span class="stat-ico stat-ico-blue"><?= svg_icon('compass', 18) ?></span></div>
                    <b><?= (int)$stats['tours'] ?> <small class="muted">/ <?= (int)$stats['destinations'] ?> điểm</small></b>
                    <small class="muted"><?= (int)$stats['promotions'] ?> khuyến mãi đang bật</small>
                </div>
                <div class="stat-card">
                    <div class="stat-card-top"><span>Đơn đặt / Tư vấn mới</span><span class="stat-ico stat-ico-amber"><?= svg_icon('calendar', 18) ?></span></div>
                    <b><?= (int)$stats['bookings'] ?> <small class="muted">(<?= (int)$stats['pending_bookings'] ?> chờ)</small></b>
                    <small class="muted"><?= (int)$stats['new_inquiries'] ?> yêu cầu tư vấn chưa xử lý</small>
                </div>
                <div class="stat-card">
                    <div class="stat-card-top"><span>Doanh thu xác nhận</span><span class="stat-ico stat-ico-green"><?= svg_icon('wallet', 18) ?></span></div>
                    <b><?= money($stats['revenue']) ?></b>
                    <small class="muted">Đơn đã xác nhận &amp; hoàn thành</small>
                </div>
            </div>
        <?php else: ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-top"><span>Đơn chờ xác nhận</span><span class="stat-ico stat-ico-amber"><?= svg_icon('calendar', 18) ?></span></div>
                    <b><?= (int)$stats['pending_bookings'] ?></b>
                    <small class="muted">Cần kiểm tra &amp; xác nhận</small>
                </div>
                <div class="stat-card">
                    <div class="stat-card-top"><span>Chờ duyệt chuyển khoản</span><span class="stat-ico stat-ico-blue"><?= svg_icon('wallet', 18) ?></span></div>
                    <b><?= (int)$stats['pending_verify'] ?></b>
                    <small class="muted">Khách đã báo chuyển khoản</small>
                </div>
                <div class="stat-card">
                    <div class="stat-card-top"><span>Yêu cầu tư vấn mới</span><span class="stat-ico"><?= svg_icon('message', 18) ?></span></div>
                    <b><?= (int)$stats['new_inquiries'] ?></b>
                    <small class="muted">Từ trang Liên hệ TiKaTravel</small>
                </div>
                <div class="stat-card">
                    <div class="stat-card-top"><span>Tour &amp; Đánh giá</span><span class="stat-ico stat-ico-green"><?= svg_icon('compass', 18) ?></span></div>
                    <b><?= (int)$stats['tours'] ?> <small class="muted">tour · <?= (int)$stats['reviews'] ?> đánh giá</small></b>
                    <small class="muted">Đang mở bán trên hệ thống</small>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($inquiries)): ?>
        <div class="panel">
            <div class="panel-head" style="margin-bottom:12px">
                <h2 style="margin:0"><?= svg_icon('message', 18) ?> Yêu cầu tư vấn mới cần phản hồi</h2>
                <a href="<?= BASE_URL ?>/admin/inquiries">Xử lý tất cả yêu cầu <?= svg_icon('arrow-right', 13) ?></a>
            </div>
            <div class="rec-grid-mini">
                <?php foreach ($inquiries as $inq): ?>
                    <div class="rec-mini-card">
                        <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:6px">
                            <span class="tag"><?= e(inquiry_topic_label($inq['topic'])) ?></span>
                            <small class="muted"><?= format_date($inq['created_at'], 'd/m H:i') ?></small>
                        </div>
                        <b><?= e($inq['name']) ?> · <?= e($inq['phone'] ?: $inq['email']) ?></b>
                        <p class="muted" style="margin:6px 0 0;line-height:1.55"><?= e($inq['message']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (is_admin() && !empty($recommendations)): ?>
        <div class="panel">
            <div class="panel-head">
                <h2 style="margin:0"><?= svg_icon('sparkles', 18) ?> Đề xuất tối ưu mới nhất từ Hệ thống AI</h2>
                <a href="<?= BASE_URL ?>/admin/demand#optimization">Xem đầy đủ phân tích AI <?= svg_icon('arrow-right', 13) ?></a>
            </div>
            <div class="rec-grid-mini">
                <?php foreach ($recommendations as $rec):
                    [$pLbl, $pCls] = priority_label($rec['priority']);
                ?>
                    <div class="rec-mini-card">
                        <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:8px">
                            <span class="tag"><?= e(recommendation_category_label($rec['category'])) ?></span>
                            <span class="status <?= $pCls ?>"><?= e($pLbl) ?></span>
                        </div>
                        <b><?= e($rec['title']) ?></b>
                        <p class="muted" style="margin:6px 0 0;line-height:1.55"><?= e($rec['suggested_action']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-head" style="margin-bottom:14px">
                <h2 style="margin:0">Đơn đặt tour gần đây</h2>
                <a href="<?= BASE_URL ?>/admin/bookings">Quản lý tất cả đơn đặt tour <?= svg_icon('arrow-right', 13) ?></a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Mã</th><th>Khách hàng</th><th>Tour</th><th>Ngày đi</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($bookings, 0, 8) as $b):
                            [$bl, $bc] = booking_status_label($b['status']);
                            [$pl, $pc] = payment_status_label($b['payment_status']);
                        ?>
                            <tr>
                                <td class="cell-nowrap"><b>#<?= (int)$b['id'] ?></b></td>
                                <td>
                                    <div class="table-user-cell">
                                        <span class="user-avatar table-avatar"><?= e(user_initials($b['customer'])) ?></span>
                                        <b><?= e($b['customer']) ?></b>
                                    </div>
                                </td>
                                <td><?= e($b['tour_name']) ?></td>
                                <td class="cell-nowrap"><?= format_date($b['departure_date']) ?></td>
                                <td class="cell-nowrap"><b style="color:var(--teal-dark)"><?= money($b['total_amount']) ?></b></td>
                                <td><span class="status <?= $pc ?>"><?= e($pl) ?></span></td>
                                <td><span class="status <?= $bc ?>"><?= e($bl) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
