<section class="page-banner page-banner-hero page-banner-compact">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('heart', 13) ?> KHÁCH HÀNG · DANH SÁCH YÊU THÍCH</div>
        <h1>Tour yêu thích của bạn (<?= count($tours) ?>)</h1>
        <p>Lưu lại các hành trình bạn quan tâm để dễ dàng so sánh và đặt chỗ bất cứ lúc nào.</p>
    </div>
</section>

<section class="section container" style="padding-top:34px">
    <?php if ($tours): ?>
        <div class="tour-grid">
            <?php foreach ($tours as $tour): ?>
                <article class="tour-card">
                    <div class="tour-thumb">
                        <a href="<?= BASE_URL ?>/tour?id=<?= (int)$tour['id'] ?>">
                            <img src="<?= e($tour['image']) ?>" alt="<?= e($tour['name']) ?>">
                        </a>
                        <span class="thumb-cat"><?= e($tour['category_name'] ?? 'Tour du lịch') ?></span>
                        <form method="post" action="<?= BASE_URL ?>/wishlist/toggle" class="wish-form-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
                            <input type="hidden" name="return_to" value="/wishlist">
                            <button class="wish-btn is-saved" title="Bỏ khỏi yêu thích"><?= svg_icon('heart-fill', 16) ?></button>
                        </form>
                        <?php if ((int)$tour['review_count'] > 0): ?>
                            <span class="thumb-rating"><?= svg_icon('star', 12) ?> <?= number_format((float)$tour['avg_rating'], 1) ?> <span>(<?= (int)$tour['review_count'] ?>)</span></span>
                        <?php endif; ?>
                    </div>
                    <a class="tour-body" href="<?= BASE_URL ?>/tour?id=<?= (int)$tour['id'] ?>">
                        <div class="tour-loc"><?= svg_icon('map-pin', 13) ?> <?= e($tour['destination']) ?></div>
                        <h3><?= e($tour['name']) ?></h3>
                        <div class="tour-specs">
                            <span><?= svg_icon('clock', 13) ?> <?= (int)$tour['days'] ?> ngày</span>
                            <span><?= svg_icon('plane', 13) ?> Từ <?= e($tour['departure_location'] ?? 'TP.HCM') ?></span>
                        </div>
                        <div class="tour-footer">
                            <div class="tour-price"><?= money($tour['price']) ?> <small>/ khách</small></div>
                            <span class="tour-cta">Đặt ngay <?= svg_icon('arrow-right', 13) ?></span>
                        </div>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty">
            <b>Bạn chưa lưu tour yêu thích nào.</b>
            <p class="muted" style="margin:8px 0 14px">Nhấn biểu tượng trái tim trên bất kỳ tour nào để lưu lại vào danh sách này.</p>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/tours">Khám phá tour ngay</a>
        </div>
    <?php endif; ?>
</section>
