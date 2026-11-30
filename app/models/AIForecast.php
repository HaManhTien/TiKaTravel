<?php

class AIForecast
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function latestRun(): ?array
    {
        $row = $this->db->query('SELECT * FROM ai_forecast_runs ORDER BY id DESC LIMIT 1')->fetch();
        if (!$row) {
            return null;
        }
        $row['summary'] = json_decode($row['summary_json'] ?? '{}', true) ?: [];
        return $row;
    }

    public function recentRuns(int $limit = 5): array
    {
        $s = $this->db->prepare('SELECT id, run_at, horizon_months, engine, total_records_collected, valid_records, avg_growth_rate FROM ai_forecast_runs ORDER BY id DESC LIMIT ?');
        $s->bindValue(1, $limit, PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll();
    }

    public function forecastsForRun(int $runId): array
    {
        $s = $this->db->prepare(
            'SELECT f.*, t.name AS tour_name, t.destination, t.capacity, t.price
             FROM ai_forecasts f
             JOIN tours t ON t.id = f.tour_id
             WHERE f.run_id = ?
             ORDER BY f.target_month ASC, f.predicted_guests DESC'
        );
        $s->execute([$runId]);
        return $s->fetchAll();
    }

    public function tourSummaryForRun(int $runId): array
    {
        $s = $this->db->prepare(
            'SELECT f.tour_id, t.name AS tour_name, t.destination, t.capacity,
                    AVG(f.historical_avg_bookings) AS hist_bookings,
                    AVG(f.historical_avg_guests) AS hist_guests,
                    SUM(f.predicted_bookings) AS total_pred_bookings,
                    SUM(f.predicted_guests) AS total_pred_guests,
                    AVG(f.predicted_guests) AS avg_pred_guests,
                    SUM(f.predicted_revenue) AS total_pred_revenue,
                    MAX(f.trend_direction) AS trend_direction,
                    AVG(f.growth_rate) AS growth_rate,
                    AVG(f.confidence_score) AS confidence_score,
                    AVG(f.occupancy_forecast) AS occupancy_forecast
             FROM ai_forecasts f
             JOIN tours t ON t.id = f.tour_id
             WHERE f.run_id = ?
             GROUP BY f.tour_id, t.name, t.destination, t.capacity
             ORDER BY total_pred_guests DESC'
        );
        $s->execute([$runId]);
        return $s->fetchAll();
    }

    public function destinationSummaryForRun(int $runId): array
    {
        $s = $this->db->prepare(
            'SELECT COALESCE(d.name, t.destination) AS destination_name,
                    COALESCE(d.region, "Việt Nam") AS region,
                    SUM(f.predicted_bookings) AS predicted_bookings,
                    SUM(f.predicted_guests) AS predicted_guests,
                    SUM(f.predicted_revenue) AS predicted_revenue,
                    AVG(f.growth_rate) AS avg_growth_rate
             FROM ai_forecasts f
             JOIN tours t ON t.id = f.tour_id
             LEFT JOIN destinations d ON d.id = f.destination_id
             WHERE f.run_id = ?
             GROUP BY destination_name, region
             ORDER BY predicted_guests DESC'
        );
        $s->execute([$runId]);
        return $s->fetchAll();
    }

    public function recommendationsForRun(int $runId): array
    {
        $s = $this->db->prepare(
            'SELECT r.*, t.name AS tour_name, t.destination
             FROM ai_recommendations r
             LEFT JOIN tours t ON t.id = r.tour_id
             WHERE r.run_id = ?
             ORDER BY FIELD(r.priority, "high", "medium", "low"), r.id ASC'
        );
        $s->execute([$runId]);
        return $s->fetchAll();
    }

    public function saveRunResult(array $result): int
    {
        $this->db->beginTransaction();
        try {
            $prep = $result['preprocessing'] ?? [];
            $cleaned = (int)($prep['cancelled_removed'] ?? 0) + (int)($prep['invalid_removed'] ?? 0) + (int)($prep['outliers_smoothed'] ?? 0);

            $summaryPayload = [
                'preprocessing' => $prep,
                'historical_series' => $result['historical_series'] ?? [],
                'forecast_series' => $result['forecast_series'] ?? [],
                'tour_trends' => $result['tour_trends'] ?? [],
            ];

            $runStmt = $this->db->prepare(
                'INSERT INTO ai_forecast_runs(horizon_months, engine, total_records_collected, valid_records, cleaned_records, avg_growth_rate, summary_json)
                 VALUES(?, ?, ?, ?, ?, ?, ?)'
            );
            $runStmt->execute([
                (int)($result['horizon_months'] ?? 3),
                (string)($result['engine'] ?? 'php_timeseries'),
                (int)($prep['total_records_collected'] ?? 0),
                (int)($prep['valid_records'] ?? 0),
                $cleaned,
                (float)($result['avg_growth_rate'] ?? 0),
                json_encode($summaryPayload, JSON_UNESCAPED_UNICODE),
            ]);
            $runId = (int)$this->db->lastInsertId();

            $fStmt = $this->db->prepare(
                'INSERT INTO ai_forecasts(run_id, tour_id, destination_id, target_month, historical_avg_bookings, historical_avg_guests, predicted_bookings, predicted_guests, predicted_revenue, trend_direction, growth_rate, confidence_score, occupancy_forecast)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($result['forecasts'] ?? [] as $f) {
                $fStmt->execute([
                    $runId,
                    (int)$f['tour_id'],
                    !empty($f['destination_id']) ? (int)$f['destination_id'] : null,
                    (string)$f['target_month'],
                    (float)$f['historical_avg_bookings'],
                    (float)$f['historical_avg_guests'],
                    (float)$f['predicted_bookings'],
                    (float)$f['predicted_guests'],
                    (float)$f['predicted_revenue'],
                    (string)$f['trend_direction'],
                    (float)$f['growth_rate'],
                    (float)$f['confidence_score'],
                    (float)$f['occupancy_forecast'],
                ]);
            }

            $rStmt = $this->db->prepare(
                'INSERT INTO ai_recommendations(run_id, tour_id, destination_id, category, priority, title, rationale, suggested_action, suggested_discount, status)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, "new")'
            );
            foreach ($result['recommendations'] ?? [] as $rec) {
                $rStmt->execute([
                    $runId,
                    !empty($rec['tour_id']) ? (int)$rec['tour_id'] : null,
                    !empty($rec['destination_id']) ? (int)$rec['destination_id'] : null,
                    (string)$rec['category'],
                    (string)$rec['priority'],
                    (string)$rec['title'],
                    (string)$rec['rationale'],
                    (string)$rec['suggested_action'],
                    isset($rec['suggested_discount']) && $rec['suggested_discount'] !== null ? (int)$rec['suggested_discount'] : null,
                ]);
            }

            $this->db->commit();
            return $runId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateRecommendationStatus(int $id, string $status): void
    {
        if (!in_array($status, ['new', 'applied', 'dismissed'], true)) {
            return;
        }
        $s = $this->db->prepare('UPDATE ai_recommendations SET status = ? WHERE id = ?');
        $s->execute([$status, $id]);
    }
}
