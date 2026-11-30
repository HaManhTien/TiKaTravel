<?php
$activePrice = $selectedDep ? (float)$selectedDep['price'] : (float)$tour['price'];
$activeCap = $selectedDep ? (int)$selectedDep['capacity'] : (int)$tour['capacity'];
$activeRem = (int)$availability['remaining'];
$activeDepId = $selectedDep ? (int)$selectedDep['id'] : 0;
$gallery = !empty($images) ? array_values($images) : [[
    'image_url' => $tour['image'],
    'caption' => $tour['name'],
    'sort_order' => 1,
]];
$galleryCount = count($gallery);
?>
<section class="section container" style="padding-top:24px">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/">Trang chủ</a>
        <span>/</span>
        <a href="<?= BASE_URL ?>/tours">Khám phá tour</a>
        <span>/</span>
        <b><?= e($tour['name']) ?></b>
    </nav>

    <div class="detail-top-head">
        <div>
            <div class="tour-meta-top" style="margin-bottom:10px">
                <span class="tag"><?= e($tour['category_name'] ?? 'Tour du lịch') ?></span>
                <?php if (!empty($tour['destination_region'])): ?>
                    <span class="tag tag-soft"><?= e($tour['destination_region']) ?></span>
                <?php endif; ?>
                <?php if (!empty($tour['transport'])): ?>
                    <span class="tag tag-soft"><?= svg_icon('plane', 12) ?> <?= e($tour['transport']) ?></span>
                <?php endif; ?>
            </div>
            <h1 class="detail-page-title"><?= e($tour['name']) ?></h1>
        </div>
        <div class="detail-top-actions">
            <?php if ((int)$tour['review_count'] > 0): ?>
                <a class="rating-summary-pill" href="#reviews">
                    <?= svg_icon('star', 15) ?>
                    <b><?= number_format((float)$tour['avg_rating'], 1) ?></b>
                    <span>(<?= (int)$tour['review_count'] ?> đánh giá)</span>
                </a>
            <?php endif; ?>
            <button type="button"
                    class="btn btn-outline btn-wish-pill <?= !empty($isWishlisted) ? 'is-saved' : '' ?>"
                    data-wishlist-tour="<?= (int)$tour['id'] ?>"
                    title="<?= !empty($isWishlisted) ? 'Bỏ khỏi yêu thích' : 'Lưu tour yêu thích' ?>">
                <?= svg_icon(!empty($isWishlisted) ? 'heart-fill' : 'heart', 16) ?>
                <span><?= !empty($isWishlisted) ? 'Đã lưu' : 'Yêu thích' ?></span>
            </button>
        </div>
    </div>

    <!-- THƯ VIỆN 5 HÌNH ẢNH MÔ TẢ KIỂU VIETRAVEL (1 ẢNH LỚN + 4 ẢNH PHỤ + LIGHTBOX TOÀN MÀN HÌNH) -->
    <div class="vt-gallery <?= $galleryCount < 2 ? 'vt-gallery-single' : '' ?>" id="tourGallery">
        <?php $mainImg = $gallery[0]; ?>
        <button type="button"
                class="vt-gallery-main"
                data-lightbox-open="0"
                data-src="<?= e($mainImg['image_url']) ?>"
                data-caption="<?= e($mainImg['caption'] ?: $tour['name']) ?>">
            <img src="<?= e($mainImg['image_url']) ?>" alt="<?= e($mainImg['caption'] ?: $tour['name']) ?>">
            <div class="vt-img-caption"><?= e($mainImg['caption'] ?: $tour['name']) ?></div>
            <div class="detail-hero-pills">
                <span><?= svg_icon('clock', 14) ?> <?= (int)$tour['days'] ?> ngày</span>
                <span><?= svg_icon('plane', 14) ?> Khởi hành: <?= e($tour['departure_location'] ?? 'TP. Hồ Chí Minh') ?></span>
                <span><?= svg_icon('users', 14) ?> Tối đa <?= (int)$tour['capacity'] ?> khách</span>
            </div>
        </button>

        <?php if ($galleryCount >= 2): ?>
            <div class="vt-gallery-side">
                <?php for ($gi = 1; $gi < min(5, $galleryCount); $gi++):
                    $gImg = $gallery[$gi];
                    $isLastTile = ($gi === min(5, $galleryCount) - 1);
                ?>
                    <button type="button"
                            class="vt-gallery-tile"
                            data-lightbox-open="<?= $gi ?>"
                            data-src="<?= e($gImg['image_url']) ?>"
                            data-caption="<?= e($gImg['caption'] ?: ($tour['name'] . ' – Ảnh ' . ($gi + 1))) ?>">
                        <img src="<?= e($gImg['image_url']) ?>" alt="<?= e($gImg['caption'] ?: $tour['name']) ?>" loading="lazy">
                        <?php if (!empty($gImg['caption'])): ?>
                            <div class="vt-img-caption"><?= e($gImg['caption']) ?></div>
                        <?php endif; ?>
                        <?php if ($isLastTile): ?>
                            <span class="vt-view-all-badge">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                                Xem tất cả <?= $galleryCount ?> ảnh
                            </span>
                        <?php endif; ?>
                    </button>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Lightbox xem ảnh lớn toàn màn hình -->
    <div class="vt-lightbox" id="tourLightbox" hidden aria-hidden="true">
        <div class="vt-lb-top">
            <span class="vt-lb-counter" id="vtLbCounter">1 / <?= $galleryCount ?></span>
            <span class="vt-lb-title"><?= e($tour['name']) ?></span>
            <button type="button" class="vt-lb-close" id="vtLbClose" aria-label="Đóng thư viện ảnh">×</button>
        </div>
        <div class="vt-lb-stage">
            <button type="button" class="vt-lb-nav vt-lb-prev" id="vtLbPrev" aria-label="Ảnh trước"><?= svg_icon('chevron-left', 24) ?></button>
            <figure class="vt-lb-figure">
                <img id="vtLbImg" src="<?= e($mainImg['image_url']) ?>" alt="">
                <figcaption id="vtLbCaption"><?= e($mainImg['caption'] ?: $tour['name']) ?></figcaption>
            </figure>
            <button type="button" class="vt-lb-nav vt-lb-next" id="vtLbNext" aria-label="Ảnh tiếp theo"><?= svg_icon('chevron-right', 24) ?></button>
        </div>
        <div class="vt-lb-thumbs" id="vtLbThumbs">
            <?php foreach ($gallery as $idx => $gImg): ?>
                <button type="button" class="vt-lb-thumb <?= $idx === 0 ? 'is-active' : '' ?>" data-lb-idx="<?= $idx ?>">
                    <img src="<?= e($gImg['image_url']) ?>" alt="Ảnh <?= $idx + 1 ?>">
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="detail-layout">
        <div>
            <div class="detail-copy" style="padding-top:0">
                <div class="detail-facts">
                    <span><?= svg_icon('map-pin', 15) ?> <b>Điểm đến:</b> <?= e($tour['destination']) ?></span>
                    <span><?= svg_icon('plane', 15) ?> <b>Khởi hành:</b> <?= e($tour['departure_location'] ?? 'TP. Hồ Chí Minh') ?></span>
                    <span><?= svg_icon('clock', 15) ?> <b>Thời lượng:</b> <?= (int)$tour['days'] ?> ngày</span>
                    <span><?= svg_icon('users', 15) ?> <b>Sức chứa:</b> <?= (int)$tour['capacity'] ?> khách/đợt</span>
                </div>

                <div class="detail-section-card">
                    <h3>Giới thiệu hành trình</h3>
                    <p><?= nl2br(e($tour['description'])) ?></p>
                    <?php if (!empty($tour['destination_description'])): ?>
                        <div class="dest-note-box">
                            <b><?= svg_icon('map-pin', 14) ?> Về điểm đến <?= e($tour['destination_name'] ?? $tour['destination']) ?>:</b>
                            <p style="margin:6px 0 0"><?= e($tour['destination_description']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- LỊCH KHỞI HÀNH THEO ĐỢT (CHỌN NGÀY ĐI & XEM SỐ CHỖ CÒN LẠI) -->
            <div class="departures-panel" id="departures">
                <div class="panel-head" style="margin-bottom:16px">
                    <div>
                        <h2 style="margin:0;font-family:var(--font-display);font-size:24px">Lịch khởi hành &amp; Số chỗ còn lại</h2>
                        <small class="muted">Chọn đợt khởi hành phù hợp để cập nhật giá và giữ chỗ ngay</small>
                    </div>
                    <?php if (is_staff_or_admin()): ?>
                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/tours/departures?tour_id=<?= (int)$tour['id'] ?>">Quản lý đợt khởi hành →</a>
                    <?php endif; ?>
                </div>

                <?php if ($departures): ?>
                    <div class="dep-grid">
                        <?php foreach ($departures as $dep):
                            $isSel = $activeDepId === (int)$dep['id'];
                            $isFull = !empty($dep['is_full']);
                            $isLow = !$isFull && $dep['remaining'] <= 5;
                            $isPeak = (float)$dep['price'] > (float)$tour['price'];
                        ?>
                            <button type="button"
                                    class="dep-card <?= $isSel ? 'is-selected' : '' ?> <?= $isFull ? 'is-full' : '' ?>"
                                    data-dep-card="<?= (int)$dep['id'] ?>"
                                    data-dep-date="<?= e($dep['departure_date']) ?>"
                                    data-ret-date="<?= e($dep['return_date']) ?>"
                                    data-dep-price="<?= (float)$dep['price'] ?>"
                                    data-dep-cap="<?= (int)$dep['capacity'] ?>"
                                    data-dep-rem="<?= (int)$dep['remaining'] ?>"
                                    <?= $isFull ? 'disabled' : '' ?>>
                                <div class="dep-card-top">
                                    <span class="dep-weekday"><?= e(vi_weekday($dep['departure_date'])) ?></span>
                                    <?php if ($isFull): ?>
                                        <span class="status status-cancelled">Đã hết chỗ</span>
                                    <?php elseif ($isLow): ?>
                                        <span class="status status-pending">Sắp hết · còn <?= (int)$dep['remaining'] ?>/<?= (int)$dep['capacity'] ?> chỗ</span>
                                    <?php else: ?>
                                        <span class="status status-completed">Còn <?= (int)$dep['remaining'] ?>/<?= (int)$dep['capacity'] ?> chỗ</span>
                                    <?php endif; ?>
                                </div>
                                <div class="dep-dates">
                                    <b><?= format_date($dep['departure_date']) ?></b>
                                    <span>→ <?= format_date($dep['return_date']) ?></span>
                                </div>
                                <div class="dep-card-foot">
                                    <strong class="dep-price"><?= money($dep['price']) ?></strong>
                                    <?php if (!empty($dep['note'])): ?>
                                        <small class="dep-note <?= $isPeak ? 'is-peak' : '' ?>"><?= e($dep['note']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty">Hiện chưa có lịch khởi hành cố định cho tour này. Bạn có thể chọn ngày khởi hành mong muốn ở khung đặt tour bên phải.</div>
                <?php endif; ?>
            </div>

            <div class="itinerary-panel">
                <h2>Lịch trình chi tiết (<?= (int)$tour['days'] ?> ngày)</h2>
                <?php if ($itineraries): ?>
                    <div class="timeline timeline-connected">
                        <?php foreach ($itineraries as $it): ?>
                            <div class="timeline-item">
                                <div class="timeline-day">Ngày <?= (int)$it['day_number'] ?></div>
                                <div class="timeline-content">
                                    <h4><?= e($it['title']) ?></h4>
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
                    <div class="empty">Lịch trình chi tiết theo ngày đang được cập nhật.</div>
                <?php endif; ?>
            </div>

            <div id="reviews" class="review-panel">
                <div class="panel-head" style="margin-bottom:18px">
                    <h2 style="margin:0">Đánh giá từ khách hàng (<?= count($reviews) ?>)</h2>
                    <?php if ((int)$tour['review_count'] > 0): ?>
                        <div class="rating-summary-pill">
                            <?= svg_icon('star', 16) ?>
                            <b><?= number_format((float)$tour['avg_rating'], 1) ?></b>
                            <span>/ 5.0</span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($reviews): ?>
                    <div class="review-list" style="margin-bottom:20px">
                        <?php foreach ($reviews as $r): ?>
                            <div class="review-item">
                                <div class="review-author-wrap">
                                    <span class="user-avatar review-avatar"><?= e(user_initials($r['name'])) ?></span>
                                    <div>
                                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                                            <b><?= e($r['name']) ?></b>
                                            <?php if (!empty($r['is_verified'])): ?>
                                                <span class="verified-badge"><?= svg_icon('check-circle', 12) ?> Đã trải nghiệm</span>
                                            <?php endif; ?>
                                            <span class="rating-stars"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></span>
                                            <small class="muted"><?= format_date($r['created_at']) ?></small>
                                        </div>
                                        <p style="margin:6px 0 0;color:var(--ink-soft)"><?= nl2br(e($r['content'])) ?></p>
                                    </div>
                                </div>
                                <?php if (!empty($_SESSION['user']) && ((int)$_SESSION['user']['id'] === (int)$r['user_id'] || is_staff_or_admin())): ?>
                                    <form method="post" action="<?= BASE_URL ?>/reviews/delete" onsubmit="return confirm('Xóa đánh giá này?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="return_to" value="/tour?id=<?= (int)$tour['id'] ?>#reviews">
                                        <button class="btn btn-sm btn-danger-outline">Xóa</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty" style="margin-bottom:18px">Chưa có đánh giá nào cho tour này.</div>
                <?php endif; ?>

                <?php if (!empty($_SESSION['user']) && !empty($canReview)): ?>
                    <form method="post" action="<?= BASE_URL ?>/reviews/create" class="form-card stack-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
                        <h3 style="margin:0 0 4px">Gửi hoặc cập nhật đánh giá xác thực</h3>
                        <label>Mức độ hài lòng</label>
                        <select name="rating">
                            <option value="5">★★★★★ – Tuyệt vời (5 sao)</option>
                            <option value="4">★★★★☆ – Rất tốt (4 sao)</option>
                            <option value="3">★★★☆☆ – Bình thường (3 sao)</option>
                            <option value="2">★★☆☆☆ – Chưa hài lòng (2 sao)</option>
                            <option value="1">★☆☆☆☆ – Rất tệ (1 sao)</option>
                        </select>
                        <label>Nhận xét trải nghiệm</label>
                        <textarea name="content" required placeholder="Chia sẻ cảm nhận về lịch trình, hướng dẫn viên, dịch vụ..."></textarea>
                        <div><button class="btn btn-primary">Gửi đánh giá</button></div>
                    </form>
                <?php elseif (!empty($_SESSION['user'])): ?>
                    <div class="empty" style="text-align:left;display:flex;gap:10px;align-items:center">
                        <?= svg_icon('info', 18) ?>
                        <span>Để đảm bảo đánh giá trung thực, chỉ khách hàng đã đặt và được xác nhận tham gia tour này mới có thể gửi đánh giá.</span>
                    </div>
                <?php else: ?>
                    <div class="empty" style="text-align:left;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                        <span>Đăng nhập với tài khoản đã tham gia tour này để chia sẻ đánh giá của bạn.</span>
                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/auth/login">Đăng nhập</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <aside id="booking"
               class="booking-card booking-card-accent"
               data-tour-id="<?= (int)$tour['id'] ?>"
               data-unit-price="<?= $activePrice ?>"
               data-capacity="<?= $activeCap ?>">
            <div class="eyebrow"><?= svg_icon('calendar', 13) ?> ĐẶT TOUR TRỰC TUYẾN</div>
            <div class="big-price"><span id="jsUnitPriceDisplay"><?= money($activePrice) ?></span> <small>/ người lớn</small></div>
            <p class="muted" style="margin:4px 0 12px">Trẻ em (5–11 tuổi): <b id="jsChildPriceDisplay"><?= money($activePrice * 0.7) ?></b> (giảm 30%)</p>

            <div class="avail-badge <?= $activeRem <= 0 ? 'is-full' : ($activeRem <= 5 ? 'is-low' : '') ?>" id="jsAvailBadge">
                <?= svg_icon('check-circle', 14) ?>
                <span>
                    <?php if ($activeRem <= 0): ?>
                        Đợt ngày <?= format_date($defaultDate) ?> đã <b>hết chỗ</b>. Vui lòng chọn đợt khác.
                    <?php else: ?>
                        Còn <b><?= $activeRem ?> / <?= $activeCap ?></b> chỗ trống cho ngày <?= format_date($defaultDate) ?>
                    <?php endif; ?>
                </span>
            </div>

            <?php if ($promotions): ?>
                <div class="promo-box">
                    <div class="promo-box-title"><?= svg_icon('ticket', 13) ?> Khuyến mãi áp dụng (nhấn để chọn):</div>
                    <?php foreach ($promotions as $p): ?>
                        <button type="button"
                                class="promo-apply-chip"
                                data-promo-code="<?= e($p['code']) ?>"
                                data-discount-type="<?= e($p['discount_type']) ?>"
                                data-discount-value="<?= (float)$p['discount_value'] ?>"
                                data-min-order="<?= (float)$p['min_order_amount'] ?>"
                                data-max-discount="<?= (float)($p['max_discount'] ?? 0) ?>">
                            <b><?= e($p['code']) ?></b>
                            <span>
                                <?= $p['discount_type'] === 'percent' ? ('Giảm ' . (float)$p['discount_value'] . '%') : ('Giảm ' . money($p['discount_value'])) ?>
                                (từ <?= money($p['min_order_amount']) ?>)
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/bookings/create" class="stack-form" id="bookingForm">
                <?= csrf_field() ?>
                <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">

                <?php if ($departures): ?>
                    <label>Chọn đợt khởi hành *</label>
                    <select name="departure_id" id="bookingDepartureSelect" required>
                        <?php foreach ($departures as $dep): ?>
                            <option value="<?= (int)$dep['id'] ?>"
                                    data-date="<?= e($dep['departure_date']) ?>"
                                    data-price="<?= (float)$dep['price'] ?>"
                                    data-cap="<?= (int)$dep['capacity'] ?>"
                                    data-rem="<?= (int)$dep['remaining'] ?>"
                                    <?= $activeDepId === (int)$dep['id'] ? 'selected' : '' ?>
                                    <?= !empty($dep['is_full']) ? 'disabled' : '' ?>>
                                <?= format_date($dep['departure_date']) ?> (<?= e(vi_weekday($dep['departure_date'])) ?>) · <?= money($dep['price']) ?> · <?= !empty($dep['is_full']) ? 'Hết chỗ' : ('Còn ' . (int)$dep['remaining'] . ' chỗ') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="departure_date" id="bookingDate" value="<?= e($defaultDate) ?>">
                <?php else: ?>
                    <label>Ngày khởi hành *</label>
                    <input type="date" name="departure_date" id="bookingDate" min="<?= date('Y-m-d') ?>" value="<?= e($defaultDate) ?>" required>
                <?php endif; ?>

                <div class="guest-split-grid">
                    <div>
                        <label>Người lớn *</label>
                        <input type="number" name="adults" id="bookingAdults" min="1" max="<?= max(1, $activeRem) ?>" value="2" required>
                    </div>
                    <div>
                        <label>Trẻ em (-30%)</label>
                        <input type="number" name="children" id="bookingChildren" min="0" max="<?= max(0, $activeRem) ?>" value="0">
                    </div>
                </div>

                <div class="guest-split-grid">
                    <div>
                        <label>Người liên hệ *</label>
                        <input name="contact_name" value="<?= e($currentUser['name'] ?? '') ?>" placeholder="Họ tên" required>
                    </div>
                    <div>
                        <label>SĐT liên hệ *</label>
                        <input name="contact_phone" value="<?= e($currentUser['phone'] ?? '') ?>" placeholder="09xxxxxxxx" required>
                    </div>
                </div>

                <label>Mã khuyến mãi (nếu có)</label>
                <div class="promo-input-row">
                    <input name="promo_code" id="promoCodeInput" placeholder="VD: TIKA10">
                    <button type="button" class="btn btn-sm btn-outline" id="btnCheckPromo">Kiểm tra</button>
                </div>
                <small id="jsPromoMsg" class="promo-msg"></small>

                <label>Phương thức thanh toán dự kiến</label>
                <select name="payment_method">
                    <option value="payos">payOS – Quét VietQR tự động (Xác nhận tức thì)</option>
                    <option value="bank">Chuyển khoản ngân hàng (VietQR MB Bank)</option>
                    <option value="cash">Tiền mặt tại văn phòng</option>
                </select>

                <label>Ghi chú / yêu cầu đặc biệt</label>
                <textarea name="note" rows="2" placeholder="Yêu cầu ăn chay, đón tại khách sạn, phòng giường đôi..."></textarea>

                <div class="price-summary">
                    <div><span id="jsGuestBreakdown">2 người lớn:</span><b id="jsSubtotal"><?= money($activePrice * 2) ?></b></div>
                    <div><span>Giảm khuyến mãi:</span><b id="jsDiscount" style="color:#146c43">0₫</b></div>
                    <div class="price-summary-total"><span>Dự kiến thanh toán:</span><b id="jsTotal"><?= money($activePrice * 2) ?></b></div>
                </div>

                <?php if (!empty($_SESSION['user'])): ?>
                    <button class="btn btn-primary btn-block" id="btnBookSubmit" <?= $activeRem <= 0 ? 'disabled' : '' ?>>
                        Tiếp tục sang Thanh toán <?= svg_icon('arrow-right', 15) ?>
                    </button>
                <?php else: ?>
                    <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>/auth/login">Đăng nhập để đặt tour <?= svg_icon('arrow-right', 15) ?></a>
                <?php endif; ?>
            </form>
            <small class="muted" style="display:block;margin-top:10px;text-align:center">Giữ chỗ an toàn · Miễn phí tư vấn lịch trình.</small>
        </aside>
    </div>
</section>
