<?php
$adminActive = 'tours';
$formVal = $editDep ?: ($aiSuggest ?: []);
$defaultDepDate = $formVal['departure_date'] ?? date('Y-m-d', strtotime('+14 days'));
$defaultRetDate = $formVal['return_date'] ?? date('Y-m-d', strtotime($defaultDepDate . ' +' . max(0, (int)$tour['days'] - 1) . ' days'));
?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">QUẢN LÝ ĐỢT KHỞI HÀNH THEO TOUR</div>
                <h1><?= e($tour['name']) ?></h1>
                <p><?= svg_icon('map-pin', 13) ?> <?= e($tour['destination']) ?> · <?= (int)$tour['days'] ?> ngày · Giá chuẩn <?= money($tour['price']) ?> · Sức chứa mặc định <?= (int)$tour['capacity'] ?> chỗ.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/tours/itinerary?tour_id=<?= (int)$tour['id'] ?>">Lịch trình ngày</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/tours"><?= svg_icon('arrow-left', 14) ?> Danh sách tour</a>
            </div>
        </div>

        <?php if ($aiSuggest): ?>
            <div class="ai-intro" style="margin-bottom:18px">
                <div class="ai-icon"><?= svg_icon('sparkles', 20) ?></div>
                <div>
                    <b>Đang mở đợt khởi hành tăng cường theo Đề xuất tối ưu AI</b>
                    <p>Hệ thống đã tự động gợi ý ngày khởi hành kế tiếp dựa trên lịch hiện có. Kiểm tra giá &amp; số chỗ rồi nhấn lưu để mở bán ngay.</p>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/admin/tours/departures/save" class="form-card admin-form" data-tour-days="<?= (int)$tour['days'] ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
            <input type="hidden" name="id" value="<?= (int)($editDep['id'] ?? 0) ?>">
            <input type="hidden" name="rec_id" value="<?= (int)($aiSuggest['rec_id'] ?? 0) ?>">
            <h2 style="margin-top:0"><?= $editDep ? 'Chỉnh sửa đợt ngày ' . format_date($editDep['departure_date']) : 'Mở đợt khởi hành mới' ?></h2>
            <div class="form-grid">
                <div>
                    <label>Ngày khởi hành *</label>
                    <input type="date" name="departure_date" id="adminDepDate" <?= !$editDep ? ('min="' . date('Y-m-d') . '"') : '' ?> value="<?= e($defaultDepDate) ?>" required>
                </div>
                <div>
                    <label>Ngày kết thúc (tự tính theo <?= (int)$tour['days'] ?> ngày)</label>
                    <input type="date" name="return_date" id="adminRetDate" value="<?= e($defaultRetDate) ?>" required>
                </div>
                <div>
                    <label>Giá người lớn của đợt này (VNĐ) *</label>
                    <input type="number" name="price" value="<?= (float)($formVal['price'] ?? $tour['price']) ?>" min="0" step="10000" required>
                </div>
                <div>
                    <label>Số chỗ mở bán *</label>
                    <input type="number" name="capacity" value="<?= (int)($formVal['capacity'] ?? $tour['capacity']) ?>" min="1" required>
                </div>
                <div>
                    <label>Ghi chú đợt khởi hành</label>
                    <input name="note" value="<?= e($formVal['note'] ?? '') ?>" placeholder="VD: Đợt cuối tuần, Dịp lễ, Chắc chắn khởi hành...">
                </div>
                <div>
                    <label>Trạng thái</label>
                    <select name="status">
                        <option value="open" <?= ($formVal['status'] ?? 'open') === 'open' ? 'selected' : '' ?>>Đang mở nhận khách</option>
                        <option value="full" <?= ($formVal['status'] ?? '') === 'full' ? 'selected' : '' ?>>Đã đầy chỗ</option>
                        <option value="closed" <?= ($formVal['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Đóng đợt</option>
                    </select>
                </div>
            </div>
            <div style="margin-top:14px;display:flex;gap:10px">
                <button class="btn btn-primary"><?= $editDep ? 'Cập nhật đợt khởi hành' : 'Mở đợt khởi hành mới' ?></button>
                <?php if ($editDep): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/tours/departures?tour_id=<?= (int)$tour['id'] ?>">Hủy sửa</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="panel">
            <div class="panel-head" style="margin-bottom:14px">
                <h2 style="margin:0">Danh sách các đợt khởi hành (<?= count($departures) ?>)</h2>
                <small class="muted"><?= svg_icon('info', 13) ?> Các đợt đã qua ngày khởi hành sẽ tự động đóng nhận khách</small>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Ngày đi → Ngày về</th><th>Giá đợt</th><th>Tình trạng chỗ</th><th>Ghi chú</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departures as $dp):
                            $isPast = $dp['departure_date'] < date('Y-m-d');
                            [$sl, $sc] = departure_status_label($dp['status'], $dp['remaining'], $dp['departure_date']);
                            $pct = $dp['capacity'] > 0 ? min(100, round(($dp['booked_guests'] / $dp['capacity']) * 100)) : 0;
                        ?>
                            <tr style="<?= $isPast ? 'opacity:.65' : '' ?>">
                                <td class="cell-nowrap">
                                    <b><?= format_date($dp['departure_date']) ?> → <?= format_date($dp['return_date']) ?></b>
                                    <div class="muted"><?= e(vi_weekday($dp['departure_date'])) ?><?= $isPast ? ' · Đã qua ngày khởi hành' : '' ?></div>
                                </td>
                                <td class="cell-nowrap"><b style="color:var(--teal-dark)"><?= money($dp['price']) ?></b></td>
                                <td>
                                    <div class="occ-bar"><span style="width:<?= $pct ?>%;background:<?= $pct >= 85 ? '#d9534f' : ($pct >= 50 ? '#e58b29' : '#087e80') ?>"></span></div>
                                    <small>Đã đặt <b><?= (int)$dp['booked_guests'] ?></b> / <?= (int)$dp['capacity'] ?> chỗ (Còn <b><?= (int)$dp['remaining'] ?></b>)</small>
                                </td>
                                <td class="muted"><?= e($dp['note'] ?: '—') ?></td>
                                <td><span class="status <?= $sc ?>"><?= e($sl) ?></span></td>
                                <td>
                                    <div class="action-group">
                                        <?php if (!$isPast): ?>
                                            <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/tours/departures?tour_id=<?= (int)$tour['id'] ?>&edit_dep=<?= (int)$dp['id'] ?>">Sửa</a>
                                            <form method="post" action="<?= BASE_URL ?>/admin/tours/departures/toggle" style="display:inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
                                                <input type="hidden" name="id" value="<?= (int)$dp['id'] ?>">
                                                <button class="btn btn-sm btn-outline"><?= $dp['status'] === 'closed' ? 'Mở lại' : 'Đóng' ?></button>
                                            </form>
                                        <?php else: ?>
                                            <span class="muted" style="font-size:11.5px">Đã khóa theo ngày</span>
                                        <?php endif; ?>
                                        <?php if (is_admin()): ?>
                                            <form method="post" action="<?= BASE_URL ?>/admin/tours/departures/delete" style="display:inline" onsubmit="return confirm('Xóa đợt khởi hành này?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
                                                <input type="hidden" name="id" value="<?= (int)$dp['id'] ?>">
                                                <button class="btn btn-sm btn-danger-outline">Xóa</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!$departures): ?>
                    <div class="empty">Chưa có đợt khởi hành nào cho tour này. Hãy mở đợt đầu tiên ở form trên.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
