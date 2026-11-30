<?php
$adminActive = 'reports';
$preset = $preset ?? '';

$growthBadge = static function (?float $pct): string {
    if ($pct === null) {
        return '<span class="kpi-delta is-flat">— Kỳ đầu</span>';
    }
    if ($pct > 0) {
        return '<span class="kpi-delta is-up">▲ +' . number_format($pct, 1) . '% so với kỳ trước</span>';
    }
    if ($pct < 0) {
        return '<span class="kpi-delta is-down">▼ ' . number_format($pct, 1) . '% so với kỳ trước</span>';
    }
    return '<span class="kpi-delta is-flat">• 0% so với kỳ trước</span>';
};

$totalCatRevenue = array_sum(array_map(static fn($r) => (float)$r['revenue'], $byCategory));
$totalPayAmount = array_sum(array_map(static fn($r) => (float)$r['amount'], $paymentRows));
$totalStatusOrders = array_sum(array_map(static fn($r) => (int)$r['total'], $statusRows));
$totalTourRev = max(1, array_sum(array_map(static fn($r) => (float)$r['revenue'], $topTours)));
$totalDestGuests = max(1, array_sum(array_map(static fn($r) => (int)$r['guests'], $byDestination)));

$palette = ['#087e80', '#10a396', '#e68a24', '#2563eb', '#8b5cf6', '#ec4899', '#14b8a6'];
$avgOcc = $occupancyRows
    ? round(array_sum(array_map(static fn($o) => (float)$o['fill_rate'], $occupancyRows)) / count($occupancyRows), 1)
    : 0.0;
?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">THỐNG KÊ &amp; BÁO CÁO KINH DOANH</div>
                <h1>Trung tâm Phân tích &amp; Báo cáo</h1>
                <p>Theo dõi tăng trưởng doanh thu, cơ cấu danh mục, kênh thanh toán, công suất lấp đầy đợt khởi hành và hiệu quả khuyến mãi từ <b><?= format_date($from) ?></b> đến <b><?= format_date($to) ?></b>.</p>
            </div>
            <div class="report-head-actions">
                <button type="button" class="btn btn-outline" onclick="window.print()">
                    <?= svg_icon('eye', 15) ?> In báo cáo
                </button>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/reports/export?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>&category_id=<?= (int)$categoryId ?>">
                    <?= svg_icon('download', 15) ?> Xuất CSV (Excel)
                </a>
            </div>
        </div>

        <!-- BỘ LỌC NHANH THEO KỲ & DANH MỤC -->
        <div class="report-filter-card">
            <div class="report-presets">
                <span class="report-preset-label">Mốc nhanh:</span>
                <?php
                $presets = [
                    '30d' => '30 ngày qua',
                    '90d' => '3 tháng',
                    '6m' => '6 tháng',
                    'ytd' => 'Từ đầu năm',
                    '1y' => '12 tháng',
                    'all' => 'Toàn bộ',
                ];
                foreach ($presets as $pk => $pl):
                ?>
                    <a class="qpill <?= $preset === $pk ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/reports?preset=<?= $pk ?>&category_id=<?= (int)$categoryId ?>">
                        <?= e($pl) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="get" action="<?= BASE_URL ?>/admin/reports" class="filter-bar compact-filter report-filter-form">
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
                    <button class="btn btn-primary">Áp dụng bộ lọc</button>
                </div>
            </form>
        </div>

        <!-- 6 THẺ KPI CHUYÊN SÂU KÈM SO SÁNH KỲ TRƯỚC -->
        <div class="report-kpi-grid">
            <div class="stat-card report-kpi-card is-primary">
                <div class="stat-card-top">
                    <span>Doanh thu xác nhận</span>
                    <span class="stat-ico stat-ico-green"><?= svg_icon('wallet', 18) ?></span>
                </div>
                <b><?= money($summary['total_revenue']) ?></b>
                <?= $growthBadge($summary['revenue_growth_pct']) ?>
                <div class="kpi-sub">Đã thực thu: <strong><?= money($summary['paid_revenue']) ?></strong> · Chờ duyệt: <?= money($summary['pending_revenue']) ?></div>
            </div>

            <div class="stat-card report-kpi-card">
                <div class="stat-card-top">
                    <span>Tổng đơn &amp; Tỷ lệ chốt</span>
                    <span class="stat-ico stat-ico-blue"><?= svg_icon('calendar', 18) ?></span>
                </div>
                <b><?= (int)$summary['total_bookings'] ?> đơn <small class="muted">(<?= $summary['conversion_rate'] ?>%)</small></b>
                <?= $growthBadge($summary['bookings_growth_pct']) ?>
                <div class="kpi-sub">Xác nhận/Hoàn thành: <strong><?= (int)$summary['confirmed_bookings'] ?></strong> · Chờ xử lý: <?= (int)$summary['pending_bookings'] ?></div>
            </div>

            <div class="stat-card report-kpi-card">
                <div class="stat-card-top">
                    <span>Tổng lượt khách</span>
                    <span class="stat-ico"><?= svg_icon('users', 18) ?></span>
                </div>
                <b><?= number_format((int)$summary['total_guests']) ?> khách</b>
                <?= $growthBadge($summary['guests_growth_pct']) ?>
                <div class="kpi-sub">Người lớn: <strong><?= (int)$summary['adults_total'] ?></strong> · Trẻ em: <strong><?= (int)$summary['children_total'] ?></strong></div>
            </div>

            <div class="stat-card report-kpi-card">
                <div class="stat-card-top">
                    <span>Giá trị đơn TB (AOV)</span>
                    <span class="stat-ico stat-ico-green"><?= svg_icon('trend', 18) ?></span>
                </div>
                <b><?= money($summary['avg_order_value']) ?></b>
                <div class="kpi-sub" style="margin-top:8px">Doanh thu gộp trước KM: <strong><?= money($summary['gross_revenue']) ?></strong></div>
                <div class="kpi-sub">Kỳ so sánh: <?= format_date($summary['prev_from']) ?> – <?= format_date($summary['prev_to']) ?></div>
            </div>

            <div class="stat-card report-kpi-card">
                <div class="stat-card-top">
                    <span>Chi phí khuyến mãi</span>
                    <span class="stat-ico stat-ico-amber"><?= svg_icon('tag', 18) ?></span>
                </div>
                <b><?= money($summary['total_discount']) ?></b>
                <div class="kpi-sub" style="margin-top:8px">Áp dụng trên <strong><?= (int)$summary['promo_orders'] ?></strong> đơn đặt tour</div>
                <div class="kpi-sub">Chiếm <strong><?= $summary['discount_rate'] ?>%</strong> tổng doanh thu gộp</div>
            </div>

            <div class="stat-card report-kpi-card">
                <div class="stat-card-top">
                    <span>Tỷ lệ hủy &amp; Công suất</span>
                    <span class="stat-ico <?= $summary['cancel_rate'] > 20 ? 'stat-ico-amber' : 'stat-ico-blue' ?>"><?= svg_icon('chart', 18) ?></span>
                </div>
                <b><?= $summary['cancel_rate'] ?>% hủy <small class="muted">· <?= $avgOcc ?>% đầy</small></b>
                <div class="kpi-sub" style="margin-top:8px">Số đơn đã hủy: <strong><?= (int)$summary['cancelled_bookings'] ?></strong> / <?= (int)$summary['total_bookings'] ?> đơn</div>
                <div class="kpi-sub">TB lấp đầy trên <?= count($occupancyRows) ?> đợt sắp khởi hành</div>
            </div>
        </div>

        <!-- BIỂU ĐỒ KẾT HỢP 2 TRỤC: DOANH THU (CỘT) + LƯỢT KHÁCH (ĐƯỜNG) -->
        <div class="panel report-panel">
            <div class="panel-head">
                <div>
                    <h2 style="margin:0">Diễn biến doanh thu &amp; lượt khách theo tháng</h2>
                    <small class="muted">Kết hợp cột doanh thu xác nhận (trục trái) và đường xu hướng lượt khách (trục phải) — rê chuột vào từng tháng để xem chi tiết.</small>
                </div>
                <div class="chart-legend">
                    <span><i style="background:#087e80"></i> Doanh thu xác nhận</span>
                    <span><i style="background:#e68a24"></i> Lượt khách đặt</span>
                </div>
            </div>
            <?php if ($monthly):
                $maxRev = max(1, ...array_map(static fn($m) => (float)$m['revenue'], $monthly));
                $maxGuests = max(1, ...array_map(static fn($m) => (int)$m['guests'], $monthly));
                $w = 820; $h = 286; $padL = 62; $padR = 52; $padB = 38; $padT = 32;
                $plotW = $w - $padL - $padR;
                $plotH = $h - $padB - $padT;
                $cnt = count($monthly);
                $barW = min(54, max(20, ($plotW / max(1, $cnt)) * 0.48));
                $guestPts = [];
            ?>
                <div class="chart-wrap report-chart-stage" id="reportComboStage">
                    <div class="report-chart-tooltip" id="reportComboTooltip" hidden></div>
                    <svg viewBox="0 0 <?= $w ?> <?= $h ?>" class="svg-chart">
                        <defs>
                            <linearGradient id="revBarGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10a396"/>
                                <stop offset="100%" stop-color="#065d61"/>
                            </linearGradient>
                            <linearGradient id="guestAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#e68a24" stop-opacity="0.22"/>
                                <stop offset="100%" stop-color="#e68a24" stop-opacity="0.01"/>
                            </linearGradient>
                        </defs>
                        <?php for ($g = 0; $g <= 4; $g++):
                            $gy = $padT + ($plotH / 4) * $g;
                            $revTick = $maxRev * (1 - $g / 4);
                            $gTick = round($maxGuests * (1 - $g / 4));
                        ?>
                            <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $w - $padR ?>" y2="<?= $gy ?>" stroke="#e5eeeb" stroke-dasharray="3,3"/>
                            <text x="<?= $padL - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end" font-size="10.5" fill="#687c86"><?= $revTick >= 1000000 ? round($revTick / 1000000, 1) . 'tr' : number_format($revTick / 1000, 0) . 'k' ?></text>
                            <text x="<?= $w - $padR + 8 ?>" y="<?= $gy + 4 ?>" text-anchor="start" font-size="10.5" fill="#c07016"><?= $gTick ?> kh</text>
                        <?php endfor; ?>

                        <?php foreach ($monthly as $i => $m):
                            $cx = $padL + ($plotW / $cnt) * ($i + 0.5);
                            $rev = (float)$m['revenue'];
                            $guests = (int)$m['guests'];
                            $bh = ($rev / $maxRev) * $plotH;
                            $by = $padT + $plotH - $bh;
                            $gy = $padT + $plotH - (($guests / $maxGuests) * $plotH);
                            $guestPts[] = ['x' => round($cx, 1), 'y' => round($gy, 1), 'm' => $m];
                        ?>
                            <rect class="report-bar-hit"
                                  x="<?= round($cx - $barW / 2, 1) ?>"
                                  y="<?= round($by, 1) ?>"
                                  width="<?= round($barW, 1) ?>"
                                  height="<?= round(max(4, $bh), 1) ?>"
                                  rx="7"
                                  fill="url(#revBarGrad)"
                                  data-tip-month="<?= e($m['ym']) ?>"
                                  data-tip-rev="<?= e(money($rev)) ?>"
                                  data-tip-orders="<?= (int)$m['bookings'] ?> đơn"
                                  data-tip-guests="<?= $guests ?> khách"
                                  data-tip-disc="<?= e(money((float)($m['discount'] ?? 0))) ?>"/>
                            <text x="<?= round($cx, 1) ?>" y="<?= round($by - 7, 1) ?>" text-anchor="middle" font-size="10" font-weight="700" fill="#0f2a35"><?= $rev >= 1000000 ? round($rev / 1000000, 1) . 'tr' : round($rev / 1000) . 'k' ?></text>
                            <text x="<?= round($cx, 1) ?>" y="<?= $h - 12 ?>" text-anchor="middle" font-size="11" font-weight="600" fill="#4f646e"><?= e($m['ym']) ?></text>
                        <?php endforeach; ?>

                        <?php if (count($guestPts) >= 2):
                            $poly = implode(' ', array_map(static fn($p) => $p['x'] . ',' . $p['y'], $guestPts));
                            $area = $guestPts[0]['x'] . ',' . ($padT + $plotH) . ' ' . $poly . ' ' . end($guestPts)['x'] . ',' . ($padT + $plotH);
                        ?>
                            <polygon points="<?= $area ?>" fill="url(#guestAreaGrad)"/>
                            <polyline fill="none" stroke="#e68a24" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" points="<?= $poly ?>"/>
                        <?php endif; ?>

                        <?php foreach ($guestPts as $pt): ?>
                            <circle class="report-bar-hit"
                                    cx="<?= $pt['x'] ?>" cy="<?= $pt['y'] ?>" r="4.6"
                                    fill="#fff" stroke="#e68a24" stroke-width="2.5"
                                    data-tip-month="<?= e($pt['m']['ym']) ?>"
                                    data-tip-rev="<?= e(money((float)$pt['m']['revenue'])) ?>"
                                    data-tip-orders="<?= (int)$pt['m']['bookings'] ?> đơn"
                                    data-tip-guests="<?= (int)$pt['m']['guests'] ?> khách"
                                    data-tip-disc="<?= e(money((float)($pt['m']['discount'] ?? 0))) ?>"/>
                        <?php endforeach; ?>
                    </svg>
                </div>
            <?php else: ?>
                <div class="empty">Chưa có dữ liệu đơn đặt tour trong khoảng thời gian đã chọn.</div>
            <?php endif; ?>
        </div>

        <!-- HÀNG PHÂN TÍCH TRỰC QUAN 2 CỘT: DONUT DANH MỤC + KÊNH THANH TOÁN & PHỄU TRẠNG THÁI -->
        <div class="two-col-grid" style="margin-top:20px">
            <div class="panel report-panel" style="margin-top:0">
                <h2 style="margin-bottom:4px">Cơ cấu doanh thu theo danh mục tour</h2>
                <small class="muted" style="display:block;margin-bottom:14px">Tỷ trọng doanh thu xác nhận trên 6 nhóm sản phẩm du lịch.</small>
                <?php if ($totalCatRevenue > 0):
                    $r = 66;
                    $circ = 2 * M_PI * $r;
                    $offset = 0.0;
                ?>
                    <div class="report-donut-layout">
                        <div class="report-donut-svg-wrap">
                            <svg viewBox="0 0 180 180" class="report-donut-svg">
                                <circle cx="90" cy="90" r="<?= $r ?>" fill="none" stroke="#eef4f2" stroke-width="22"/>
                                <?php foreach ($byCategory as $idx => $cat):
                                    $val = (float)$cat['revenue'];
                                    if ($val <= 0) continue;
                                    $frac = $val / $totalCatRevenue;
                                    $dash = $frac * $circ;
                                    $color = $palette[$idx % count($palette)];
                                ?>
                                    <circle cx="90" cy="90" r="<?= $r ?>"
                                            fill="none"
                                            stroke="<?= $color ?>"
                                            stroke-width="22"
                                            stroke-dasharray="<?= round($dash, 2) ?> <?= round($circ - $dash, 2) ?>"
                                            stroke-dashoffset="<?= round(-$offset, 2) ?>"
                                            transform="rotate(-90 90 90)">
                                        <title><?= e($cat['name']) ?>: <?= money($val) ?> (<?= round($frac * 100, 1) ?>%)</title>
                                    </circle>
                                <?php $offset += $dash; endforeach; ?>
                            </svg>
                            <div class="report-donut-center">
                                <small>Tổng cộng</small>
                                <b><?= $totalCatRevenue >= 1000000 ? round($totalCatRevenue / 1000000, 1) . 'tr' : money($totalCatRevenue) ?></b>
                            </div>
                        </div>

                        <div class="report-donut-legend">
                            <?php foreach ($byCategory as $idx => $cat):
                                $val = (float)$cat['revenue'];
                                $pct = $totalCatRevenue > 0 ? round(($val / $totalCatRevenue) * 100, 1) : 0;
                                $color = $palette[$idx % count($palette)];
                            ?>
                                <div class="report-legend-row">
                                    <span class="report-legend-dot" style="background:<?= $color ?>"></span>
                                    <div class="report-legend-info">
                                        <b><?= e($cat['name']) ?></b>
                                        <small><?= (int)$cat['bookings'] ?> đơn · <?= (int)$cat['guests'] ?> khách</small>
                                    </div>
                                    <div class="report-legend-val">
                                        <b><?= $pct ?>%</b>
                                        <small><?= money($val) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty">Chưa có doanh thu phát sinh theo danh mục trong kỳ này.</div>
                <?php endif; ?>
            </div>

            <div class="panel report-panel" style="margin-top:0">
                <h2 style="margin-bottom:4px">Kênh thanh toán &amp; Phễu trạng thái đơn</h2>
                <small class="muted" style="display:block;margin-bottom:14px">Tỷ lệ khách sử dụng từng phương thức thanh toán và tình trạng xử lý đơn.</small>

                <div class="report-subhead">Phân bổ phương thức thanh toán</div>
                <?php if ($paymentRows): ?>
                    <div class="report-bars-list">
                        <?php foreach ($paymentRows as $idx => $pm):
                            $amt = (float)$pm['amount'];
                            $pct = $totalPayAmount > 0 ? round(($amt / $totalPayAmount) * 100, 1) : 0;
                            $barColor = match ($pm['payment_method']) {
                                'payos' => '#087e80',
                                'bank' => '#2563eb',
                                'cash' => '#e68a24',
                                default => $palette[$idx % count($palette)],
                            };
                        ?>
                            <div class="report-bar-item">
                                <div class="report-bar-head">
                                    <span><b><?= e(payment_method_label($pm['payment_method'])) ?></b> <small class="muted">(<?= (int)$pm['total'] ?> đơn)</small></span>
                                    <span><b><?= money($amt) ?></b> <small class="muted">· <?= $pct ?>%</small></span>
                                </div>
                                <div class="report-progress-track">
                                    <div class="report-progress-fill" style="width:<?= max(3, $pct) ?>%;background:<?= $barColor ?>"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="muted" style="margin-bottom:14px">Chưa có dữ liệu thanh toán.</div>
                <?php endif; ?>

                <div class="report-subhead" style="margin-top:18px">Tình trạng xử lý đơn đặt tour</div>
                <?php if ($statusRows): ?>
                    <div class="report-bars-list">
                        <?php foreach ($statusRows as $sr):
                            [$sl, $sc] = booking_status_label($sr['status']);
                            $cntOrder = (int)$sr['total'];
                            $pctOrder = $totalStatusOrders > 0 ? round(($cntOrder / $totalStatusOrders) * 100, 1) : 0;
                            $stColor = match ($sr['status']) {
                                'completed' => '#16a34a',
                                'confirmed' => '#087e80',
                                'pending' => '#e68a24',
                                'cancelled' => '#dc2626',
                                default => '#64748b',
                            };
                        ?>
                            <div class="report-bar-item">
                                <div class="report-bar-head">
                                    <span><span class="status <?= $sc ?>"><?= e($sl) ?></span></span>
                                    <span><b><?= $cntOrder ?> đơn</b> <small class="muted">(<?= $pctOrder ?>% · <?= money((float)$sr['amount']) ?>)</small></span>
                                </div>
                                <div class="report-progress-track">
                                    <div class="report-progress-fill" style="width:<?= max(3, $pctOrder) ?>%;background:<?= $stColor ?>"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="muted">Chưa có dữ liệu trạng thái đơn.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- KHU VỰC BÁO CÁO CHUYÊN SÂU THEO TAB -->
        <div class="panel report-panel" id="reportDetailTabs">
            <div class="report-tabs-bar" role="tablist">
                <button type="button" class="report-tab is-active" data-report-tab="tours">
                    <?= svg_icon('compass', 15) ?> Hiệu quả theo Tour <em><?= count($topTours) ?></em>
                </button>
                <button type="button" class="report-tab" data-report-tab="destinations">
                    <?= svg_icon('map-pin', 15) ?> Theo Điểm đến <em><?= count($byDestination) ?></em>
                </button>
                <button type="button" class="report-tab" data-report-tab="occupancy">
                    <?= svg_icon('calendar', 15) ?> Lấp đầy Đợt khởi hành <em><?= count($occupancyRows) ?></em>
                </button>
                <button type="button" class="report-tab" data-report-tab="promos">
                    <?= svg_icon('tag', 15) ?> Khuyến mãi &amp; Khách VIP
                </button>
            </div>

            <!-- TAB 1: HIỆU QUẢ THEO TOUR -->
            <div class="report-tab-pane is-active" data-report-pane="tours">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>#</th><th>Tour &amp; Danh mục</th><th>Đánh giá</th><th>Đơn</th><th>Khách</th><th>Doanh thu &amp; Tỷ trọng</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topTours as $idx => $t):
                                $rev = (float)$t['revenue'];
                                $share = round(($rev / $totalTourRev) * 100, 1);
                            ?>
                                <tr>
                                    <td><span class="rank-pill <?= $idx < 3 ? 'is-top' : '' ?>">#<?= $idx + 1 ?></span></td>
                                    <td>
                                        <div class="table-tour-cell">
                                            <?php if (!empty($t['image'])): ?><img class="table-thumb" src="<?= e($t['image']) ?>" alt=""><?php endif; ?>
                                            <div>
                                                <b><?= e($t['name']) ?></b>
                                                <div class="muted"><?= e($t['destination']) ?> · <?= e($t['category_name']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ((float)$t['avg_rating'] > 0): ?>
                                            <span class="rating-inline"><?= svg_icon('star', 13) ?> <?= number_format((float)$t['avg_rating'], 1) ?></span>
                                        <?php else: ?>
                                            <span class="muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int)$t['bookings'] ?></td>
                                    <td><b><?= (int)$t['guests'] ?></b></td>
                                    <td style="min-width:190px">
                                        <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:4px">
                                            <b><?= money($rev) ?></b>
                                            <small class="muted"><?= $share ?>%</small>
                                        </div>
                                        <div class="report-progress-track">
                                            <div class="report-progress-fill" style="width:<?= max($rev > 0 ? 4 : 0, $share) ?>%;background:var(--teal)"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (!$topTours): ?><div class="empty">Không có tour nào phù hợp bộ lọc.</div><?php endif; ?>
                </div>
            </div>

            <!-- TAB 2: THEO ĐIỂM ĐẾN -->
            <div class="report-tab-pane" data-report-pane="destinations" hidden>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>#</th><th>Điểm đến</th><th>Vùng miền</th><th>Số đơn</th><th>Lượt khách &amp; Tỷ trọng</th><th>Doanh thu xác nhận</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($byDestination as $idx => $d):
                                $gPct = round(((int)$d['guests'] / $totalDestGuests) * 100, 1);
                            ?>
                                <tr>
                                    <td><span class="rank-pill <?= $idx < 3 ? 'is-top' : '' ?>">#<?= $idx + 1 ?></span></td>
                                    <td><b><?= e($d['destination_name']) ?></b></td>
                                    <td><span class="tag tag-soft"><?= e($d['region']) ?></span></td>
                                    <td><?= (int)$d['bookings'] ?></td>
                                    <td style="min-width:170px">
                                        <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                                            <b><?= (int)$d['guests'] ?> khách</b>
                                            <small class="muted"><?= $gPct ?>%</small>
                                        </div>
                                        <div class="report-progress-track">
                                            <div class="report-progress-fill" style="width:<?= max(4, $gPct) ?>%;background:#e68a24"></div>
                                        </div>
                                    </td>
                                    <td><b><?= money((float)$d['revenue']) ?></b></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (!$byDestination): ?><div class="empty">Chưa có dữ liệu điểm đến trong kỳ đã chọn.</div><?php endif; ?>
                </div>
            </div>

            <!-- TAB 3: TỶ LỆ LẤP ĐẦY ĐỢT KHỞI HÀNH -->
            <div class="report-tab-pane" data-report-pane="occupancy" hidden>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Tour &amp; Điểm đến</th><th>Ngày khởi hành</th><th>Đã đặt / Sức chứa</th><th>Tỷ lệ lấp đầy</th><th>Trạng thái</th><th>Quản lý</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($occupancyRows as $occ):
                                $fill = (float)$occ['fill_rate'];
                                $fillColor = $fill >= 85 ? '#dc2626' : ($fill >= 50 ? '#087e80' : '#e68a24');
                                [$stLbl, $stCls] = departure_status_label($occ['status'], (int)$occ['remaining'], $occ['departure_date']);
                            ?>
                                <tr>
                                    <td>
                                        <b><?= e($occ['tour_name']) ?></b>
                                        <div class="muted"><?= e($occ['destination']) ?> · <?= money((float)$occ['price']) ?>/khách</div>
                                    </td>
                                    <td>
                                        <b><?= format_date($occ['departure_date']) ?></b>
                                        <div class="muted">Về <?= format_date($occ['return_date']) ?></div>
                                    </td>
                                    <td><b><?= (int)$occ['booked_guests'] ?></b> / <?= (int)$occ['capacity'] ?> <small class="muted">(còn <?= (int)$occ['remaining'] ?>)</small></td>
                                    <td style="min-width:160px">
                                        <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                                            <b><?= $fill ?>%</b>
                                            <small class="muted"><?= $fill >= 85 ? 'Gần kín' : ($fill >= 50 ? 'Ổn định' : 'Cần đẩy bán') ?></small>
                                        </div>
                                        <div class="report-progress-track">
                                            <div class="report-progress-fill" style="width:<?= max($fill > 0 ? 4 : 0, $fill) ?>%;background:<?= $fillColor ?>"></div>
                                        </div>
                                    </td>
                                    <td><span class="status <?= $stCls ?>"><?= e($stLbl) ?></span></td>
                                    <td><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/tours/departures?tour_id=<?= (int)$occ['tour_id'] ?>">Mở lịch →</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (!$occupancyRows): ?><div class="empty">Không có đợt khởi hành sắp tới nào phù hợp bộ lọc.</div><?php endif; ?>
                </div>
            </div>

            <!-- TAB 4: HIỆU QUẢ KHUYẾN MÃI & KHÁCH HÀNG VIP -->
            <div class="report-tab-pane" data-report-pane="promos" hidden>
                <div class="two-col-grid">
                    <div>
                        <div class="report-subhead" style="margin-bottom:10px">Hiệu quả mã khuyến mãi trong kỳ</div>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Mã KM</th><th>Đơn dùng</th><th>Chiết khấu</th><th>Doanh thu thu về</th></tr></thead>
                                <tbody>
                                    <?php foreach ($promoStats as $ps): ?>
                                        <tr>
                                            <td>
                                                <code><?= e($ps['code']) ?></code>
                                                <div class="muted"><?= e($ps['name']) ?></div>
                                            </td>
                                            <td><b><?= (int)$ps['orders'] ?></b> <small class="muted">(<?= (int)$ps['used_count'] ?>/<?= (int)$ps['usage_limit'] ?>)</small></td>
                                            <td><?= money((float)$ps['total_discount']) ?></td>
                                            <td><b><?= money((float)$ps['attributed_revenue']) ?></b></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if (!$promoStats): ?><div class="empty">Chưa có đơn hàng sử dụng mã khuyến mãi trong kỳ này.</div><?php endif; ?>
                        </div>
                    </div>

                    <div>
                        <div class="report-subhead" style="margin-bottom:10px">Top khách hàng chi tiêu cao nhất</div>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Khách hàng</th><th>Đơn</th><th>Khách</th><th>Tổng chi tiêu</th></tr></thead>
                                <tbody>
                                    <?php foreach ($topCustomers as $cu): ?>
                                        <tr>
                                            <td>
                                                <b><?= e($cu['name']) ?></b>
                                                <div class="muted"><?= e($cu['email']) ?></div>
                                            </td>
                                            <td><?= (int)$cu['orders'] ?></td>
                                            <td><?= (int)$cu['total_guests'] ?></td>
                                            <td><b><?= money((float)$cu['total_spent']) ?></b></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if (!$topCustomers): ?><div class="empty">Chưa có dữ liệu khách hàng trong kỳ này.</div><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
