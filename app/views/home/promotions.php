<?php
$today = date('Y-m-d');
$hasFilter = ($filters['q'] !== '' || $filters['scope'] !== '' || $filters['type'] !== '' || $filters['sort'] !== 'best');
?>
<section class="page-banner page-banner-hero">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('ticket', 13) ?> KHO VOUCHER &amp; ƯU ĐÃI TIKATRAVEL</div>
        <h1>Tất cả mã khuyến mãi đang mở</h1>
        <p>Sưu tầm và sao chép ngay các mã giảm giá tốt nhất từ TiKaTravel để áp dụng trực tiếp khi đặt tour trực tuyến.</p>

        <div class="promo-hero-pills">
            <span><?= svg_icon('sparkles', 14) ?> <b><?= (int)$stats['available'] ?></b> mã sẵn sàng sử dụng</span>
            <span><?= svg_icon('compass', 14) ?> <b><?= (int)$stats['sitewide'] ?></b> mã áp dụng mọi tour</span>
            <span><?= svg_icon('tag', 14) ?> <b><?= (int)$stats['specific'] ?></b> ưu đãi riêng theo tour</span>
            <?php if ((int)$stats['max_percent'] > 0): ?>
                <span><?= svg_icon('wallet', 14) ?> Giảm tối đa đến <b><?= (int)$stats['max_percent'] ?>%</b></span>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="container filter-float-wrap">
    <form method="get" action="<?= BASE_URL ?>/promotions" class="filter-card">
        <div class="promo-filter-row">
            <div class="filter-field">
                <label>Tìm mã hoặc chương trình ưu đãi</label>
                <div class="input-icon-wrap">
                    <span class="input-icon"><?= svg_icon('search', 16) ?></span>
                    <input name="q" value="<?= e($filters['q']) ?>" placeholder="Nhập mã (VD: SUMMER15), tên chương trình hoặc tên tour...">
                </div>
            </div>
            <div class="filter-field">
                <label>Phạm vi áp dụng</label>
                <select name="scope">
                    <option value="">Tất cả phạm vi</option>
                    <option value="all_tours" <?= $filters['scope'] === 'all_tours' ? 'selected' : '' ?>>Áp dụng mọi tour</option>
                    <option value="specific_tour" <?= $filters['scope'] === 'specific_tour' ? 'selected' : '' ?>>Ưu đãi riêng theo tour</option>
                </select>
            </div>
            <div class="filter-field">
                <label>Loại giảm giá</label>
                <select name="type">
                    <option value="">Tất cả loại giảm</option>
                    <option value="percent" <?= $filters['type'] === 'percent' ? 'selected' : '' ?>>Giảm theo phần trăm (%)</option>
                    <option value="fixed" <?= $filters['type'] === 'fixed' ? 'selected' : '' ?>>Giảm tiền trực tiếp (VNĐ)</option>
                </select>
            </div>
            <div class="filter-field">
                <label>Sắp xếp</label>
                <select name="sort">
                    <option value="best" <?= $filters['sort'] === 'best' ? 'selected' : '' ?>>Ưu đãi hấp dẫn nhất</option>
                    <option value="expiring" <?= $filters['sort'] === 'expiring' ? 'selected' : '' ?>>Sắp hết hạn trước</option>
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                </select>
            </div>
            <div class="filter-field">
                <label>&nbsp;</label>
                <div class="filter-actions">
                    <button class="btn btn-primary btn-filter-submit"><?= svg_icon('search', 15) ?> Lọc mã</button>
                    <?php if ($hasFilter): ?>
                        <a class="btn btn-outline btn-reset-link" href="<?= BASE_URL ?>/promotions">Đặt lại</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="promo-quick-pills">
            <a class="qpill <?= ($filters['scope'] === '' && $filters['type'] === '') ? 'active' : '' ?>" href="<?= BASE_URL ?>/promotions">
                Tất cả <b><?= (int)$stats['total'] ?></b>
            </a>
            <a class="qpill <?= $filters['scope'] === 'all_tours' ? 'active' : '' ?>" href="<?= BASE_URL ?>/promotions?scope=all_tours">
                Áp dụng toàn bộ tour <b><?= (int)$stats['sitewide'] ?></b>
            </a>
            <a class="qpill <?= $filters['scope'] === 'specific_tour' ? 'active' : '' ?>" href="<?= BASE_URL ?>/promotions?scope=specific_tour">
                Ưu đãi tour riêng <b><?= (int)$stats['specific'] ?></b>
            </a>
            <a class="qpill <?= $filters['type'] === 'percent' ? 'active' : '' ?>" href="<?= BASE_URL ?>/promotions?type=percent">
                Giảm theo %
            </a>
            <a class="qpill <?= $filters['type'] === 'fixed' ? 'active' : '' ?>" href="<?= BASE_URL ?>/promotions?type=fixed">
                Giảm tiền mặt (VNĐ)
            </a>
        </div>
    </form>
</div>

<section class="section container" style="padding-top:34px">
    <div class="result-bar">
        <div>
            Hiển thị <b><?= count($promotions) ?></b> mã khuyến mãi phù hợp
            <?php if ($hasFilter): ?>
                <span class="filter-count-pill">Đang áp dụng bộ lọc</span>
            <?php endif; ?>
        </div>
        <a class="text-link" href="<?= BASE_URL ?>/tours">Khám phá danh sách tour <?= svg_icon('arrow-right', 14) ?></a>
    </div>

    <?php if ($promotions): ?>
        <div class="promo-catalog-grid">
            <?php foreach ($promotions as $p):
                $isPercent = $p['discount_type'] === 'percent';
                $badgeBig = $isPercent
                    ? ('-' . rtrim(rtrim(number_format((float)$p['discount_value'], 1, '.', ''), '0'), '.') . '%')
                    : ('-' . number_format((float)$p['discount_value'] / 1000, 0, ',', '.') . 'K');
                $limit = max(1, (int)$p['usage_limit']);
                $used = min($limit, max(0, (int)$p['used_count']));
                $remaining = max(0, $limit - $used);
                $usedPct = min(100, (int)round(($used / $limit) * 100));

                $isUpcoming = $today < $p['start_date'];
                $isSoldOut = $remaining <= 0;
                $daysLeft = (int)floor((strtotime($p['end_date']) - strtotime($today)) / 86400);
                $isExpiringSoon = !$isUpcoming && !$isSoldOut && $daysLeft >= 0 && $daysLeft <= 7;

                $statusText = $isSoldOut ? 'Đã hết lượt' : ($isUpcoming ? 'Sắp áp dụng' : ($isExpiringSoon ? 'Sắp hết hạn' : 'Đang áp dụng'));
                $statusClass = $isSoldOut ? 'status-cancelled' : ($isUpcoming ? 'status-info' : ($isExpiringSoon ? 'status-pending' : 'status-completed'));
                $applyUrl = !empty($p['tour_id'])
                    ? (BASE_URL . '/tour?id=' . (int)$p['tour_id'] . '#booking')
                    : (BASE_URL . '/tours');
            ?>
                <article class="promo-ticket <?= $isSoldOut ? 'is-soldout' : '' ?> <?= !empty($p['tour_id']) ? 'is-tour-only' : '' ?>">
                    <div class="promo-ticket-stub">
                        <span class="promo-stub-type"><?= $isPercent ? 'GIẢM PHẦN TRĂM' : 'GIẢM TRỰC TIẾP' ?></span>
                        <strong class="promo-stub-val"><?= e($badgeBig) ?></strong>
                        <?php if ($isPercent && !empty($p['max_discount']) && (float)$p['max_discount'] > 0): ?>
                            <span class="promo-stub-cap">Tối đa <?= money($p['max_discount']) ?></span>
                        <?php elseif (!$isPercent): ?>
                            <span class="promo-stub-cap"><?= money($p['discount_value']) ?></span>
                        <?php else: ?>
                            <span class="promo-stub-cap">Không giới hạn trần</span>
                        <?php endif; ?>
                        <span class="promo-stub-scope">
                            <?= !empty($p['tour_id']) ? 'Tour chỉ định' : 'Toàn hệ thống' ?>
                        </span>
                    </div>

                    <div class="promo-ticket-body">
                        <div class="promo-ticket-top">
                            <div class="promo-code-group">
                                <span class="promo-code-pill"><?= svg_icon('tag', 12) ?> <?= e($p['code']) ?></span>
                                <span class="status <?= $statusClass ?>"><?= e($statusText) ?></span>
                            </div>
                            <?php if (!$isSoldOut): ?>
                                <button type="button" class="promo-copy-btn" data-copy-code="<?= e($p['code']) ?>" title="Sao chép mã <?= e($p['code']) ?>">
                                    <?= svg_icon('copy', 13) ?> <span>Sao chép</span>
                                </button>
                            <?php endif; ?>
                        </div>

                        <h3 class="promo-ticket-title"><?= e($p['name']) ?></h3>
                        <?php if (!empty($p['description'])): ?>
                            <p class="promo-ticket-desc"><?= e($p['description']) ?></p>
                        <?php endif; ?>

                        <div class="promo-ticket-meta">
                            <div>
                                <?= svg_icon('wallet', 13) ?>
                                <span>Đơn tối thiểu: <b><?= (float)$p['min_order_amount'] > 0 ? money($p['min_order_amount']) : 'Không yêu cầu' ?></b></span>
                            </div>
                            <div>
                                <?= svg_icon('compass', 13) ?>
                                <?php if (!empty($p['tour_id']) && !empty($p['tour_name'])): ?>
                                    <span>Áp dụng: <a class="text-link" style="font-size:12.5px" href="<?= BASE_URL ?>/tour?id=<?= (int)$p['tour_id'] ?>"><?= e($p['tour_name']) ?></a></span>
                                <?php else: ?>
                                    <span>Áp dụng: <b>Tất cả các tour trên TiKaTravel</b></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?= svg_icon('calendar', 13) ?>
                                <span>
                                    Hiệu lực: <b><?= format_date($p['start_date']) ?> – <?= format_date($p['end_date']) ?></b>
                                    <?php if ($isExpiringSoon): ?>
                                        <em class="promo-urgent-tag">Còn <?= $daysLeft === 0 ? 'hôm nay' : ($daysLeft . ' ngày') ?></em>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <div class="promo-ticket-foot">
                            <div class="promo-usage-box">
                                <div class="promo-usage-label">
                                    <span>Đã dùng <?= $used ?>/<?= $limit ?> lượt</span>
                                    <b><?= $isSoldOut ? 'Hết lượt' : ('Còn ' . $remaining . ' lượt') ?></b>
                                </div>
                                <div class="promo-usage-track">
                                    <span style="width:<?= $usedPct ?>%;background:<?= $usedPct >= 85 ? '#d9534f' : ($usedPct >= 55 ? '#e68a24' : 'var(--teal)') ?>"></span>
                                </div>
                            </div>

                            <?php if (!$isSoldOut): ?>
                                <a class="btn btn-sm btn-primary" href="<?= $applyUrl ?>">
                                    <?= !empty($p['tour_id']) ? 'Đặt tour này' : 'Dùng mã ngay' ?> <?= svg_icon('arrow-right', 13) ?>
                                </a>
                            <?php else: ?>
                                <span class="btn btn-sm btn-outline" style="opacity:.55;pointer-events:none">Đã hết lượt</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty">
            <b>Không tìm thấy mã khuyến mãi nào phù hợp với bộ lọc hiện tại.</b>
            <p class="muted" style="margin:8px 0 14px">Hãy đặt lại bộ lọc để xem toàn bộ các chương trình ưu đãi đang mở tại TiKaTravel.</p>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/promotions">Xem tất cả mã khuyến mãi</a>
        </div>
    <?php endif; ?>

    <!-- Hướng dẫn sử dụng mã khuyến mãi -->
    <div class="promo-guide-strip">
        <div class="promo-guide-head">
            <span class="eyebrow" style="margin:0"><?= svg_icon('info', 13) ?> HƯỚNG DẪN ÁP DỤNG MÃ GIẢM GIÁ</span>
            <h2>Chỉ 3 bước đơn giản để nhận ưu đãi ngay</h2>
        </div>
        <div class="promo-guide-steps">
            <div class="promo-guide-step">
                <span class="promo-step-num">01</span>
                <div>
                    <b>Chọn &amp; sao chép mã</b>
                    <p>Nhấn nút <em>Sao chép</em> trên mã khuyến mãi phù hợp với tour và giá trị đơn dự kiến của bạn.</p>
                </div>
            </div>
            <div class="promo-guide-step">
                <span class="promo-step-num">02</span>
                <div>
                    <b>Chọn tour &amp; ngày khởi hành</b>
                    <p>Mở trang chi tiết tour bạn muốn đi, chọn đợt khởi hành và số lượng người lớn / trẻ em.</p>
                </div>
            </div>
            <div class="promo-guide-step">
                <span class="promo-step-num">03</span>
                <div>
                    <b>Dán mã &amp; áp dụng tức thì</b>
                    <p>Dán mã vào ô <em>Mã khuyến mãi</em> ở khung đặt tour để hệ thống tự tính số tiền giảm ngay lập tức.</p>
                </div>
            </div>
        </div>
    </div>
</section>
