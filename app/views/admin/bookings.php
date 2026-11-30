<?php
$adminActive = 'bookings';
$countAll = count($bookings);
$countPending = count(array_filter($bookings, static fn($x) => $x['status'] === 'pending'));
$countVerify = count(array_filter($bookings, static fn($x) => $x['payment_status'] === 'pending_verification'));
$countConfirmed = count(array_filter($bookings, static fn($x) => $x['status'] === 'confirmed'));
?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">QUẢN LÝ ĐẶT TOUR &amp; ĐỐI SOÁT</div>
                <h1>Quản lý đơn đặt tour (<?= $countAll ?>)</h1>
                <p>Xác nhận đơn, duyệt chuyển khoản ngân hàng và theo dõi nhân sự phụ trách xử lý từng đơn hàng.</p>
            </div>
            <?php if (is_admin()): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/reports/export"><?= svg_icon('download', 15) ?> Xuất CSV</a>
            <?php endif; ?>
        </div>

        <div class="quick-filter-pills">
            <a class="qpill <?= ($filters['status'] === '' && $filters['payment_status'] === '') ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/bookings">
                Tất cả <b><?= $countAll ?></b>
            </a>
            <a class="qpill <?= $filters['status'] === 'pending' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/bookings?status=pending">
                Chờ xác nhận <b><?= $countPending ?></b>
            </a>
            <a class="qpill <?= $filters['payment_status'] === 'pending_verification' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/bookings?payment_status=pending_verification">
                Chờ duyệt chuyển khoản <b><?= $countVerify ?></b>
            </a>
            <a class="qpill <?= $filters['status'] === 'confirmed' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/bookings?status=confirmed">
                Đã xác nhận <b><?= $countConfirmed ?></b>
            </a>
            <a class="qpill <?= $filters['status'] === 'completed' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/bookings?status=completed">Hoàn thành</a>
            <a class="qpill <?= $filters['status'] === 'cancelled' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/bookings?status=cancelled">Đã hủy</a>
        </div>

        <form method="get" action="<?= BASE_URL ?>/admin/bookings" class="filter-bar compact-filter">
            <div class="filter-field filter-wide">
                <label>Tìm kiếm</label>
                <div class="input-icon-wrap">
                    <span class="input-icon"><?= svg_icon('search', 16) ?></span>
                    <input name="q" value="<?= e($filters['q']) ?>" placeholder="Mã đơn, tên/email khách, người liên hệ, tên tour...">
                </div>
            </div>
            <div class="filter-field">
                <label>Trạng thái đơn</label>
                <select name="status">
                    <option value="">Tất cả</option>
                    <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                    <option value="confirmed" <?= $filters['status'] === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                    <option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
                    <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                </select>
            </div>
            <div class="filter-field">
                <label>Thanh toán</label>
                <select name="payment_status">
                    <option value="">Tất cả</option>
                    <option value="unpaid" <?= $filters['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Chưa thanh toán</option>
                    <option value="pending_verification" <?= $filters['payment_status'] === 'pending_verification' ? 'selected' : '' ?>>Chờ duyệt chuyển khoản</option>
                    <option value="paid" <?= $filters['payment_status'] === 'paid' ? 'selected' : '' ?>>Đã thanh toán</option>
                    <option value="refunded" <?= $filters['payment_status'] === 'refunded' ? 'selected' : '' ?>>Đã hoàn tiền</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary">Lọc đơn</button>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/bookings">Đặt lại</a>
            </div>
        </form>

        <div class="panel">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Mã đơn</th><th>Khách hàng &amp; Liên hệ</th><th>Tour &amp; Lịch khởi hành</th><th>Khách &amp; Giá trị</th><th>Trạng thái &amp; Xử lý</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b):
                            [$bl, $bc] = booking_status_label($b['status']);
                            [$pl, $pc] = payment_status_label($b['payment_status']);
                        ?>
                            <tr>
                                <td class="cell-nowrap">
                                    <b>#<?= (int)$b['id'] ?></b>
                                    <div class="muted"><?= format_date($b['created_at']) ?></div>
                                    <a class="text-link" style="font-size:11.5px" href="<?= BASE_URL ?>/bookings/detail?id=<?= (int)$b['id'] ?>">Chi tiết →</a>
                                </td>
                                <td>
                                    <div class="table-user-cell">
                                        <span class="user-avatar table-avatar"><?= e(user_initials($b['customer'])) ?></span>
                                        <div>
                                            <b><?= e($b['contact_name'] ?: $b['customer']) ?></b>
                                            <div class="muted"><?= e($b['customer_email']) ?></div>
                                            <div class="muted"><?= e($b['contact_phone'] ?: ($b['customer_phone'] ?? '—')) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <b><?= e($b['tour_name']) ?></b>
                                    <div class="muted">Khởi hành: <b><?= format_date($b['departure_date']) ?></b> · <?= e(payment_method_label($b['payment_method'])) ?></div>
                                    <?php if (!empty($b['note'])): ?><div class="muted" style="color:var(--teal-dark)">Ghi chú: <?= e($b['note']) ?></div><?php endif; ?>
                                    <?php if (!empty($b['processed_by_name'])): ?><div class="muted">Xử lý bởi: <b><?= e($b['processed_by_name']) ?></b></div><?php endif; ?>
                                </td>
                                <td class="cell-nowrap">
                                    <div><?= (int)$b['adults'] ?> NL<?= (int)$b['children'] > 0 ? ' + ' . (int)$b['children'] . ' TE' : '' ?></div>
                                    <b style="color:var(--teal-dark);font-size:13.5px"><?= money($b['total_amount']) ?></b>
                                    <?php if ((float)$b['discount_amount'] > 0): ?>
                                        <div class="muted">Mã <?= e($b['promo_code']) ?> (-<?= money($b['discount_amount']) ?>)</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px">
                                        <span class="status <?= $bc ?>"><?= e($bl) ?></span>
                                        <span class="status <?= $pc ?>"><?= e($pl) ?></span>
                                    </div>
                                    <form method="post" action="<?= BASE_URL ?>/admin/bookings/status" class="inline-status-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                        <select name="status" title="Trạng thái đơn">
                                            <option value="pending" <?= $b['status'] === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                                            <option value="confirmed" <?= $b['status'] === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                                            <option value="completed" <?= $b['status'] === 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
                                            <option value="cancelled" <?= $b['status'] === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                                        </select>
                                        <select name="payment_status" title="Trạng thái thanh toán">
                                            <option value="unpaid" <?= $b['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Chưa TT</option>
                                            <option value="pending_verification" <?= $b['payment_status'] === 'pending_verification' ? 'selected' : '' ?>>Chờ duyệt CK</option>
                                            <option value="paid" <?= $b['payment_status'] === 'paid' ? 'selected' : '' ?>>Đã thanh toán</option>
                                            <option value="refunded" <?= $b['payment_status'] === 'refunded' ? 'selected' : '' ?>>Hoàn tiền</option>
                                        </select>
                                        <button class="btn btn-sm btn-primary">Lưu</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!$bookings): ?>
                    <div class="empty">Không có đơn đặt tour nào phù hợp bộ lọc.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
