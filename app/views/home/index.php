<?php
$heroSlides = [];
foreach ($destinations as $dest) {
    if (!empty($dest['image'])) {
        $heroSlides[] = [
            'id' => (int)$dest['id'],
            'name' => $dest['name'],
            'short' => trim(explode(',', explode('–', $dest['name'])[0])[0]),
            'region' => $dest['region'] ?: 'Việt Nam',
            'desc' => $dest['description'] ?: 'Hành trình khám phá thiên nhiên và văn hóa đặc sắc.',
            'image' => $dest['image'],
        ];
    }
}
$heroSlides = array_slice($heroSlides, 0, 6);
if (!$heroSlides) {
    $heroSlides = [
        ['id' => 0, 'name' => 'Phú Quốc, Kiên Giang', 'short' => 'Phú Quốc', 'region' => 'Miền Nam', 'desc' => 'Đảo ngọc biển xanh, cát trắng và hoàng hôn rực rỡ.', 'image' => 'https://images.unsplash.com/photo-1510414842594-a61c69b5ae57?w=1800'],
    ];
}
$firstSlide = $heroSlides[0];
$wishlistIds = $wishlistIds ?? [];
?>
<section class="hero hero-slider" id="heroSlider">
    <div class="hero-slides" aria-hidden="true">
        <?php foreach ($heroSlides as $idx => $slide): ?>
            <div class="hero-slide <?= $idx === 0 ? 'is-active' : '' ?>"
                 data-slide-index="<?= $idx ?>"
                 data-name="<?= e($slide['name']) ?>"
                 data-region="<?= e($slide['region']) ?>"
                 data-desc="<?= e($slide['desc']) ?>"
                 data-href="<?= $slide['id'] > 0 ? (BASE_URL . '/tours?destination_id=' . $slide['id']) : (BASE_URL . '/tours?q=' . urlencode($slide['short'])) ?>">
                <img src="<?= e($slide['image']) ?>" alt="<?= e($slide['name']) ?>">
            </div>
        <?php endforeach; ?>
    </div>
    <div class="hero-scrim" aria-hidden="true"></div>

    <div class="container hero-content hero-slider-inner">
        <div class="hero-copy">
            <div class="hero-badge"><?= svg_icon('sparkles', 14) ?> KHÁM PHÁ VIỆT NAM &amp; QUỐC TẾ CÙNG TIKATRAVEL</div>
            <h1>Thế giới rộng lớn.<br><span>Hãy đi và khám phá.</span></h1>
            <p>Chọn hành trình tinh chọn, tận hưởng dịch vụ chu đáo và lưu giữ trọn vẹn từng khoảnh khắc đáng nhớ trên mọi cung đường.</p>
            <form class="search-box" action="<?= BASE_URL ?>/tours">
                <span class="search-box-ico"><?= svg_icon('search', 20) ?></span>
                <input name="q" placeholder="Bạn muốn đi đâu? (Phú Quốc, Đà Lạt, Quy Nhơn, Thái Lan, Singapore...)">
                <button class="btn btn-primary">Tìm tour ngay</button>
            </form>
            <div class="hero-quick-tags">
                <span>Điểm đến nổi bật:</span>
                <?php foreach (array_slice($destinations, 0, 6) as $qd): ?>
                    <a href="<?= BASE_URL ?>/tours?destination_id=<?= (int)$qd['id'] ?>"><?= e(trim(explode(',', explode('–', $qd['name'])[0])[0])) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="hero-trust-row">
                <div><?= svg_icon('check-circle', 15) ?> 24+ tour chọn lọc khắp 3 miền &amp; quốc tế</div>
                <div><?= svg_icon('shield', 15) ?> Thanh toán payOS tự động · Giá trẻ em giảm 30%</div>
                <div><?= svg_icon('heart', 15) ?> Tư vấn tận tâm 24/7</div>
            </div>
        </div>

        <div class="hero-spot-wrap">
            <a class="hero-spot-card" id="heroSpotLink" href="<?= $firstSlide['id'] > 0 ? (BASE_URL . '/tours?destination_id=' . $firstSlide['id']) : (BASE_URL . '/tours') ?>">
                <div class="hero-spot-top">
                    <span class="hero-spot-label"><?= svg_icon('map-pin', 13) ?> <span id="heroSpotRegion"><?= e($firstSlide['region']) ?></span></span>
                    <span class="hero-spot-counter" id="heroSpotCounter">01 / <?= str_pad((string)count($heroSlides), 2, '0', STR_PAD_LEFT) ?></span>
                </div>
                <strong id="heroSpotName"><?= e($firstSlide['name']) ?></strong>
                <p id="heroSpotDesc"><?= e($firstSlide['desc']) ?></p>
                <span class="hero-spot-cta">Khám phá điểm đến này <?= svg_icon('arrow-right', 14) ?></span>
            </a>

            <div class="hero-controls">
                <div class="hero-dots" role="tablist" aria-label="Chọn địa danh">
                    <?php foreach ($heroSlides as $idx => $slide): ?>
                        <button type="button"
                                class="hero-dot <?= $idx === 0 ? 'is-active' : '' ?>"
                                data-goto="<?= $idx ?>"
                                title="<?= e($slide['name']) ?>">
                            <span><?= e($slide['short']) ?></span>
                            <i class="hero-dot-bar"></i>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="hero-arrows">
                    <button type="button" class="hero-nav-btn" id="heroPrev" aria-label="Địa danh trước"><?= svg_icon('chevron-left', 18) ?></button>
                    <button type="button" class="hero-nav-btn" id="heroNext" aria-label="Địa danh tiếp theo"><?= svg_icon('chevron-right', 18) ?></button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($promotions)): ?>
<section class="container voucher-section" style="margin-top:30px">
    <div class="voucher-head">
        <span class="eyebrow" style="margin:0"><?= svg_icon('ticket', 14) ?> ƯU ĐÃI NỔI BẬT HÔM NAY</span>
        <a class="text-link" href="<?= BASE_URL ?>/promotions">Xem tất cả mã khuyến mãi (<?= count($promotions) ?>) <?= svg_icon('arrow-right', 14) ?></a>
    </div>
    <div class="voucher-grid">
        <?php foreach (array_slice($promotions, 0, 4) as $p):
            $badgeText = $p['discount_type'] === 'percent'
                ? ('-' . (float)$p['discount_value'] . '%')
                : ('-' . number_format((float)$p['discount_value'] / 1000, 0, ',', '.') . 'K');
        ?>
            <button type="button" class="voucher-card" data-copy-code="<?= e($p['code']) ?>">
                <div class="voucher-badge"><?= e($badgeText) ?></div>
                <div class="voucher-info">
                    <div class="voucher-code-row">
                        <b><?= e($p['code']) ?></b>
                        <span class="voucher-copy-hint"><?= svg_icon('copy', 11) ?> Sao chép</span>
                    </div>
                    <div class="voucher-desc"><?= e($p['name']) ?></div>
                    <small class="muted">Đơn từ <?= money($p['min_order_amount']) ?></small>
                </div>
            </button>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="section container">
    <div class="section-heading">
        <div>
            <div class="eyebrow">ĐƯỢC YÊU THÍCH NHẤT</div>
            <h2>Khám phá hành trình nổi bật</h2>
            <p>Những tour du lịch được đánh giá cao và lựa chọn nhiều nhất tại TiKaTravel.</p>
        </div>
        <a class="text-link" href="<?= BASE_URL ?>/tours">Xem tất cả tour <?= svg_icon('arrow-right', 14) ?></a>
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
                    <span class="thumb-cat"><?= e($tour['category_name'] ?? 'Khám phá') ?></span>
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
</section>

<?php if (!empty($destinations)): ?>
<section class="section container" style="padding-top:0">
    <div class="section-heading">
        <div>
            <div class="eyebrow">ĐIỂM ĐẾN HẤP DẪN</div>
            <h2>Khám phá khắp Việt Nam &amp; Quốc tế</h2>
            <p>Lọc nhanh hành trình theo các tọa độ du lịch hàng đầu.</p>
        </div>
        <a class="text-link" href="<?= BASE_URL ?>/tours">Khám phá toàn bộ điểm đến <?= svg_icon('arrow-right', 14) ?></a>
    </div>
    <div class="dest-grid">
        <?php foreach (array_slice($destinations, 0, 12) as $dest): ?>
            <a class="dest-card" href="<?= BASE_URL ?>/tours?destination_id=<?= (int)$dest['id'] ?>">
                <img src="<?= e($dest['image'] ?: 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=800') ?>" alt="<?= e($dest['name']) ?>">
                <div class="dest-overlay">
                    <small><?= e($dest['region']) ?></small>
                    <div class="dest-title-row">
                        <b><?= e($dest['name']) ?></b>
                        <span class="dest-arrow"><?= svg_icon('arrow-right', 15) ?></span>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="feature-band">
    <div class="container feature-grid">
        <div>
            <span class="eyebrow">VÌ SAO CHỌN TIKATRAVEL</span>
            <h2>Mỗi chuyến đi,<br>một trải nghiệm đẳng cấp.</h2>
            <p class="muted" style="margin-top:10px;line-height:1.7">Cam kết dịch vụ lữ hành chọn lọc, chi phí minh bạch và đội ngũ chăm sóc đồng hành suốt chuyến đi.</p>
        </div>
        <div class="feature">
            <div class="feature-ico"><?= svg_icon('compass', 20) ?></div>
            <b>Hành trình chọn lọc</b>
            <p>Thiết kế lịch trình cân đối giữa tham quan, nghỉ dưỡng và trải nghiệm ẩm thực bản địa đặc sắc.</p>
        </div>
        <div class="feature">
            <div class="feature-ico"><?= svg_icon('wallet', 20) ?></div>
            <b>Đặt tour &amp; thanh toán nhanh</b>
            <p>Kiểm tra chỗ trống trực tiếp, tự tính giá người lớn/trẻ em, áp mã ưu đãi và xuất biên lai tức thì.</p>
        </div>
        <div class="feature">
            <div class="feature-ico"><?= svg_icon('heart', 20) ?></div>
            <b>Đồng hành tận tâm 24/7</b>
            <p>Đội ngũ nhân viên tư vấn và hướng dẫn viên giàu kinh nghiệm luôn sẵn sàng hỗ trợ bạn mọi lúc.</p>
        </div>
    </div>
</section>
