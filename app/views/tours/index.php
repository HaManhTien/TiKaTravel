<?php
$activeFilterCount = 0;
foreach (['q', 'category_id', 'destination_id', 'departure_location', 'min_price', 'max_price', 'days'] as $fk) {
    if (!empty($filters[$fk])) {
        $activeFilterCount++;
    }
}
$wishlistIds = $wishlistIds ?? [];
$queryBase = $filters;
?>
<section class="page-banner page-banner-hero">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('compass', 13) ?> KHÁM PHÁ &amp; ĐẶT TOUR TRỰC TUYẾN</div>
        <h1>Tìm kiếm &amp; lọc hành trình</h1>
        <p>Hơn <?= (int)$totalTours ?> hành trình khắp Việt Nam và quốc tế — tự do lọc theo điểm đến, nơi khởi hành, thời lượng và ngân sách.</p>
    </div>
</section>

<div class="container filter-float-wrap">
    <form method="get" action="<?= BASE_URL ?>/tours" class="filter-card">
        <div class="filter-row-main">
            <div class="filter-field filter-search">
                <label>Từ khóa tìm kiếm</label>
                <div class="input-icon-wrap">
                    <span class="input-icon"><?= svg_icon('search', 17) ?></span>
                    <input name="q" value="<?= e($filters['q']) ?>" placeholder="Phú Quốc, Đà Lạt, Quy Nhơn, Thái Lan, Singapore...">
                </div>
            </div>
            <div class="filter-field">
                <label>Danh mục tour</label>
                <select name="category_id">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)$filters['category_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label>Điểm đến</label>
                <select name="destination_id">
                    <option value="">Tất cả điểm đến</option>
                    <?php foreach ($destinations as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= (int)$filters['destination_id'] === (int)$d['id'] ? 'selected' : '' ?>>
                            <?= e($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field filter-submit">
                <label>&nbsp;</label>
                <button class="btn btn-primary btn-filter-submit"><?= svg_icon('search', 15) ?> Tìm &amp; lọc</button>
            </div>
        </div>

        <div class="filter-row-sub filter-row-sub-5">
            <div class="filter-field">
                <label>Nơi khởi hành</label>
                <select name="departure_location">
                    <option value="">Mọi nơi khởi hành</option>
                    <?php foreach ($departures as $dep): ?>
                        <option value="<?= e($dep) ?>" <?= $filters['departure_location'] === $dep ? 'selected' : '' ?>><?= e($dep) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label>Thời lượng</label>
                <select name="days">
                    <option value="">Mọi thời lượng</option>
                    <option value="1-2" <?= $filters['days'] === '1-2' ? 'selected' : '' ?>>1 – 2 ngày</option>
                    <option value="3-4" <?= $filters['days'] === '3-4' ? 'selected' : '' ?>>3 – 4 ngày</option>
                    <option value="5+" <?= $filters['days'] === '5+' ? 'selected' : '' ?>>Từ 5 ngày trở lên</option>
                </select>
            </div>
            <div class="filter-field">
                <label>Ngân sách từ (VNĐ)</label>
                <input type="number" name="min_price" min="0" step="100000" value="<?= e($filters['min_price']) ?>" placeholder="VD: 1.500.000">
            </div>
            <div class="filter-field">
                <label>Ngân sách đến (VNĐ)</label>
                <input type="number" name="max_price" min="0" step="100000" value="<?= e($filters['max_price']) ?>" placeholder="VD: 8.000.000">
            </div>
            <div class="filter-field">
                <label>Sắp xếp theo</label>
                <select name="sort">
                    <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Phổ biến nhất</option>
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Giá thấp → cao</option>
                    <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Giá cao → thấp</option>
                    <option value="rating_desc" <?= $filters['sort'] === 'rating_desc' ? 'selected' : '' ?>>Đánh giá cao nhất</option>
                </select>
            </div>
        </div>
    </form>
</div>

<?php if (!empty($promotions)): ?>
<section class="container voucher-section">
    <div class="voucher-head">
        <span class="eyebrow" style="margin:0"><?= svg_icon('ticket', 14) ?> MÃ KHUYẾN MÃI ĐANG ÁP DỤNG</span>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
            <small class="muted">Nhấn vào mã để sao chép và dán khi đặt tour</small>
            <a class="text-link" href="<?= BASE_URL ?>/promotions">Xem tất cả (<?= count($promotions) ?>) <?= svg_icon('arrow-right', 13) ?></a>
        </div>
    </div>
    <div class="voucher-grid">
        <?php foreach (array_slice($promotions, 0, 4) as $p):
            $badgeText = $p['discount_type'] === 'percent'
                ? ('-' . (float)$p['discount_value'] . '%')
                : ('-' . number_format((float)$p['discount_value'] / 1000, 0, ',', '.') . 'K');
        ?>
            <button type="button" class="voucher-card" data-copy-code="<?= e($p['code']) ?>" title="Nhấn để sao chép mã <?= e($p['code']) ?>">
                <div class="voucher-badge"><?= e($badgeText) ?></div>
                <div class="voucher-info">
                    <div class="voucher-code-row">
                        <b><?= e($p['code']) ?></b>
                        <span class="voucher-copy-hint"><?= svg_icon('copy', 11) ?> Sao chép</span>
                    </div>
                    <div class="voucher-desc">
                        <?= !empty($p['tour_name']) ? e($p['tour_name']) : 'Áp dụng toàn bộ tour' ?>
                    </div>
                    <small class="muted">Đơn từ <?= money($p['min_order_amount']) ?> · HSD <?= format_date($p['end_date']) ?></small>
                </div>
            </button>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="section container" style="padding-top:28px">
    <div class="result-bar">
        <div>
            Tìm thấy <b><?= (int)$totalTours ?></b> hành trình phù hợp<?php if ($filters['q'] !== ''): ?> cho từ khóa <b>"<?= e($filters['q']) ?>"</b><?php endif; ?>
            <?php if ($totalPages > 1): ?>
                <span class="muted"> (Trang <?= (int)$page ?>/<?= (int)$totalPages ?>)</span>
            <?php endif; ?>
            <?php if ($activeFilterCount > 0): ?>
                <span class="filter-count-pill"><?= $activeFilterCount ?> tiêu chí lọc</span>
            <?php endif; ?>
        </div>
        <?php if ($activeFilterCount > 0 || $filters['sort'] !== 'popular'): ?>
            <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/tours">Đặt lại bộ lọc</a>
        <?php endif; ?>
    </div>

    <div class="tour-grid">
        <?php foreach ($tours as $tour):
            $saved = in_array((int)$tour['id'], $wishlistIds, true);
            $tDeps = $departureMap[(int)$tour['id']] ?? [];
        ?>
            <article class="tour-card">
                <div class="tour-thumb">
                    <a href="<?= BASE_URL ?>/tour?id=<?= (int)$tour['id'] ?>">
                        <img src="<?= e($tour['image']) ?>" alt="<?= e($tour['name']) ?>">
                    </a>
                    <span class="thumb-cat"><?= e($tour['category_name'] ?? 'Tour du lịch') ?></span>
                    <button type="button"
                            class="wish-btn <?= $saved ? 'is-saved' : '' ?>"
                            data-wishlist-tour="<?= (int)$tour['id'] ?>"
                            title="<?= $saved ? 'Bỏ khỏi yêu thích' : 'Lưu vào yêu thích' ?>">
                        <?= svg_icon($saved ? 'heart-fill' : 'heart', 16) ?>
                    </button>
                    <?php if (!empty($tour['promo_code'])): ?>
                        <span class="badge-promo badge-promo-bottom"><?= svg_icon('tag', 11) ?> <?= e($tour['promo_code']) ?></span>
                    <?php endif; ?>
                    <?php if ((int)$tour['review_count'] > 0): ?>
                        <span class="thumb-rating"><?= svg_icon('star', 12) ?> <?= number_format((float)$tour['avg_rating'], 1) ?> <span>(<?= (int)$tour['review_count'] ?>)</span></span>
                    <?php endif; ?>
                </div>
                <div class="tour-body">
                    <div class="tour-loc"><?= svg_icon('map-pin', 13) ?> <?= e($tour['destination']) ?></div>
                    <h3><a href="<?= BASE_URL ?>/tour?id=<?= (int)$tour['id'] ?>"><?= e($tour['name']) ?></a></h3>
                    <div class="tour-specs">
                        <span><?= svg_icon('clock', 13) ?> <?= (int)$tour['days'] ?> ngày</span>
                        <span><?= svg_icon('plane', 13) ?> Từ <?= e($tour['departure_location'] ?? 'TP.HCM') ?></span>
                    </div>
                    <div class="tour-dep-strip">
                        <span class="tour-dep-lbl"><?= svg_icon('calendar', 12) ?> Khởi hành sắp tới</span>
                        <?php if ($tDeps): ?>
                            <div class="tour-dep-chips">
                                <?php foreach ($tDeps as $dp): ?>
                                    <a class="dep-mini-chip <?= $dp['is_full'] ? 'is-full' : ($dp['remaining'] <= 5 ? 'is-low' : '') ?>"
                                       href="<?= BASE_URL ?>/tour?id=<?= (int)$tour['id'] ?>&dep=<?= (int)$dp['id'] ?>#booking"
                                       title="Ngày <?= format_date($dp['departure_date']) ?> · <?= $dp['is_full'] ? 'Đã đầy chỗ' : ('Còn ' . $dp['remaining'] . '/' . $dp['capacity'] . ' chỗ') ?>">
                                        <b><?= format_date($dp['departure_date'], 'd/m') ?></b>
                                        <small><?= $dp['is_full'] ? 'Hết chỗ' : ('Còn ' . $dp['remaining']) ?></small>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="tour-dep-empty">Khởi hành linh hoạt theo yêu cầu</div>
                        <?php endif; ?>
                    </div>
                    <div class="tour-footer">
                        <div class="tour-price"><?= money($tour['price']) ?> <small>/ khách</small></div>
                        <a class="tour-cta" href="<?= BASE_URL ?>/tour?id=<?= (int)$tour['id'] ?>">Chi tiết <?= svg_icon('arrow-right', 13) ?></a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($p = 1; $p <= $totalPages; $p++):
                $qParams = array_filter($queryBase + ['page' => $p], static fn($v) => $v !== '' && $v !== 0);
            ?>
                <a class="page-btn <?= $p === $page ? 'is-active' : '' ?>" href="<?= BASE_URL ?>/tours?<?= e(http_build_query($qParams)) ?>">
                    <?= $p ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>

    <?php if (!$tours): ?>
        <div class="empty">
            <b>Không tìm thấy tour nào khớp bộ lọc hiện tại.</b>
            <p class="muted" style="margin:8px 0 14px">Hãy thử nới lỏng khoảng giá, đổi điểm đến hoặc xóa bớt từ khóa.</p>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/tours">Xem toàn bộ tour</a>
        </div>
    <?php endif; ?>
</section>
