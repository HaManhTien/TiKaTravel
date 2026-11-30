<?php
$adminActive = 'demand';
$summary = $run['summary'] ?? [];
$prep = $summary['preprocessing'] ?? [];
$histSeries = $summary['historical_series'] ?? [];
$fcSeries = $summary['forecast_series'] ?? [];
$allSeries = [];
foreach ($histSeries as $hs) {
    $allSeries[] = ['month' => $hs['month'], 'guests' => (float)$hs['guests'], 'bookings' => (float)$hs['bookings'], 'revenue' => (float)$hs['revenue'], 'type' => 'actual'];
}
foreach ($fcSeries as $fs) {
    $allSeries[] = ['month' => $fs['month'], 'guests' => (float)$fs['guests'], 'bookings' => (float)$fs['bookings'], 'revenue' => (float)$fs['revenue'], 'type' => 'forecast'];
}
$totalPredGuests = array_sum(array_column($fcSeries, 'guests'));
$totalPredRevenue = array_sum(array_column($fcSeries, 'revenue'));
?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">PHÂN TÍCH &amp; DỰ BÁO NHU CẦU AI</div>
                <h1>Báo cáo dự báo nhu cầu &amp; Đề xuất tối ưu</h1>
                <p>Phiên chạy gần nhất: <b>#<?= (int)$run['id'] ?></b> lúc <?= format_date($run['run_at'], 'd/m/Y H:i') ?> · Engine: <code><?= e($run['engine']) ?></code> · Tầm nhìn <?= (int)$run['horizon_months'] ?> tháng tới.</p>
            </div>
            <form method="post" action="<?= BASE_URL ?>/admin/demand/run" style="display:flex;gap:8px;align-items:center">
                <?= csrf_field() ?>
                <select name="horizon_months" style="padding:11px;border:1px solid var(--line);border-radius:7px;background:#fff">
                    <option value="1" <?= (int)$run['horizon_months'] === 1 ? 'selected' : '' ?>>Dự báo 1 tháng</option>
                    <option value="3" <?= (int)$run['horizon_months'] === 3 ? 'selected' : '' ?>>Dự báo 3 tháng</option>
                    <option value="6" <?= (int)$run['horizon_months'] === 6 ? 'selected' : '' ?>>Dự báo 6 tháng</option>
                </select>
                <button class="btn btn-primary">✦ Chạy Hệ thống AI</button>
            </form>
        </div>

        <!-- 4 BƯỚC PIPELINE HỆ THỐNG AI -->
        <div class="ai-pipeline-grid">
            <div class="ai-step-card">
                <div class="ai-step-num">01 · Thu thập &amp; tiền xử lý</div>
                <b><?= (int)($prep['valid_records'] ?? $run['valid_records']) ?> / <?= (int)($prep['total_records_collected'] ?? $run['total_records_collected']) ?> bản ghi hợp lệ</b>
                <p>Đã lọc <?= (int)($prep['cancelled_removed'] ?? 0) ?> đơn hủy, <?= (int)($prep['invalid_removed'] ?? 0) ?> bản ghi lỗi, làm mượt <?= (int)($prep['outliers_smoothed'] ?? 0) ?> điểm ngoại lệ trên <?= (int)($prep['tours_analyzed'] ?? count($tourForecasts)) ?> tour.</p>
            </div>
            <div class="ai-step-card">
                <div class="ai-step-num">02 · Phân tích xu hướng</div>
                <b>Tăng trưởng TB: <?= (float)$run['avg_growth_rate'] >= 0 ? '+' : '' ?><?= number_format((float)$run['avg_growth_rate'], 1) ?>%</b>
                <p>Hồi quy tuyến tính (OLS) kết hợp so sánh chu kỳ giúp nhận diện tour đang tăng trưởng nóng và tour suy giảm.</p>
            </div>
            <div class="ai-step-card">
                <div class="ai-step-num">03 · Dự báo nhu cầu đặt tour</div>
                <b><?= number_format($totalPredGuests, 0) ?> lượt khách (<?= (int)$run['horizon_months'] ?>T)</b>
                <p>Doanh thu kỳ vọng: <b><?= money($totalPredRevenue) ?></b> bằng mô hình Xu hướng + Làm mượt mũ + Hệ số mùa vụ.</p>
            </div>
            <div class="ai-step-card ai-step-extend">
                <div class="ai-step-num">04 · Đề xuất tối ưu vận hành</div>
                <b><?= count($recommendations) ?> đề xuất hành động</b>
                <p>Tự động gợi ý tăng lịch khởi hành, tối ưu giá mùa cao điểm và tạo khuyến mãi kích cầu cho tour thấp điểm.</p>
            </div>
        </div>

        <!-- BIỂU ĐỒ LỊCH SỬ VS DỰ BÁO NHU CẦU (SVG) -->
        <div class="panel">
            <div class="panel-head">
                <h2 style="margin:0">Biểu đồ nhu cầu thực tế &amp; dự báo lượt khách theo tháng</h2>
                <div class="chart-legend">
                    <span><i style="background:#087e80"></i> Thực tế (Lịch sử)</span>
                    <span><i style="background:#e58b29"></i> Dự báo AI</span>
                </div>
            </div>
            <?php if ($allSeries):
                $maxG = max(1, ...array_map(static fn($x) => $x['guests'], $allSeries));
                $w = 780; $h = 250; $padL = 45; $padB = 34; $padT = 24;
                $plotW = $w - $padL - 20; $plotH = $h - $padB - $padT;
                $cnt = count($allSeries);
                $barW = min(48, max(20, ($plotW / max(1, $cnt)) * 0.56));
                $linePoints = [];
            ?>
                <div class="chart-wrap">
                    <svg viewBox="0 0 <?= $w ?> <?= $h ?>" class="svg-chart">
                        <?php for ($g = 0; $g <= 4; $g++):
                            $gy = $padT + ($plotH / 4) * $g;
                            $val = round($maxG * (1 - $g / 4));
                        ?>
                            <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $w - 20 ?>" y2="<?= $gy ?>" stroke="#e7ece9" stroke-dasharray="3,3"/>
                            <text x="<?= $padL - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end" font-size="10" fill="#71808b"><?= $val ?></text>
                        <?php endfor; ?>

                        <?php foreach ($allSeries as $i => $pt):
                            $cx = $padL + ($plotW / $cnt) * ($i + 0.5);
                            $bh = ($pt['guests'] / $maxG) * $plotH;
                            $by = $padT + $plotH - $bh;
                            $fill = $pt['type'] === 'forecast' ? '#e58b29' : '#087e80';
                            $linePoints[] = round($cx, 1) . ',' . round($by, 1);
                        ?>
                            <rect x="<?= $cx - $barW / 2 ?>" y="<?= $by ?>" width="<?= $barW ?>" height="<?= max(2, $bh) ?>" rx="5" fill="<?= $fill ?>" fill-opacity="0.88"/>
                            <text x="<?= $cx ?>" y="<?= $by - 6 ?>" text-anchor="middle" font-size="10" font-weight="700" fill="#172b3a"><?= round($pt['guests'], 1) ?></text>
                            <text x="<?= $cx ?>" y="<?= $h - 12 ?>" text-anchor="middle" font-size="10" fill="<?= $pt['type'] === 'forecast' ? '#b86209' : '#52646e' ?>"><?= e($pt['month']) ?></text>
                        <?php endforeach; ?>

                        <polyline fill="none" stroke="#172b3a" stroke-width="2" stroke-dasharray="4,3" points="<?= implode(' ', $linePoints) ?>"/>
                    </svg>
                </div>
            <?php endif; ?>
        </div>

        <!-- BẢNG DỰ BÁO THEO TOUR & ĐIỂM ĐẾN -->
        <div class="panel">
            <h2>Dự báo nhu cầu theo từng tour (tổng <?= (int)$run['horizon_months'] ?> tháng tới)</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tour &amp; Điểm đến</th>
                            <th>TB lịch sử/tháng</th>
                            <th>Dự báo khách (<?= (int)$run['horizon_months'] ?>T)</th>
                            <th>Công suất dự báo</th>
                            <th>Xu hướng</th>
                            <th>Doanh thu dự báo</th>
                            <th>Độ tin cậy</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tourForecasts as $tf):
                            [$tl, $tc] = trend_label($tf['trend_direction']);
                            $occ = round((float)$tf['occupancy_forecast'], 1);
                        ?>
                            <tr>
                                <td>
                                    <b><?= e($tf['tour_name']) ?></b>
                                    <div class="muted">⌖ <?= e($tf['destination']) ?> · Sức chứa <?= (int)$tf['capacity'] ?> khách/đợt</div>
                                </td>
                                <td><?= number_format((float)$tf['hist_guests'], 1) ?> khách</td>
                                <td>
                                    <b><?= number_format((float)$tf['total_pred_guests'], 1) ?> khách</b>
                                    <div class="muted">(~<?= number_format((float)$tf['avg_pred_guests'], 1) ?>/tháng · <?= number_format((float)$tf['total_pred_bookings'], 1) ?> đơn)</div>
                                </td>
                                <td>
                                    <div class="occ-bar"><span style="width:<?= min(100, $occ) ?>%;background:<?= $occ >= 75 ? '#d9534f' : ($occ < 35 ? '#e58b29' : '#087e80') ?>"></span></div>
                                    <small><?= $occ ?>%</small>
                                </td>
                                <td>
                                    <span class="status <?= $tc ?>"><?= e($tl) ?></span>
                                    <div class="muted"><?= (float)$tf['growth_rate'] >= 0 ? '+' : '' ?><?= number_format((float)$tf['growth_rate'], 1) ?>%</div>
                                </td>
                                <td><b><?= money($tf['total_pred_revenue']) ?></b></td>
                                <td><?= number_format((float)$tf['confidence_score'], 1) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <h2>Dự báo nhu cầu theo Điểm đến</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Điểm đến</th><th>Vùng miền</th><th>Đơn dự báo</th><th>Khách dự báo</th><th>Doanh thu dự báo</th><th>Tăng trưởng TB</th></tr></thead>
                    <tbody>
                        <?php foreach ($destForecasts as $df): ?>
                            <tr>
                                <td><b><?= e($df['destination_name']) ?></b></td>
                                <td><?= e($df['region']) ?></td>
                                <td><?= number_format((float)$df['predicted_bookings'], 1) ?></td>
                                <td><b><?= number_format((float)$df['predicted_guests'], 1) ?></b></td>
                                <td><b><?= money($df['predicted_revenue']) ?></b></td>
                                <td><?= (float)$df['avg_growth_rate'] >= 0 ? '+' : '' ?><?= number_format((float)$df['avg_growth_rate'], 1) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ĐỀ XUẤT TỐI ƯU TỪ HỆ THỐNG AI -->
        <div class="panel optimize-panel" id="optimization">
            <div class="panel-head">
                <div>
                    <div class="eyebrow" style="margin-bottom:4px">ĐỀ XUẤT TỐI ƯU TỪ HỆ THỐNG AI</div>
                    <h2 style="margin:0">Đề xuất tối ưu vận hành &amp; kinh doanh (<?= count($recommendations) ?>)</h2>
                </div>
                <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/demand?extend=<?= $showOptimize ? '0' : '1' ?>#optimization">
                    <?= $showOptimize ? 'Thu gọn đề xuất' : 'Mở rộng Đề xuất tối ưu' ?>
                </a>
            </div>

            <?php if ($showOptimize): ?>
                <?php if ($recommendations): ?>
                    <div class="rec-list">
                        <?php foreach ($recommendations as $rec):
                            [$pLbl, $pCls] = priority_label($rec['priority']);
                        ?>
                            <div class="rec-card rec-status-<?= e($rec['status']) ?>">
                                <div class="rec-card-head">
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                                        <span class="tag"><?= e(recommendation_category_label($rec['category'])) ?></span>
                                        <span class="status <?= $pCls ?>"><?= e($pLbl) ?></span>
                                        <?php if ($rec['status'] === 'applied'): ?>
                                            <span class="status status-completed">✓ Đã áp dụng</span>
                                        <?php elseif ($rec['status'] === 'dismissed'): ?>
                                            <span class="status status-cancelled">Đã bỏ qua</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($rec['tour_name'])): ?>
                                        <small class="muted">Tour: <?= e($rec['tour_name']) ?></small>
                                    <?php endif; ?>
                                </div>

                                <h3><?= e($rec['title']) ?></h3>
                                <p><b>Phân tích AI:</b> <?= e($rec['rationale']) ?></p>
                                <p><b>Hành động đề xuất:</b> <?= e($rec['suggested_action']) ?></p>

                                <div class="action-group" style="margin-top:12px">
                                    <?php if ($rec['category'] === 'promotion' && !empty($rec['tour_id'])): ?>
                                        <a class="btn btn-sm btn-primary"
                                           href="<?= BASE_URL ?>/admin/promotions?suggest_tour_id=<?= (int)$rec['tour_id'] ?>&suggest_discount=<?= (int)($rec['suggested_discount'] ?? 10) ?>&suggest_name=<?= urlencode($rec['title']) ?>&rec_id=<?= (int)$rec['id'] ?>">
                                            ✦ Tạo khuyến mãi theo đề xuất này
                                        </a>
                                    <?php elseif ($rec['category'] === 'capacity' && !empty($rec['tour_id'])): ?>
                                        <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin/tours/departures?tour_id=<?= (int)$rec['tour_id'] ?>&suggest_open=1&rec_id=<?= (int)$rec['id'] ?>">
                                            ✦ Mở thêm đợt khởi hành ngay →
                                        </a>
                                    <?php elseif ($rec['category'] === 'pricing' && !empty($rec['tour_id'])): ?>
                                        <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin/tours?edit_id=<?= (int)$rec['tour_id'] ?>">
                                            Cập nhật giá tour →
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($rec['status'] !== 'applied'): ?>
                                        <form method="post" action="<?= BASE_URL ?>/admin/demand/recommendation" style="display:inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$rec['id'] ?>">
                                            <input type="hidden" name="status" value="applied">
                                            <button class="btn btn-sm btn-outline">Đánh dấu đã áp dụng</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($rec['status'] === 'new'): ?>
                                        <form method="post" action="<?= BASE_URL ?>/admin/demand/recommendation" style="display:inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$rec['id'] ?>">
                                            <input type="hidden" name="status" value="dismissed">
                                            <button class="btn btn-sm btn-danger-outline">Bỏ qua</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty">Hiện tại các chỉ số nhu cầu đều đang ở mức cân bằng.</div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
