<?php

require_once __DIR__ . '/../models/AIForecast.php';

/**
 * AIService – Hiện thực phân hệ Actor "Hệ thống AI" trong sơ đồ OTMBS_AI:
 *   1. Thu thập & tiền xử lý
 *   2. Phân tích xu hướng
 *   3. Dự báo nhu cầu đặt tour
 *   4. Đề xuất tối ưu (<<Extend>> Xem báo cáo dự báo nhu cầu)
 */
class AIService
{
    private PDO $db;
    private AIForecast $forecastModel;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->forecastModel = new AIForecast();
    }

    public function runPipeline(int $horizonMonths = 3): int
    {
        $horizonMonths = max(1, min(6, $horizonMonths));
        $payload = $this->collectDataset($horizonMonths);

        // Thử chạy mô hình Python trước; nếu môi trường không có Python thì chạy engine PHP tương đương
        $result = $this->runPythonEngine($payload);
        if ($result === null) {
            $result = $this->runPhpEngine($payload);
        }

        return $this->forecastModel->saveRunResult($result);
    }

    private function collectDataset(int $horizonMonths): array
    {
        // Lấy cửa sổ 6 tháng gần nhất (kể cả tháng hiện tại)
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[] = date('Y-m', strtotime("first day of -$i month"));
        }

        $tours = $this->db->query(
            'SELECT t.id, t.name, t.destination, t.destination_id, t.price, t.capacity,
                    COALESCE(AVG(r.rating), 0) AS avg_rating,
                    COUNT(r.id) AS review_count
             FROM tours t
             LEFT JOIN reviews r ON r.tour_id = t.id
             WHERE t.status = "active"
             GROUP BY t.id
             ORDER BY t.id ASC'
        )->fetchAll();

        $minMonth = $months[0] . '-01';
        $bStmt = $this->db->prepare(
            'SELECT id, tour_id, quantity, total_amount, status,
                    DATE_FORMAT(created_at, "%Y-%m") AS ym
             FROM bookings
             WHERE created_at >= ?
             ORDER BY created_at ASC'
        );
        $bStmt->execute([$minMonth]);
        $bookings = $bStmt->fetchAll();

        return [
            'horizon_months' => $horizonMonths,
            'months' => $months,
            'tours' => array_map(static fn($t) => [
                'id' => (int)$t['id'],
                'name' => $t['name'],
                'destination' => $t['destination'],
                'destination_id' => $t['destination_id'] !== null ? (int)$t['destination_id'] : null,
                'price' => (float)$t['price'],
                'capacity' => (int)$t['capacity'],
                'avg_rating' => round((float)$t['avg_rating'], 2),
                'review_count' => (int)$t['review_count'],
            ], $tours),
            'bookings' => array_map(static fn($b) => [
                'id' => (int)$b['id'],
                'tour_id' => (int)$b['tour_id'],
                'quantity' => (int)$b['quantity'],
                'total_amount' => (float)$b['total_amount'],
                'status' => $b['status'],
                'ym' => $b['ym'],
            ], $bookings),
        ];
    }

    private function runPythonEngine(array $payload): ?array
    {
        $script = realpath(__DIR__ . '/../../ai_service/forecast_engine.py');
        if (!$script || !function_exists('proc_open')) {
            return null;
        }

        $pythonBin = defined('PYTHON_BIN') ? PYTHON_BIN : 'python';
        $cmd = escapeshellcmd($pythonBin) . ' ' . escapeshellarg($script);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            return null;
        }

        fwrite($pipes[0], json_encode($payload, JSON_UNESCAPED_UNICODE));
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($proc);
        if ($exitCode !== 0 || !$stdout) {
            return null;
        }

        $decoded = json_decode($stdout, true);
        if (!is_array($decoded) || !isset($decoded['forecasts'])) {
            return null;
        }

        return $decoded;
    }

    /**
     * Fallback PHP thuần sử dụng cùng thuật toán Hồi quy tuyến tính + Exponential Smoothing + Hệ số mùa vụ.
     */
    private function runPhpEngine(array $payload): array
    {
        $horizon = (int)($payload['horizon_months'] ?? 3);
        $months = $payload['months'] ?? [date('Y-m')];
        $tours = $payload['tours'] ?? [];
        $rawBookings = $payload['bookings'] ?? [];

        $totalCollected = count($rawBookings);
        $validBookings = [];
        $cancelledRemoved = 0;
        $invalidRemoved = 0;

        foreach ($rawBookings as $b) {
            if (($b['status'] ?? '') === 'cancelled') {
                $cancelledRemoved++;
                continue;
            }
            if ((int)($b['quantity'] ?? 0) <= 0 || strlen((string)($b['ym'] ?? '')) !== 7) {
                $invalidRemoved++;
                continue;
            }
            $validBookings[] = $b;
        }

        $lastMonth = end($months);
        $futureMonths = [];
        for ($i = 1; $i <= $horizon; $i++) {
            $futureMonths[] = date('Y-m', strtotime($lastMonth . '-01 +' . $i . ' month'));
        }

        $tourMonthB = [];
        $tourMonthG = [];
        foreach ($tours as $t) {
            foreach ($months as $m) {
                $tourMonthB[$t['id']][$m] = 0;
                $tourMonthG[$t['id']][$m] = 0;
            }
        }
        $monthlyTotals = [];
        foreach ($months as $m) {
            $monthlyTotals[$m] = ['bookings' => 0, 'guests' => 0, 'revenue' => 0.0];
        }

        foreach ($validBookings as $b) {
            $tid = (int)$b['tour_id'];
            $ym = $b['ym'];
            if (isset($tourMonthB[$tid][$ym])) {
                $tourMonthB[$tid][$ym] += 1;
                $tourMonthG[$tid][$ym] += (int)$b['quantity'];
            }
            if (isset($monthlyTotals[$ym])) {
                $monthlyTotals[$ym]['bookings'] += 1;
                $monthlyTotals[$ym]['guests'] += (int)$b['quantity'];
                $monthlyTotals[$ym]['revenue'] += (float)$b['total_amount'];
            }
        }

        $seasonFactors = [1 => 1.08, 2 => 1.10, 3 => 0.96, 4 => 1.06, 5 => 1.02, 6 => 1.15, 7 => 1.18, 8 => 1.12, 9 => 0.94, 10 => 0.95, 11 => 1.00, 12 => 1.14];
        $forecasts = [];
        $recommendations = [];
        $growthRates = [];
        $tourTrends = [];
        $n = count($months);

        foreach ($tours as $tour) {
            $tid = (int)$tour['id'];
            $destId = $tour['destination_id'];
            $price = (float)$tour['price'];
            $capacity = max(1, (int)$tour['capacity']);
            $avgRating = (float)$tour['avg_rating'];
            $reviewCount = (int)$tour['review_count'];

            $bSeries = array_values($tourMonthB[$tid]);
            $gSeries = array_values($tourMonthG[$tid]);

            $histAvgB = $n > 0 ? array_sum($bSeries) / $n : 0.0;
            $histAvgG = $n > 0 ? array_sum($gSeries) / $n : 0.0;

            [$bInt, $bSlope] = $this->linearRegression($bSeries);
            [$gInt, $gSlope] = $this->linearRegression($gSeries);

            $half = max(1, intdiv($n, 2));
            $firstHalf = array_sum(array_slice($gSeries, 0, $half)) / $half;
            $secondSlice = array_slice($gSeries, $half);
            $secondHalf = count($secondSlice) > 0 ? array_sum($secondSlice) / count($secondSlice) : $firstHalf;

            if ($firstHalf > 0) {
                $growthRate = (($secondHalf - $firstHalf) / $firstHalf) * 100.0;
            } elseif ($secondHalf > 0) {
                $growthRate = 50.0;
            } else {
                $growthRate = 0.0;
            }
            $growthRate = max(-85.0, min(180.0, round($growthRate, 1)));
            $growthRates[] = $growthRate;

            if ($growthRate >= 12.0 || $bSlope >= 0.35) {
                $trendDir = 'up';
            } elseif ($growthRate <= -12.0 || $bSlope <= -0.3) {
                $trendDir = 'down';
            } else {
                $trendDir = 'stable';
            }

            $nonZero = count(array_filter($bSeries, static fn($v) => $v > 0));
            $coverage = $nonZero / max(1, $n);
            $baseConf = 62.0 + 24.0 * $coverage;

            $ewmaB = $bSeries[0] ?? 0.0;
            $ewmaG = $gSeries[0] ?? 0.0;
            for ($i = 1; $i < $n; $i++) {
                $ewmaB = 0.45 * $bSeries[$i] + 0.55 * $ewmaB;
                $ewmaG = 0.45 * $gSeries[$i] + 0.55 * $ewmaG;
            }

            $totalPredGuests = 0.0;
            $nextOcc = 0.0;
            foreach ($futureMonths as $idx => $ym) {
                $step = $idx + 1;
                $monthNum = (int)substr($ym, 5, 2);
                $sf = $seasonFactors[$monthNum] ?? 1.0;

                $linB = max(0.0, $bInt + $bSlope * ($n - 1 + $step));
                $linG = max(0.0, $gInt + $gSlope * ($n - 1 + $step));

                $predB = max(0.2, (0.65 * $linB + 0.35 * max($ewmaB, $histAvgB)) * $sf);
                $predG = max(0.5, (0.65 * $linG + 0.35 * max($ewmaG, $histAvgG)) * $sf);
                $avgParty = $histAvgB > 0 ? ($histAvgG / $histAvgB) : 2.0;
                if ($predG < $predB) {
                    $predG = $predB * max(1.5, $avgParty);
                }

                $predB = round($predB, 1);
                $predG = round($predG, 1);
                $predRev = round($predG * $price, 0);
                $occ = min(160.0, round(($predG / $capacity) * 100.0, 1));
                $conf = round(max(55.0, min(95.0, $baseConf - $idx * 3.5)), 1);

                if ($step === 1) {
                    $nextOcc = $occ;
                }
                $totalPredGuests += $predG;

                $forecasts[] = [
                    'tour_id' => $tid,
                    'destination_id' => $destId,
                    'target_month' => $ym,
                    'historical_avg_bookings' => round($histAvgB, 2),
                    'historical_avg_guests' => round($histAvgG, 2),
                    'predicted_bookings' => $predB,
                    'predicted_guests' => $predG,
                    'predicted_revenue' => $predRev,
                    'trend_direction' => $trendDir,
                    'growth_rate' => $growthRate,
                    'confidence_score' => $conf,
                    'occupancy_forecast' => $occ,
                ];
            }

            $avgPredGuests = round($totalPredGuests / $horizon, 1);
            $avgOcc = round(($avgPredGuests / $capacity) * 100.0, 1);

            $tourTrends[] = [
                'tour_id' => $tid,
                'name' => $tour['name'],
                'destination' => $tour['destination'],
                'trend_direction' => $trendDir,
                'growth_rate' => $growthRate,
                'next_occupancy' => $nextOcc,
                'hist_avg_guests' => round($histAvgG, 1),
                'pred_avg_guests' => $avgPredGuests,
            ];

            if ($avgOcc >= 75.0 || ($trendDir === 'up' && $growthRate >= 25.0)) {
                $extra = $avgOcc >= 95.0 ? 2 : 1;
                $recommendations[] = [
                    'tour_id' => $tid,
                    'destination_id' => $destId,
                    'category' => 'capacity',
                    'priority' => 'high',
                    'title' => "Tăng thêm $extra đợt khởi hành/tháng cho tour {$tour['name']}",
                    'rationale' => "Dự báo đạt ~$avgPredGuests khách/tháng (công suất ước tính $avgOcc%, xu hướng +$growthRate%). Nguy cơ vượt sức chứa $capacity khách/đợt.",
                    'suggested_action' => "Bổ sung $extra lịch khởi hành cố định mỗi tháng và mở rộng hợp đồng vận chuyển/lưu trú.",
                    'suggested_discount' => null,
                ];
            }
            if ($trendDir === 'up' && $avgRating >= 4.5 && $avgOcc >= 60.0) {
                $recommendations[] = [
                    'tour_id' => $tid,
                    'destination_id' => $destId,
                    'category' => 'pricing',
                    'priority' => 'medium',
                    'title' => "Tối ưu giá bán mùa cao điểm (+5% đến +8%) cho {$tour['name']}",
                    'rationale' => "Đánh giá cao ($avgRating/5★ từ $reviewCount lượt) cùng xu hướng tăng +$growthRate% và công suất $avgOcc%.",
                    'suggested_action' => 'Điều chỉnh giá linh hoạt theo mùa cao điểm hoặc bổ sung gói dịch vụ nâng hạng.',
                    'suggested_discount' => null,
                ];
            }
            if ($trendDir === 'down' || $avgOcc < 35.0) {
                $disc = ($trendDir === 'down' && $avgOcc < 25.0) ? 15 : 10;
                $recommendations[] = [
                    'tour_id' => $tid,
                    'destination_id' => $destId,
                    'category' => 'promotion',
                    'priority' => $avgOcc < 25.0 ? 'high' : 'medium',
                    'title' => "Tạo khuyến mãi giảm {$disc}% kích cầu tour {$tour['name']}",
                    'rationale' => "Nhu cầu dự báo thấp (~$avgPredGuests khách/tháng, công suất $avgOcc%, tăng trưởng $growthRate%).",
                    'suggested_action' => "Tạo mã giảm giá {$disc}% trong 30 ngày tới để tăng tỷ lệ lấp đầy.",
                    'suggested_discount' => $disc,
                ];
            }
        }

        $historicalSeries = [];
        foreach ($months as $m) {
            $historicalSeries[] = [
                'month' => $m,
                'bookings' => $monthlyTotals[$m]['bookings'],
                'guests' => $monthlyTotals[$m]['guests'],
                'revenue' => round($monthlyTotals[$m]['revenue'], 0),
            ];
        }

        $forecastSeries = [];
        foreach ($futureMonths as $ym) {
            $rows = array_filter($forecasts, static fn($f) => $f['target_month'] === $ym);
            $forecastSeries[] = [
                'month' => $ym,
                'bookings' => round(array_sum(array_column($rows, 'predicted_bookings')), 1),
                'guests' => round(array_sum(array_column($rows, 'predicted_guests')), 1),
                'revenue' => round(array_sum(array_column($rows, 'predicted_revenue')), 0),
            ];
        }

        $prioRank = ['high' => 0, 'medium' => 1, 'low' => 2];
        usort($recommendations, static fn($a, $b) => ($prioRank[$a['priority']] ?? 3) <=> ($prioRank[$b['priority']] ?? 3));

        return [
            'engine' => 'php_timeseries',
            'horizon_months' => $horizon,
            'preprocessing' => [
                'total_records_collected' => $totalCollected,
                'valid_records' => count($validBookings),
                'cancelled_removed' => $cancelledRemoved,
                'invalid_removed' => $invalidRemoved,
                'outliers_smoothed' => 0,
                'months_window' => $months,
                'tours_analyzed' => count($tours),
            ],
            'avg_growth_rate' => count($growthRates) ? round(array_sum($growthRates) / count($growthRates), 1) : 0.0,
            'historical_series' => $historicalSeries,
            'forecast_series' => $forecastSeries,
            'tour_trends' => $tourTrends,
            'forecasts' => $forecasts,
            'recommendations' => $recommendations,
        ];
    }

    private function linearRegression(array $values): array
    {
        $n = count($values);
        if ($n === 0) {
            return [0.0, 0.0];
        }
        if ($n === 1) {
            return [(float)$values[0], 0.0];
        }
        $meanX = ($n - 1) / 2.0;
        $meanY = array_sum($values) / $n;
        $num = 0.0;
        $den = 0.0;
        foreach ($values as $x => $y) {
            $num += ($x - $meanX) * ($y - $meanY);
            $den += ($x - $meanX) ** 2;
        }
        $slope = $den > 0 ? $num / $den : 0.0;
        $intercept = $meanY - $slope * $meanX;
        return [$intercept, $slope];
    }
}
