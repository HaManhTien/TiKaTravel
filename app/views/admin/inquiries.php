<?php $adminActive = 'inquiries'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">CHĂM SÓC KHÁCH HÀNG · TƯ VẤN TOUR</div>
                <h1>Yêu cầu tư vấn từ khách hàng (<?= count($inquiries) ?>)</h1>
                <p>Tiếp nhận tin nhắn gửi từ trang Liên hệ, ghi chú nội dung đã tư vấn và cập nhật tiến độ xử lý.</p>
            </div>
        </div>

        <div class="quick-filter-pills">
            <a class="qpill <?= $activeStatus === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/inquiries">Tất cả</a>
            <a class="qpill <?= $activeStatus === 'new' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/inquiries?status=new">Mới tiếp nhận</a>
            <a class="qpill <?= $activeStatus === 'processing' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/inquiries?status=processing">Đang tư vấn</a>
            <a class="qpill <?= $activeStatus === 'resolved' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/inquiries?status=resolved">Đã xử lý</a>
        </div>

        <?php if ($inquiries): ?>
            <div class="rec-list" style="margin-top:0">
                <?php foreach ($inquiries as $inq):
                    [$il, $ic] = inquiry_status_label($inq['status']);
                ?>
                    <div class="rec-card">
                        <div class="rec-card-head">
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                                <b>#<?= (int)$inq['id'] ?> · <?= e($inq['name']) ?></b>
                                <span class="tag"><?= e(inquiry_topic_label($inq['topic'])) ?></span>
                                <span class="status <?= $ic ?>"><?= e($il) ?></span>
                            </div>
                            <small class="muted">Gửi lúc <?= format_date($inq['created_at'], 'd/m/Y H:i') ?></small>
                        </div>

                        <div class="muted" style="margin-bottom:8px">
                            <?= svg_icon('phone', 13) ?> <?= e($inq['phone'] ?: '—') ?> &nbsp;·&nbsp;
                            <?= svg_icon('mail', 13) ?> <?= e($inq['email'] ?: '—') ?>
                            <?php if (!empty($inq['handler_name'])): ?>
                                &nbsp;·&nbsp; Phụ trách: <b><?= e($inq['handler_name']) ?></b>
                            <?php endif; ?>
                        </div>

                        <p style="background:var(--surface);padding:12px 14px;border-radius:9px;margin:8px 0 14px">
                            <?= nl2br(e($inq['message'])) ?>
                        </p>

                        <form method="post" action="<?= BASE_URL ?>/admin/inquiries/update" class="inquiry-update-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                            <input name="staff_note" value="<?= e($inq['staff_note'] ?? '') ?>" placeholder="Ghi chú nội dung đã liên hệ / báo giá cho khách...">
                            <select name="status">
                                <option value="new" <?= $inq['status'] === 'new' ? 'selected' : '' ?>>Mới tiếp nhận</option>
                                <option value="processing" <?= $inq['status'] === 'processing' ? 'selected' : '' ?>>Đang tư vấn</option>
                                <option value="resolved" <?= $inq['status'] === 'resolved' ? 'selected' : '' ?>>Đã xử lý xong</option>
                            </select>
                            <button class="btn btn-sm btn-primary">Lưu xử lý</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">Chưa có yêu cầu tư vấn nào trong mục này.</div>
        <?php endif; ?>
    </div>
</section>
