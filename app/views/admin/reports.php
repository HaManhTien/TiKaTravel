<?php $adminActive = 'reports'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">THỐNG KÊ &amp; BÁO CÁO KINH DOANH</div>
                <h1>Thống kê &amp; Báo cáo kinh doanh</h1>
                <p>Phân tích doanh thu, lượt đặt tour, hiệu quả theo điểm đến, phương thức thanh toán và xuất báo cáo Excel (CSV).</p>
            </div>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/reports/export?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>&category_id=<?= (int)$categoryId ?>">
                <?= svg_icon('download', 15) ?> Xuất báo cáo CSV
            </a>
        </div>

        <form method="get" action="<?= BASE_URL ?>/admin/reports" class="filter-bar compact-filter">
            <div class="filter-field">
                <label>Từ ngày</label>
                <input type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div class="filter-field">
                <label>Đến ngày</label>
                <input type="date" name="to" value="<?= e($to) ?>">
            </div>
            <div class="filter-field">
                <label>Danh mục tour</label>
                <select name="category_id">
                    <option value="0">Tất cả danh mục</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)$categoryId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary">Xem báo cáo</button>
            </div>
        </form>

        <div class="stats-grid" style="margin-top:20px">
            <div class="stat-card">
                <div class="stat-card-top"><span>Doanh thu xác nhận</span><span class="stat-ico stat-ico-green"><?= svg_icon('wallet', 18) ?></span></div>
                <b><?= money($summary['total_revenue']) ?></b>
            </div>
            <div class="stat-card">
                <div class="stat-card-top"><span>Tổng đơn / Lượt khách</span><span class="stat-ico stat-ico-blue"><?= svg_icon('users', 18) ?></span></div>
                <b><?= (int)$summary['total_bookings'] ?> <small class="muted">/ <?= (int)$summary['total_guests'] ?> khách</small></b>
            </div>
            <div class="stat-card">
                <div class="stat-card-top"><span>Giá trị đơn trung bình</span><span class="stat-ico"><?= svg_icon('trend', 18) ?></span></div>
                <b><?= money($summary['avg_order_value']) ?></b>
            </div>
            <div class="stat-card">
                <div class="stat-card-top"><span>Tỷ lệ hủy / Giảm KM</span><span class="stat-ico stat-ico-amber"><?= svg_icon('tag', 18) ?></span></div>
                <b><?= $summary['cancel_rate'] ?>% <small class="muted">/ <?= money($summary['total_discount']) ?></small></b>
            </div>
        </div>

        <div class="panel">
            <h2>Biểu đồ doanh thu &amp; lượng khách theo tháng</h2>
            <?php if ($monthly):
                $maxRev = max(1, ...array_map(static fn($m) => (float)$m['revenue'], $monthly));
                $w = 760; $h = 250; $padL = 55; $padB = 34; $padT = 26;
                $plotW = $w - $padL - 20; $plotH = $h - $padB - $padT;
                $cnt = count($monthly);
                $barW = min(56, max(24, ($plotW / max(1, $cnt)) * 0.50));
            ?>
                <div class="chart-wrap">
                    <svg viewBox="0 0 <?= $w ?> <?= $h ?>" class="svg-chart">
                        <defs>
                            <linearGradient id="revBarGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#0fa396"/>
                                <stop offset="100%" stop-color="#066568"/>
                            </linearGradient>
                        </defs>
                        <?php for ($g = 0; $g <= 4; $g++):
                            $gy = $padT + ($plotH / 4) * $g;
                            $val = $maxRev * (1 - $g / 4);
                        ?>
                            <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $w - 20 ?>" y2="<?= $gy ?>" stroke="#e7ece9" stroke-dasharray="3,3"/>
                            <text x="<?= $padL - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end" font-size="10.5" fill="#71808b"><?= round($val / 1000000, 1) ?>tr</text>
                        <?php endfor; ?>

                        <?php foreach ($monthly as $i => $m):
                            $cx = $padL + ($plotW / $cnt) * ($i + 0.5);
                            $bh = ((float)$m['revenue'] / $maxRev) * $plotH;
                            $by = $padT + $plotH - $bh;
                        ?>
                            <rect x="<?= $cx - $barW / 2 ?>" y="<?= $by ?>" width="<?= $barW ?>" height="<?= max(3, $bh) ?>" rx="6" fill="url(#revBarGrad)">
                                <title><?= e($m['ym']) ?>: <?= money($m['revenue']) ?> (<?= (int)$m['guests'] ?> khách)</title>
                            </rect>
                            <text x="<?= $cx ?>" y="<?= $by - 7 ?>" text-anchor="middle" font-size="10.5" font-weight="700" fill="#0f2a35"><?= (int)$m['guests'] ?> kh</text>
                            <text x="<?= $cx ?>" y="<?= $h - 12 ?>" text-anchor="middle" font-size="11" fill="#52646e"><?= e($m['ym']) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
            <?php else: ?>
                <div class="empty">Chưa có dữ liệu đơn đặt tour trong khoảng thời gian đã chọn.</div>
            <?php endif; ?>
        </div>

        <div class="two-col-grid" style="margin-top:20px">
            <div class="panel" style="margin-top:0">
                <h2>Thống kê theo điểm đến</h2>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Điểm đến</th><th>Vùng</th><th>Đơn</th><th>Khách</th><th>Doanh thu</th></tr></thead>
                        <tbody>
                            <?php foreach ($byDestination as $d): ?>
                                <tr>
                                    <td><b><?= e($d['destination_name']) ?></b></td>
                                    <td><?= e($d['region']) ?></td>
                                    <td><?= (int)$d['bookings'] ?></td>
                                    <td><?= (int)$d['guests'] ?></td>
                                    <td><b><?= money($d['revenue']) ?></b></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel" style="margin-top:0">
                <h2>Phương thức thanh toán &amp; trạng thái</h2>
                <div class="table-wrap" style="margin-bottom:14px">
                    <table>
                        <thead><tr><th>Phương thức</th><th>Số đơn</th><th>Giá trị</th></tr></thead>
                        <tbody>
                            <?php foreach ($paymentRows as $pm): ?>
                                <tr>
                                    <td><?= e(payment_method_label($pm['payment_method'])) ?></td>
                                    <td><?= (int)$pm['total'] ?></td>
                                    <td><b><?= money($pm['amount']) ?></b></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Trạng thái đơn</th><th>Số lượng</th><th>Tổng tiền</th></tr></thead>
                        <tbody>
                            <?php foreach ($statusRows as $sr):
                                [$sl, $sc] = booking_status_label($sr['status']);
                            ?>
                                <tr>
                                    <td><span class="status <?= $sc ?>"><?= e($sl) ?></span></td>
                                    <td><?= (int)$sr['total'] ?></td>
                                    <td><?= money($sr['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="panel">
            <h2>Hiệu quả kinh doanh theo từng tour</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Tour</th><th>Điểm đến</th><th>Số đơn</th><th>Tổng khách</th><th>Doanh thu xác nhận</th></tr></thead>
                    <tbody>
                        <?php foreach ($topTours as $t): ?>
                            <tr>
                                <td><b><?= e($t['name']) ?></b></td>
                                <td><?= e($t['destination']) ?></td>
                                <td><?= (int)$t['bookings'] ?></td>
                                <td><?= (int)$t['guests'] ?></td>
                                <td><b><?= money($t['revenue']) ?></b></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
