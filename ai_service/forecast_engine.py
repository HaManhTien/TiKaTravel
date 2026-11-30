#!/usr/bin/env python3
"""
OTMBS_AI - Hệ thống AI Phân tích xu hướng, Dự báo nhu cầu đặt tour & Đề xuất tối ưu.
Pipeline 4 bước đúng theo sơ đồ Use Case tổng quan:
  1. Thu thập & tiền xử lý (Data Collection & Preprocessing)
  2. Phân tích xu hướng (Trend Analysis)
  3. Dự báo nhu cầu đặt tour (Demand Forecasting - Linear Trend + Seasonal Smoothing)
  4. Đề xuất tối ưu (Optimization Recommendations - <<Extend>> Xem báo cáo dự báo nhu cầu)
"""

import json
import math
import statistics
import sys
from datetime import datetime


def add_months(ym: str, offset: int) -> str:
    year, month = map(int, ym.split("-"))
    total = (year * 12 + (month - 1)) + offset
    ny = total // 12
    nm = (total % 12) + 1
    return f"{ny:04d}-{nm:02d}"


def linear_regression(values):
    n = len(values)
    if n == 0:
        return 0.0, 0.0
    if n == 1:
        return float(values[0]), 0.0
    xs = list(range(n))
    mean_x = sum(xs) / n
    mean_y = sum(values) / n
    denom = sum((x - mean_x) ** 2 for x in xs)
    if denom == 0:
        return mean_y, 0.0
    slope = sum((x - mean_x) * (y - mean_y) for x, y in zip(xs, values)) / denom
    intercept = mean_y - slope * mean_x
    return intercept, slope


def iqr_cap(values):
    """Tiền xử lý: làm mượt ngoại lệ bằng ngưỡng IQR nhẹ khi chuỗi đủ dài."""
    if len(values) < 4:
        return list(values), 0
    s = sorted(values)
    q1 = s[len(s) // 4]
    q3 = s[(3 * len(s)) // 4]
    iqr = q3 - q1
    upper = q3 + 2.0 * iqr if iqr > 0 else max(values) * 1.5 + 1
    capped = []
    adjusted = 0
    for v in values:
        if v > upper and upper > 0:
            capped.append(round(upper, 2))
            adjusted += 1
        else:
            capped.append(float(v))
    return capped, adjusted


def seasonal_factor(month_num: int) -> float:
    """Hệ số mùa vụ du lịch Việt Nam (cao điểm hè T6-T8 và lễ/tết T12-T2, T4)."""
    factors = {
        1: 1.08, 2: 1.10, 3: 0.96, 4: 1.06,
        5: 1.02, 6: 1.15, 7: 1.18, 8: 1.12,
        9: 0.94, 10: 0.95, 11: 1.00, 12: 1.14,
    }
    return factors.get(month_num, 1.0)


def run_pipeline(payload: dict) -> dict:
    horizon = max(1, min(6, int(payload.get("horizon_months", 3))))
    months = payload.get("months", [])
    tours = payload.get("tours", [])
    raw_bookings = payload.get("bookings", [])

    # =========================================================================
    # BƯỚC 1: THU THẬP & TIỀN XỬ LÝ
    # =========================================================================
    total_collected = len(raw_bookings)
    valid_bookings = []
    cancelled_removed = 0
    invalid_removed = 0

    for b in raw_bookings:
        status = b.get("status", "")
        qty = int(b.get("quantity", 0) or 0)
        ym = str(b.get("ym", ""))
        if status == "cancelled":
            cancelled_removed += 1
            continue
        if qty <= 0 or len(ym) != 7:
            invalid_removed += 1
            continue
        valid_bookings.append(b)

    valid_count = len(valid_bookings)
    if not months:
        now = datetime.now()
        months = [f"{now.year:04d}-{now.month:02d}"]

    last_month = months[-1]
    future_months = [add_months(last_month, i) for i in range(1, horizon + 1)]

    # Tổng hợp ma trận chuỗi thời gian (tour_id x month) & điền khuyết = 0
    tour_month_bookings = {t["id"]: {m: 0 for m in months} for t in tours}
    tour_month_guests = {t["id"]: {m: 0 for m in months} for t in tours}
    monthly_totals = {m: {"bookings": 0, "guests": 0, "revenue": 0.0} for m in months}

    for b in valid_bookings:
        tid = int(b["tour_id"])
        ym = b["ym"]
        qty = int(b["quantity"])
        rev = float(b["total_amount"])
        if tid in tour_month_bookings and ym in tour_month_bookings[tid]:
            tour_month_bookings[tid][ym] += 1
            tour_month_guests[tid][ym] += qty
        if ym in monthly_totals:
            monthly_totals[ym]["bookings"] += 1
            monthly_totals[ym]["guests"] += qty
            monthly_totals[ym]["revenue"] += rev

    outliers_smoothed = 0

    # =========================================================================
    # BƯỚC 2 & 3: PHÂN TÍCH XU HƯỚNG & DỰ BÁO NHU CẦU ĐẶT TOUR
    # =========================================================================
    forecasts = []
    recommendations = []
    growth_rates = []
    tour_trends = []

    for tour in tours:
        tid = int(tour["id"])
        dest_id = tour.get("destination_id")
        price = float(tour.get("price", 0))
        capacity = max(1, int(tour.get("capacity", 20)))
        avg_rating = float(tour.get("avg_rating", 0))
        review_count = int(tour.get("review_count", 0))

        b_series_raw = [tour_month_bookings[tid][m] for m in months]
        g_series_raw = [tour_month_guests[tid][m] for m in months]

        b_series, adj_b = iqr_cap(b_series_raw)
        g_series, adj_g = iqr_cap(g_series_raw)
        outliers_smoothed += adj_b + adj_g

        n = len(b_series)
        hist_avg_b = sum(b_series) / n if n else 0.0
        hist_avg_g = sum(g_series) / n if n else 0.0

        # Hồi quy tuyến tính tìm xu hướng (slope)
        b_intercept, b_slope = linear_regression(b_series)
        g_intercept, g_slope = linear_regression(g_series)

        # So sánh nửa sau và nửa đầu chuỗi để tính tốc độ tăng trưởng
        half = max(1, n // 2)
        first_half = sum(g_series[:half]) / half
        second_half = sum(g_series[half:]) / max(1, n - half) if n > half else first_half

        if first_half > 0:
            growth_rate = ((second_half - first_half) / first_half) * 100.0
        elif second_half > 0:
            growth_rate = 50.0
        else:
            growth_rate = 0.0
        growth_rate = max(-85.0, min(180.0, round(growth_rate, 1)))
        growth_rates.append(growth_rate)

        if growth_rate >= 12.0 or b_slope >= 0.35:
            trend_dir = "up"
        elif growth_rate <= -12.0 or b_slope <= -0.3:
            trend_dir = "down"
        else:
            trend_dir = "stable"

        # Điểm tin cậy dựa trên độ dày dữ liệu & độ ổn định (CV)
        non_zero_months = sum(1 for v in b_series if v > 0)
        coverage = non_zero_months / max(1, n)
        if len(g_series) >= 2 and hist_avg_g > 0:
            cv = statistics.pstdev(g_series) / max(1.0, hist_avg_g)
        else:
            cv = 0.8
        base_conf = 62.0 + 26.0 * coverage - min(18.0, cv * 12.0)

        # Dự báo cho từng tháng tương lai (kết hợp tuyến tính + exponential smoothing + hệ số mùa vụ)
        alpha = 0.45
        ewma_b = b_series[0] if b_series else 0.0
        ewma_g = g_series[0] if g_series else 0.0
        for bv, gv in zip(b_series[1:], g_series[1:]):
            ewma_b = alpha * bv + (1 - alpha) * ewma_b
            ewma_g = alpha * gv + (1 - alpha) * ewma_g

        next_month_occupancy = 0.0
        total_pred_guests_horizon = 0.0
        total_pred_bookings_horizon = 0.0

        for step_idx, ym in enumerate(future_months, start=1):
            month_num = int(ym.split("-")[1])
            s_factor = seasonal_factor(month_num)

            lin_b = max(0.0, b_intercept + b_slope * (n - 1 + step_idx))
            lin_g = max(0.0, g_intercept + g_slope * (n - 1 + step_idx))

            # Kết hợp hồi quy tuyến tính (65%) + trung bình trượt mũ (35%) + mùa vụ
            pred_b = max(0.2, (0.65 * lin_b + 0.35 * max(ewma_b, hist_avg_b)) * s_factor)
            pred_g = max(0.5, (0.65 * lin_g + 0.35 * max(ewma_g, hist_avg_g)) * s_factor)

            # Đảm bảo tỷ lệ khách/đơn hợp lý
            avg_party = (hist_avg_g / hist_avg_b) if hist_avg_b > 0 else 2.0
            if pred_g < pred_b:
                pred_g = pred_b * max(1.5, avg_party)

            pred_b = round(pred_b, 1)
            pred_g = round(pred_g, 1)
            pred_rev = round(pred_g * price, 0)
            occupancy = min(160.0, round((pred_g / capacity) * 100.0, 1))
            conf = round(max(55.0, min(95.0, base_conf - (step_idx - 1) * 3.5)), 1)

            if step_idx == 1:
                next_month_occupancy = occupancy
            total_pred_guests_horizon += pred_g
            total_pred_bookings_horizon += pred_b

            forecasts.append({
                "tour_id": tid,
                "destination_id": dest_id,
                "target_month": ym,
                "historical_avg_bookings": round(hist_avg_b, 2),
                "historical_avg_guests": round(hist_avg_g, 2),
                "predicted_bookings": pred_b,
                "predicted_guests": pred_g,
                "predicted_revenue": pred_rev,
                "trend_direction": trend_dir,
                "growth_rate": growth_rate,
                "confidence_score": conf,
                "occupancy_forecast": occupancy,
            })

        tour_trends.append({
            "tour_id": tid,
            "name": tour["name"],
            "destination": tour["destination"],
            "trend_direction": trend_dir,
            "growth_rate": growth_rate,
            "next_occupancy": next_month_occupancy,
            "hist_avg_guests": round(hist_avg_g, 1),
            "pred_avg_guests": round(total_pred_guests_horizon / horizon, 1),
        })

        # =====================================================================
        # BƯỚC 4: ĐỀ XUẤT TỐI ƯU (<<Extend>> Xem báo cáo dự báo nhu cầu)
        # =====================================================================
        avg_occ = round((total_pred_guests_horizon / horizon) / capacity * 100.0, 1)

        if avg_occ >= 75.0 or (trend_dir == "up" and growth_rate >= 25.0):
            extra_departures = 2 if avg_occ >= 95.0 else 1
            recommendations.append({
                "tour_id": tid,
                "destination_id": dest_id,
                "category": "capacity",
                "priority": "high",
                "title": f"Tăng thêm {extra_departures} đợt khởi hành/tháng cho tour {tour['name']}",
                "rationale": (
                    f"Dự báo đạt trung bình {round(total_pred_guests_horizon / horizon, 1)} khách/tháng "
                    f"(tỷ lệ lấp đầy ước tính {avg_occ}%, xu hướng +{growth_rate}%). Nguy cơ quá tải sức chứa ({capacity} khách/đợt)."
                ),
                "suggested_action": f"Bổ sung {extra_departures} lịch khởi hành cố định mỗi tháng và chuẩn bị trước quỹ phòng/xe vận chuyển.",
                "suggested_discount": None,
            })

        if trend_dir == "up" and avg_rating >= 4.5 and avg_occ >= 60.0:
            recommendations.append({
                "tour_id": tid,
                "destination_id": dest_id,
                "category": "pricing",
                "priority": "medium",
                "title": f"Tối ưu giá bán mùa cao điểm (+5% đến +8%) cho {tour['name']}",
                "rationale": (
                    f"Tour có đánh giá xuất sắc ({avg_rating:.1f}/5★ từ {review_count} lượt) cùng đà tăng trưởng +{growth_rate}% "
                    f"và nhu cầu ổn định cao ({avg_occ}% công suất)."
                ),
                "suggested_action": "Áp dụng phụ thu mùa cao điểm 5–8% hoặc thiết kế gói nâng cấp phòng/dịch vụ kèm theo.",
                "suggested_discount": None,
            })

        if trend_dir == "down" or avg_occ < 35.0:
            discount_pct = 15 if (trend_dir == "down" and avg_occ < 25.0) else 10
            recommendations.append({
                "tour_id": tid,
                "destination_id": dest_id,
                "category": "promotion",
                "priority": "high" if avg_occ < 25.0 else "medium",
                "title": f"Tạo chương trình khuyến mãi giảm {discount_pct}% kích cầu tour {tour['name']}",
                "rationale": (
                    f"Nhu cầu có dấu hiệu chững/giảm (tăng trưởng {growth_rate}%, dự báo chỉ đạt {avg_occ}% công suất "
                    f"với ~{round(total_pred_guests_horizon / horizon, 1)} khách/tháng)."
                ),
                "suggested_action": f"Phát hành mã giảm giá {discount_pct}% trong 30 ngày tới cho nhóm từ 2 khách trở lên.",
                "suggested_discount": discount_pct,
            })
        elif 35.0 <= avg_occ < 60.0 and avg_rating >= 4.0:
            recommendations.append({
                "tour_id": tid,
                "destination_id": dest_id,
                "category": "marketing",
                "priority": "low",
                "title": f"Đẩy mạnh quảng bá điểm đến {tour['destination']}",
                "rationale": (
                    f"Chất lượng đánh giá tốt ({avg_rating:.1f}/5★) nhưng công suất dự báo mới đạt {avg_occ}%."
                ),
                "suggested_action": "Đưa tour lên vị trí nổi bật trang chủ và chạy gói combo ưu đãi cuối tuần.",
                "suggested_discount": 8,
            })

    # Chuỗi tổng hợp lịch sử vs dự báo theo tháng cho biểu đồ
    historical_series = [
        {
            "month": m,
            "bookings": monthly_totals[m]["bookings"],
            "guests": monthly_totals[m]["guests"],
            "revenue": round(monthly_totals[m]["revenue"], 0),
        }
        for m in months
    ]
    forecast_series = []
    for ym in future_months:
        rows_m = [f for f in forecasts if f["target_month"] == ym]
        forecast_series.append({
            "month": ym,
            "bookings": round(sum(r["predicted_bookings"] for r in rows_m), 1),
            "guests": round(sum(r["predicted_guests"] for r in rows_m), 1),
            "revenue": round(sum(r["predicted_revenue"] for r in rows_m), 0),
        })

    avg_growth = round(sum(growth_rates) / len(growth_rates), 1) if growth_rates else 0.0

    # Sắp xếp đề xuất theo mức ưu tiên
    prio_rank = {"high": 0, "medium": 1, "low": 2}
    recommendations.sort(key=lambda r: prio_rank.get(r["priority"], 3))

    return {
        "engine": "python_ml",
        "horizon_months": horizon,
        "preprocessing": {
            "total_records_collected": total_collected,
            "valid_records": valid_count,
            "cancelled_removed": cancelled_removed,
            "invalid_removed": invalid_removed,
            "outliers_smoothed": outliers_smoothed,
            "months_window": months,
            "tours_analyzed": len(tours),
        },
        "avg_growth_rate": avg_growth,
        "historical_series": historical_series,
        "forecast_series": forecast_series,
        "tour_trends": tour_trends,
        "forecasts": forecasts,
        "recommendations": recommendations,
    }


def main():
    raw = sys.stdin.read()
    payload = json.loads(raw) if raw.strip() else {}
    result = run_pipeline(payload)
    sys.stdout.write(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()
