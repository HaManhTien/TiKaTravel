<section class="page-banner page-banner-hero page-banner-compact">
    <div class="container">
        <div class="eyebrow"><?= svg_icon('info', 13) ?> VỀ CHÚNG TÔI · TIKATRAVEL</div>
        <h1>Khơi nguồn cảm hứng,<br>kết nối mọi hành trình.</h1>
        <p>TiKaTravel đồng hành cùng du khách khám phá trọn vẹn vẻ đẹp thiên nhiên, văn hóa và ẩm thực Việt Nam qua những chuyến đi tinh tế, an toàn và đáng nhớ.</p>
    </div>
</section>

<section class="section container" style="padding-top:36px">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-top"><span>Điểm đến nổi bật</span><span class="stat-ico stat-ico-blue"><?= svg_icon('map-pin', 18) ?></span></div>
            <b><?= (int)$stats['destinations'] ?>+</b>
            <small class="muted">Từ Bắc vào Nam khắp Việt Nam</small>
        </div>
        <div class="stat-card">
            <div class="stat-card-top"><span>Hành trình chọn lọc</span><span class="stat-ico"><?= svg_icon('compass', 18) ?></span></div>
            <b><?= (int)$stats['tours'] ?>+</b>
            <small class="muted">Lịch trình thiết kế tối ưu từng ngày</small>
        </div>
        <div class="stat-card">
            <div class="stat-card-top"><span>Lượt đặt tour tin chọn</span><span class="stat-ico stat-ico-green"><?= svg_icon('calendar', 18) ?></span></div>
            <b><?= (int)$stats['bookings'] ?>+</b>
            <small class="muted">Khách hàng cá nhân &amp; đoàn thể</small>
        </div>
        <div class="stat-card">
            <div class="stat-card-top"><span>Ưu đãi hấp dẫn</span><span class="stat-ico stat-ico-amber"><?= svg_icon('ticket', 18) ?></span></div>
            <b><?= (int)$stats['promotions'] ?></b>
            <small class="muted">Chương trình khuyến mãi đang mở</small>
        </div>
    </div>

    <!-- Câu chuyện thương hiệu -->
    <div class="about-story-card">
        <div class="about-story-copy">
            <div class="eyebrow">CÂU CHUYỆN THƯƠNG HIỆU</div>
            <h2>Mỗi chuyến đi là một kỷ niệm xứng đáng được chăm chút tỉ mỉ</h2>
            <p>
                Tại <b>TiKaTravel</b>, chúng tôi tin rằng du lịch không chỉ là di chuyển từ điểm A đến điểm B, mà là cơ hội để bạn chậm lại, hít thở bầu không khí mới và kết nối sâu sắc hơn với thiên nhiên, văn hóa địa phương cùng những người thân yêu.
            </p>
            <p>
                Mỗi hành trình của TiKaTravel đều được khảo sát trực tiếp, chọn lọc kỹ lưỡng từ khách sạn, nhà hàng bản địa cho đến đội ngũ hướng dẫn viên nhiệt huyết — giúp bạn an tâm tận hưởng trọn vẹn chuyến đi với chi phí minh bạch và nhiều ưu đãi thiết thực.
            </p>
            <div class="about-badges">
                <span><?= svg_icon('check-circle', 15) ?> 100% lịch trình rõ ràng, không phát sinh chi phí ẩn</span>
                <span><?= svg_icon('shield', 15) ?> Đối tác khách sạn, du thuyền &amp; vận chuyển đạt chuẩn</span>
                <span><?= svg_icon('heart', 15) ?> Đội ngũ tư vấn &amp; chăm sóc khách hàng hỗ trợ suốt hành trình</span>
            </div>
        </div>
        <div class="about-story-visual">
            <img src="https://images.unsplash.com/photo-1528127269322-539801943592?w=1000" alt="TiKaTravel – Khám phá Việt Nam">
            <div class="about-logo-float">
                <img class="brand-logo" src="<?= asset_url('assets/images/logo.png') ?>" alt="TiKaTravel" width="44" height="44">
                <div>
                    <b>TiKaTravel</b>
                    <small>Đi để trải nghiệm · Tận hưởng từng khoảnh khắc</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Giá trị cốt lõi -->
    <div class="about-section-block">
        <div class="section-heading" style="margin-bottom:22px">
            <div>
                <div class="eyebrow">GIÁ TRỊ CỐT LÕI</div>
                <h2>Điều làm nên sự khác biệt của TiKaTravel</h2>
                <p>Bốn nguyên tắc phục vụ xuyên suốt trong mọi chuyến đi chúng tôi tổ chức.</p>
            </div>
        </div>
        <div class="values-grid">
            <div class="value-card">
                <div class="feature-ico"><?= svg_icon('compass', 20) ?></div>
                <h3>Lịch trình tinh gọn</h3>
                <p>Cân bằng hài hòa giữa các điểm tham quan biểu tượng và khoảng thời gian nghỉ ngơi thư giãn cho du khách.</p>
            </div>
            <div class="value-card">
                <div class="feature-ico"><?= svg_icon('shield', 20) ?></div>
                <h3>Minh bạch &amp; an toàn</h3>
                <p>Giá tour niêm yết rõ ràng, phương thức thanh toán linh hoạt, bảo hiểm du lịch và hợp đồng đầy đủ.</p>
            </div>
            <div class="value-card">
                <div class="feature-ico"><?= svg_icon('heart', 20) ?></div>
                <h3>Tận tâm phục vụ</h3>
                <p>Hướng dẫn viên am hiểu văn hóa bản địa, sẵn sàng lắng nghe và hỗ trợ kịp thời mọi nhu cầu của đoàn.</p>
            </div>
            <div class="value-card">
                <div class="feature-ico"><?= svg_icon('ticket', 20) ?></div>
                <h3>Ưu đãi thiết thực</h3>
                <p>Nhiều chương trình giảm giá theo mùa, ưu đãi nhóm bạn – gia đình và quyền lợi dành riêng cho thành viên.</p>
            </div>
        </div>
    </div>

    <!-- Liên hệ & Gửi yêu cầu tư vấn -->
    <div class="about-section-block" id="contact">
        <div class="section-heading" style="margin-bottom:22px">
            <div>
                <div class="eyebrow">LIÊN HỆ VỚI CHÚNG TÔI</div>
                <h2>Tư vấn hành trình &amp; hỗ trợ khách hàng</h2>
                <p>Cần tư vấn chọn tour, đặt đoàn riêng hoặc hỗ trợ đơn hàng? Đội ngũ TiKaTravel luôn sẵn sàng lắng nghe bạn.</p>
            </div>
        </div>

        <div class="contact-layout">
            <div class="panel about-contact-card" style="margin-top:0">
                <h2 style="margin:0 0 8px">Thông tin văn phòng</h2>
                <p class="muted" style="margin:0 0 18px;font-size:13.5px">Ghé trực tiếp văn phòng hoặc liên hệ qua hotline để được tư vấn nhanh nhất.</p>

                <div class="contact-info-list">
                    <div class="contact-info-item">
                        <span class="stat-ico"><?= svg_icon('map-pin', 18) ?></span>
                        <div>
                            <small class="muted">Trụ sở chính</small>
                            <b>12 Nguyễn Văn Bảo, Quận Gò Vấp, TP. Hồ Chí Minh</b>
                        </div>
                    </div>
                    <div class="contact-info-item">
                        <span class="stat-ico stat-ico-green"><?= svg_icon('phone', 18) ?></span>
                        <div>
                            <small class="muted">Hotline tư vấn &amp; đặt tour</small>
                            <b>1900 6868 &nbsp;·&nbsp; 0901 000 001</b>
                        </div>
                    </div>
                    <div class="contact-info-item">
                        <span class="stat-ico stat-ico-blue"><?= svg_icon('mail', 18) ?></span>
                        <div>
                            <small class="muted">Email chăm sóc khách hàng</small>
                            <b>support@tikatravel.vn</b>
                        </div>
                    </div>
                    <div class="contact-info-item">
                        <span class="stat-ico stat-ico-amber"><?= svg_icon('clock', 18) ?></span>
                        <div>
                            <small class="muted">Giờ làm việc</small>
                            <b>08:00 – 21:00 (Thứ 2 – Chủ nhật, kể cả ngày Lễ)</b>
                        </div>
                    </div>
                </div>

                <div class="contact-cta-strip">
                    <div>
                        <b>Muốn xem ngay lịch khởi hành?</b>
                        <div class="muted">Hàng loạt hành trình biển đảo, nghỉ dưỡng đang mở bán.</div>
                    </div>
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/tours">Xem danh sách tour <?= svg_icon('arrow-right', 13) ?></a>
                </div>
            </div>

            <form method="post" action="<?= BASE_URL ?>/about/contact" class="form-card stack-form">
                <?= csrf_field() ?>
                <h2 style="margin:0 0 4px;font-family:var(--font-display)">Gửi tin nhắn tư vấn</h2>
                <p class="muted" style="margin:0 0 10px;font-size:13px">Để lại thông tin, chuyên viên TiKaTravel sẽ liên hệ tư vấn lịch trình phù hợp cho bạn.</p>

                <div class="form-grid">
                    <div>
                        <label>Họ và tên *</label>
                        <input name="name" required value="<?= e($_SESSION['user']['name'] ?? '') ?>" placeholder="Nguyễn Văn A">
                    </div>
                    <div>
                        <label>Số điện thoại *</label>
                        <input name="phone" required placeholder="09xxxxxxxx">
                    </div>
                    <div class="full">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= e($_SESSION['user']['email'] ?? '') ?>" placeholder="you@example.com">
                    </div>
                    <div class="full">
                        <label>Chủ đề quan tâm</label>
                        <select name="topic">
                            <option value="tour">Tư vấn chọn tour du lịch</option>
                            <option value="group">Thiết kế tour đoàn riêng / công ty</option>
                            <option value="booking">Hỗ trợ đơn đặt tour &amp; thanh toán</option>
                            <option value="other">Góp ý &amp; hợp tác</option>
                        </select>
                    </div>
                    <div class="full">
                        <label>Nội dung cần tư vấn *</label>
                        <textarea name="message" rows="4" required placeholder="Bạn dự định đi đâu, khoảng thời gian nào và bao nhiêu khách?"></textarea>
                    </div>
                </div>

                <div style="margin-top:8px">
                    <button class="btn btn-primary"><?= svg_icon('send', 15) ?> Gửi yêu cầu tư vấn</button>
                </div>
            </form>
        </div>
    </div>
</section>
