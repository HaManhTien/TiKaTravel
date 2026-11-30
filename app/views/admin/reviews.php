<?php $adminActive = 'reviews'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">CHĂM SÓC KHÁCH HÀNG · KIỂM DUYỆT ĐÁNH GIÁ</div>
                <h1>Đánh giá tour của khách hàng (<?= count($reviews) ?>)</h1>
                <p>Theo dõi phản hồi trải nghiệm từ khách hàng đã đi tour và gỡ bỏ đánh giá spam/không phù hợp.</p>
            </div>
        </div>

        <form method="get" action="<?= BASE_URL ?>/admin/reviews" class="filter-bar compact-filter compact-filter-3">
            <div class="filter-field filter-wide">
                <label>Tìm kiếm</label>
                <input name="q" value="<?= e($q) ?>" placeholder="Tên khách, tên tour, nội dung đánh giá...">
            </div>
            <div class="filter-field">
                <label>Số sao</label>
                <select name="rating">
                    <option value="0">Tất cả mức sao</option>
                    <?php for ($s = 5; $s >= 1; $s--): ?>
                        <option value="<?= $s ?>" <?= (int)$rating === $s ? 'selected' : '' ?>><?= $s ?> sao</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary">Lọc</button>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/reviews">Đặt lại</a>
            </div>
        </form>

        <div class="panel">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Khách hàng</th><th>Tour</th><th>Đánh giá</th><th>Nội dung nhận xét</th><th>Ngày gửi</th><th>Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $r): ?>
                            <tr>
                                <td>
                                    <b><?= e($r['customer_name']) ?></b>
                                    <div class="muted"><?= e($r['customer_email']) ?></div>
                                </td>
                                <td>
                                    <a class="text-link" href="<?= BASE_URL ?>/tour?id=<?= (int)$r['tour_id'] ?>#reviews"><?= e($r['tour_name']) ?></a>
                                </td>
                                <td class="cell-nowrap"><span class="rating-stars"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></span></td>
                                <td class="wrap-cell"><?= nl2br(e($r['content'])) ?></td>
                                <td class="cell-nowrap"><?= format_date($r['created_at']) ?></td>
                                <td>
                                    <form method="post" action="<?= BASE_URL ?>/admin/reviews/delete" onsubmit="return confirm('Xóa đánh giá này?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button class="btn btn-sm btn-danger-outline">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!$reviews): ?><div class="empty">Không có đánh giá nào phù hợp.</div><?php endif; ?>
            </div>
        </div>
    </div>
</section>
