<?php
$adminActive = 'promotions';
$formVal = $editPromo ?: ($prefill ?: []);
?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">QUẢN LÝ CHƯƠNG TRÌNH KHUYẾN MÃI</div>
                <h1>Quản lý khuyến mãi &amp; mã giảm giá</h1>
                <p>Tạo chương trình ưu đãi toàn hệ thống hoặc theo từng tour (có thể khởi tạo trực tiếp từ Đề xuất tối ưu AI).</p>
            </div>
            <?php if ($editPromo || $prefill): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/promotions">+ Tạo mã mới</a>
            <?php endif; ?>
        </div>

        <?php if ($prefill): ?>
            <div class="ai-intro" style="margin-bottom:18px">
                <div class="ai-icon"><?= svg_icon('sparkles', 20) ?></div>
                <div>
                    <b>Đang khởi tạo khuyến mãi từ Đề xuất tối ưu AI</b>
                    <p>Hệ thống đã điền sẵn thông số gợi ý dựa trên kết quả dự báo nhu cầu. Kiểm tra và nhấn lưu để kích hoạt ngay.</p>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/admin/promotions/save" class="form-card admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)($editPromo['id'] ?? 0) ?>">
            <input type="hidden" name="rec_id" value="<?= (int)($prefill['rec_id'] ?? 0) ?>">
            <h2 style="margin-top:0"><?= $editPromo ? 'Chỉnh sửa mã ' . e($editPromo['code']) : 'Thêm khuyến mãi mới' ?></h2>
            <div class="form-grid">
                <div>
                    <label>Mã khuyến mãi *</label>
                    <input name="code" value="<?= e($formVal['code'] ?? '') ?>" required placeholder="VD: SUMMER15" style="text-transform:uppercase">
                </div>
                <div>
                    <label>Tên chương trình *</label>
                    <input name="name" value="<?= e($formVal['name'] ?? '') ?>" required placeholder="VD: Ưu đãi hè giảm 15%">
                </div>
                <div>
                    <label>Loại giảm giá</label>
                    <select name="discount_type">
                        <option value="percent" <?= ($formVal['discount_type'] ?? 'percent') === 'percent' ? 'selected' : '' ?>>Theo phần trăm (%)</option>
                        <option value="fixed" <?= ($formVal['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Số tiền cố định (VNĐ)</option>
                    </select>
                </div>
                <div>
                    <label>Giá trị giảm (% hoặc VNĐ) *</label>
                    <input type="number" name="discount_value" value="<?= e($formVal['discount_value'] ?? 10) ?>" min="1" step="any" required>
                </div>
                <div>
                    <label>Đơn hàng tối thiểu (VNĐ)</label>
                    <input type="number" name="min_order_amount" value="<?= e($formVal['min_order_amount'] ?? 0) ?>" min="0" step="100000">
                </div>
                <div>
                    <label>Giảm tối đa (VNĐ, dùng cho loại %)</label>
                    <input type="number" name="max_discount" value="<?= e($formVal['max_discount'] ?? '') ?>" min="0" step="50000" placeholder="Để trống nếu không giới hạn">
                </div>
                <div>
                    <label>Phạm vi áp dụng tour</label>
                    <select name="tour_id">
                        <option value="">Toàn bộ tour trong hệ thống</option>
                        <?php foreach ($tours as $t): ?>
                            <option value="<?= (int)$t['id'] ?>" <?= (int)($formVal['tour_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>>
                                <?= e($t['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Giới hạn lượt dùng *</label>
                    <input type="number" name="usage_limit" value="<?= (int)($formVal['usage_limit'] ?? 100) ?>" min="1" required>
                </div>
                <div>
                    <label>Ngày bắt đầu *</label>
                    <input type="date" name="start_date" value="<?= e($formVal['start_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div>
                    <label>Ngày kết thúc *</label>
                    <input type="date" name="end_date" value="<?= e($formVal['end_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" required>
                </div>
                <div>
                    <label>Trạng thái</label>
                    <select name="status">
                        <option value="active" <?= ($formVal['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang áp dụng</option>
                        <option value="inactive" <?= ($formVal['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                    </select>
                </div>
                <div class="full">
                    <label>Mô tả điều kiện</label>
                    <textarea name="description" rows="2"><?= e($formVal['description'] ?? '') ?></textarea>
                </div>
            </div>
            <button class="btn btn-primary" style="margin-top:12px"><?= $editPromo ? 'Cập nhật khuyến mãi' : 'Lưu khuyến mãi' ?></button>
        </form>

        <div class="panel">
            <h2>Danh sách khuyến mãi (<?= count($promotions) ?>)</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Mã</th><th>Chương trình &amp; Phạm vi</th><th>Mức giảm</th><th>Lượt dùng</th><th>Hiệu lực</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($promotions as $p): ?>
                            <tr>
                                <td class="cell-nowrap"><code><b><?= e($p['code']) ?></b></code></td>
                                <td>
                                    <b><?= e($p['name']) ?></b>
                                    <div class="muted"><?= !empty($p['tour_name']) ? 'Tour: ' . e($p['tour_name']) : 'Áp dụng mọi tour' ?> · Tối thiểu <?= money($p['min_order_amount']) ?></div>
                                </td>
                                <td class="cell-nowrap">
                                    <b style="color:var(--teal-dark)"><?= $p['discount_type'] === 'percent' ? ((float)$p['discount_value'] . '%') : money($p['discount_value']) ?></b>
                                    <?php if ($p['discount_type'] === 'percent' && !empty($p['max_discount'])): ?>
                                        <div class="muted">Tối đa <?= money($p['max_discount']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-nowrap"><?= (int)$p['used_count'] ?> / <?= (int)$p['usage_limit'] ?></td>
                                <td class="cell-nowrap"><?= format_date($p['start_date']) ?> → <?= format_date($p['end_date']) ?></td>
                                <td><span class="status <?= $p['status'] === 'active' ? 'status-completed' : 'status-cancelled' ?>"><?= $p['status'] === 'active' ? 'Hoạt động' : 'Tạm ngưng' ?></span></td>
                                <td>
                                    <div class="action-group">
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/promotions?edit_id=<?= (int)$p['id'] ?>">Sửa</a>
                                        <form method="post" action="<?= BASE_URL ?>/admin/promotions/toggle" style="display:inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                            <button class="btn btn-sm btn-outline"><?= $p['status'] === 'active' ? 'Tắt' : 'Bật' ?></button>
                                        </form>
                                        <form method="post" action="<?= BASE_URL ?>/admin/promotions/delete" style="display:inline" onsubmit="return confirm('Xóa khuyến mãi này?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                            <button class="btn btn-sm btn-danger-outline">Xóa</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
