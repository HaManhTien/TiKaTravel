<?php $adminActive = 'tours'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">QUẢN LÝ LỊCH TRÌNH TOUR</div>
                <h1><?= e($tour['name']) ?></h1>
                <p><?= svg_icon('map-pin', 13) ?> <?= e($tour['destination']) ?> · <?= svg_icon('clock', 13) ?> <?= (int)$tour['days'] ?> ngày · Đã thiết lập <?= count($itineraries) ?> ngày lịch trình.</p>
            </div>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/tours"><?= svg_icon('arrow-left', 14) ?> Danh sách tour</a>
        </div>

        <form method="post" action="<?= BASE_URL ?>/admin/tours/itinerary/save" class="form-card admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
            <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">
            <h2 style="margin-top:0"><?= $editItem ? 'Chỉnh sửa Ngày ' . (int)$editItem['day_number'] : 'Thêm / Cập nhật lịch trình ngày' ?></h2>
            <div class="form-grid">
                <div>
                    <label>Ngày thứ *</label>
                    <input type="number" name="day_number" min="1" max="<?= max(14, (int)$tour['days']) ?>" value="<?= (int)($editItem['day_number'] ?? (count($itineraries) + 1)) ?>" required>
                </div>
                <div>
                    <label>Tiêu đề ngày *</label>
                    <input name="title" value="<?= e($editItem['title'] ?? '') ?>" required placeholder="VD: Đón sân bay – Tham quan phố cổ">
                </div>
                <div>
                    <label>Bữa ăn</label>
                    <input name="meals" value="<?= e($editItem['meals'] ?? 'Sáng, Trưa, Tối') ?>" placeholder="Sáng, Trưa, Tối">
                </div>
                <div>
                    <label>Lưu trú</label>
                    <input name="accommodation" value="<?= e($editItem['accommodation'] ?? '') ?>" placeholder="Khách sạn 4* trung tâm">
                </div>
                <div class="full">
                    <label>Nội dung hoạt động chi tiết *</label>
                    <textarea name="description" rows="3" required placeholder="Mô tả chi tiết lịch trình sáng, trưa, chiều, tối..."><?= e($editItem['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div style="margin-top:12px;display:flex;gap:10px">
                <button class="btn btn-primary"><?= $editItem ? 'Cập nhật ngày này' : 'Lưu lịch trình ngày' ?></button>
                <?php if ($editItem): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/tours/itinerary?tour_id=<?= (int)$tour['id'] ?>">Hủy sửa</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="panel">
            <h2>Lịch trình hiện tại (<?= count($itineraries) ?> ngày)</h2>
            <?php if ($itineraries): ?>
                <div class="timeline timeline-connected">
                    <?php foreach ($itineraries as $it): ?>
                        <div class="timeline-item">
                            <div class="timeline-day">Ngày <?= (int)$it['day_number'] ?></div>
                            <div class="timeline-content" style="flex:1">
                                <div style="display:flex;justify-content:space-between;gap:10px;align-items:start;flex-wrap:wrap">
                                    <h4 style="margin:0"><?= e($it['title']) ?></h4>
                                    <div class="action-group">
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/tours/itinerary?tour_id=<?= (int)$tour['id'] ?>&edit_day=<?= (int)$it['id'] ?>">Sửa</a>
                                        <form method="post" action="<?= BASE_URL ?>/admin/tours/itinerary/delete" style="display:inline" onsubmit="return confirm('Xóa lịch trình ngày này?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
                                            <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                            <button class="btn btn-sm btn-danger-outline">Xóa</button>
                                        </form>
                                    </div>
                                </div>
                                <p><?= nl2br(e($it['description'])) ?></p>
                                <div class="timeline-meta">
                                    <?php if (!empty($it['meals'])): ?><span><?= svg_icon('utensils', 13) ?> Bữa ăn: <?= e($it['meals']) ?></span><?php endif; ?>
                                    <?php if (!empty($it['accommodation'])): ?><span><?= svg_icon('hotel', 13) ?> Lưu trú: <?= e($it['accommodation']) ?></span><?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty">Tour này chưa có lịch trình chi tiết. Hãy thêm ngày đầu tiên ở biểu mẫu trên.</div>
            <?php endif; ?>
        </div>
    </div>
</section>
