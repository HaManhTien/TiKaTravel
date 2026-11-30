<?php

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value): string
{
    return number_format((float)$value, 0, ',', '.') . '₫';
}

function format_date(?string $date, string $format = 'd/m/Y'): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : e($date);
}

function vi_weekday(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    if (!$ts) {
        return '';
    }
    return match ((int)date('w', $ts)) {
        0 => 'Chủ nhật',
        1 => 'Thứ 2',
        2 => 'Thứ 3',
        3 => 'Thứ 4',
        4 => 'Thứ 5',
        5 => 'Thứ 6',
        6 => 'Thứ 7',
        default => '',
    };
}

function departure_status_label(string $status, int $remaining = 1, ?string $departureDate = null): array
{
    if ($departureDate !== null && $departureDate < date('Y-m-d')) {
        return ['Đã qua ngày · Tự đóng', 'status-cancelled'];
    }
    if ($status === 'closed') {
        return ['Đã đóng', 'status-cancelled'];
    }
    if ($status === 'full' || $remaining <= 0) {
        return ['Đã đầy chỗ', 'status-cancelled'];
    }
    if ($remaining <= 5) {
        return ['Sắp hết chỗ', 'status-pending'];
    }
    return ['Đang nhận khách', 'status-completed'];
}

function flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $type = $_SESSION['flash_type'] ?? 'success';
        $allowed = ['success', 'error', 'info', 'warning'];
        if (!in_array($type, $allowed, true)) {
            $type = 'success';
        }
        $icon = match ($type) {
            'error' => 'alert',
            'info' => 'info',
            'warning' => 'alert',
            default => 'check-circle',
        };
        $title = match ($type) {
            'error' => 'Không thể thực hiện',
            'info' => 'Thông báo',
            'warning' => 'Lưu ý',
            default => 'Thành công',
        };
        echo '<div class="tika-toast tika-toast-' . e($type) . '" role="status" data-auto-dismiss="5500">'
            . '<div class="tika-toast-icon">' . svg_icon($icon, 19) . '</div>'
            . '<div class="tika-toast-body"><strong>' . e($title) . '</strong><p>' . e($_SESSION['flash']) . '</p></div>'
            . '<button type="button" class="tika-toast-close" aria-label="Đóng thông báo">×</button>'
            . '<span class="tika-toast-bar"></span>'
            . '</div>';
        unset($_SESSION['flash'], $_SESSION['flash_type']);
    }
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    if (current_route_path() === '/payments/payos-webhook') {
        return;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Yêu cầu không hợp lệ (CSRF). Vui lòng tải lại trang.');
    }
}

function is_admin(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

function is_staff(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'staff';
}

function is_staff_or_admin(): bool
{
    return in_array($_SESSION['user']['role'] ?? '', ['staff', 'admin'], true);
}

function role_label(string $role): array
{
    return match ($role) {
        'admin' => ['Quản trị viên', 'status-confirmed'],
        'staff' => ['Nhân viên', 'status-info'],
        default => ['Khách hàng', 'status-completed'],
    };
}

function booking_status_label(string $status): array
{
    return match ($status) {
        'pending' => ['Chờ xác nhận', 'status-pending'],
        'confirmed' => ['Đã xác nhận', 'status-confirmed'],
        'completed' => ['Hoàn thành', 'status-completed'],
        'cancelled' => ['Đã hủy', 'status-cancelled'],
        default => [$status, 'status-pending'],
    };
}

function payment_status_label(string $status): array
{
    return match ($status) {
        'paid' => ['Đã thanh toán', 'status-completed'],
        'processing' => ['Đang xử lý cổng TT', 'status-info'],
        'pending_verification' => ['Chờ duyệt CK', 'status-info'],
        'failed' => ['Thanh toán thất bại', 'status-cancelled'],
        'refunded' => ['Đã hoàn tiền', 'status-cancelled'],
        'cancelled' => ['Đã hủy', 'status-cancelled'],
        default => ['Chưa thanh toán', 'status-pending'],
    };
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'payos' => 'payOS (VietQR tự động)',
        'vnpay' => 'VNPay (Trực tuyến)',
        'momo' => 'Ví MoMo',
        'bank' => 'Chuyển khoản ngân hàng',
        'cash' => 'Tiền mặt tại quầy',
        default => strtoupper($method),
    };
}

function inquiry_status_label(string $status): array
{
    return match ($status) {
        'processing' => ['Đang tư vấn', 'status-info'],
        'resolved' => ['Đã xử lý', 'status-completed'],
        default => ['Mới tiếp nhận', 'status-pending'],
    };
}

function inquiry_topic_label(string $topic): string
{
    return match ($topic) {
        'group' => 'Tour đoàn riêng / Công ty',
        'booking' => 'Hỗ trợ đơn đặt & Thanh toán',
        'other' => 'Góp ý & Hợp tác',
        default => 'Tư vấn chọn tour',
    };
}

function trend_label(string $direction): array
{
    return match ($direction) {
        'up' => ['Tăng trưởng', 'status-completed'],
        'down' => ['Giảm nhu cầu', 'status-cancelled'],
        default => ['Ổn định', 'status-info'],
    };
}

function priority_label(string $priority): array
{
    return match ($priority) {
        'high' => ['Ưu tiên cao', 'status-cancelled'],
        'medium' => ['Ưu tiên vừa', 'status-pending'],
        default => ['Tham khảo', 'status-info'],
    };
}

function recommendation_category_label(string $category): string
{
    return match ($category) {
        'capacity' => 'Tối ưu lịch & sức chứa',
        'promotion' => 'Kích cầu khuyến mãi',
        'pricing' => 'Tối ưu giá bán',
        'marketing' => 'Đẩy mạnh quảng bá',
        default => 'Tối ưu vận hành',
    };
}

function current_route_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $basePath = rtrim((string)(parse_url(BASE_URL, PHP_URL_PATH) ?: ''), '/');
    if ($basePath !== '' && str_starts_with($path, $basePath)) {
        $path = substr($path, strlen($basePath));
    }
    return '/' . trim($path, '/');
}

function user_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    if (!$parts) {
        return 'U';
    }
    $first = reset($parts);
    $last = end($parts);
    return mb_strtoupper(mb_substr($first, 0, 1) . (count($parts) > 1 ? mb_substr($last, 0, 1) : ''));
}

function asset_url(string $relativePath): string
{
    $relativePath = ltrim($relativePath, '/');
    $full = __DIR__ . '/../../public/' . $relativePath;
    $ver = file_exists($full) ? filemtime($full) : 1;
    return BASE_URL . '/' . $relativePath . '?v=' . $ver;
}

function vietqr_url(float $amount, string $addInfo): string
{
    $bank = defined('PAYMENT_BANK_CODE') ? PAYMENT_BANK_CODE : 'MB';
    $acc = defined('PAYMENT_ACCOUNT_NO') ? PAYMENT_ACCOUNT_NO : '01091131072004';
    $name = defined('PAYMENT_ACCOUNT_NAME') ? PAYMENT_ACCOUNT_NAME : 'HA MANH TIEN';
    $tpl = defined('PAYMENT_QR_TEMPLATE') ? PAYMENT_QR_TEMPLATE : 'compact2';

    return 'https://img.vietqr.io/image/'
        . rawurlencode($bank) . '-'
        . rawurlencode($acc) . '-'
        . rawurlencode($tpl) . '.png?amount=' . (int)round(max(0, $amount))
        . '&addInfo=' . urlencode($addInfo)
        . '&accountName=' . urlencode($name);
}

function momo_qr_image_url(): ?string
{
    $rel = defined('PAYMENT_MOMO_QR_IMAGE') ? ltrim(PAYMENT_MOMO_QR_IMAGE, '/') : 'assets/images/qr-momo.png';
    $full = __DIR__ . '/../../public/' . $rel;
    return is_file($full) ? asset_url($rel) : null;
}

function vietnam_provinces(): array
{
    return [
        'Thành phố trực thuộc Trung ương' => [
            'TP. Hồ Chí Minh',
            'Hà Nội',
            'Đà Nẵng',
            'Hải Phòng',
            'Cần Thơ',
            'Thành phố Huế',
        ],
        'Các tỉnh thành' => [
            'An Giang', 'Bà Rịa – Vũng Tàu', 'Bắc Giang', 'Bắc Kạn', 'Bạc Liêu',
            'Bắc Ninh', 'Bến Tre', 'Bình Định', 'Bình Dương', 'Bình Phước',
            'Bình Thuận', 'Cà Mau', 'Cao Bằng', 'Đắk Lắk', 'Đắk Nông',
            'Điện Biên', 'Đồng Nai', 'Đồng Tháp', 'Gia Lai', 'Hà Giang',
            'Hà Nam', 'Hà Tĩnh', 'Hải Dương', 'Hậu Giang', 'Hòa Bình',
            'Hưng Yên', 'Khánh Hòa', 'Kiên Giang', 'Kon Tum', 'Lai Châu',
            'Lâm Đồng', 'Lạng Sơn', 'Lào Cai', 'Long An', 'Nam Định',
            'Nghệ An', 'Ninh Bình', 'Ninh Thuận', 'Phú Thọ', 'Phú Yên',
            'Quảng Bình', 'Quảng Nam', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị',
            'Sóc Trăng', 'Sơn La', 'Tây Ninh', 'Thái Bình', 'Thái Nguyên',
            'Thanh Hóa', 'Tiền Giang', 'Trà Vinh', 'Tuyên Quang', 'Vĩnh Long',
            'Vĩnh Phúc', 'Yên Bái',
        ],
    ];
}

function staff_title_options(): array
{
    return [
        'Chuyên viên Điều hành Tour',
        'Nhân viên Tư vấn & Xác nhận đơn',
        'Chuyên viên Chăm sóc Khách hàng',
        'Nhân viên Kinh doanh Tour',
        'Nhân viên Kế toán & Đối soát',
        'Nhân viên Sản phẩm & Nội dung',
        'Hướng dẫn viên Nội bộ',
        'Trưởng nhóm Điều hành',
        'Trưởng nhóm CSKH',
    ];
}

function departure_location_options(): array
{
    return [
        'TP. Hồ Chí Minh',
        'Hà Nội',
        'Đà Nẵng',
        'Cần Thơ',
        'Hải Phòng',
        'Thành phố Huế',
        'Nha Trang',
        'Đà Lạt',
        'Quy Nhơn',
        'Phú Quốc',
        'Vũng Tàu',
        'Bình Dương',
        'Đồng Nai',
    ];
}

function transport_options(): array
{
    return [
        'Máy bay & Xe du lịch',
        'Máy bay khứ hồi',
        'Máy bay & Cano cao tốc',
        'Máy bay & Cano',
        'Máy bay / Tàu 5*',
        'Máy bay & Tàu Shinkansen',
        'Xe du lịch cao cấp',
        'Xe du lịch & Tàu sông',
        'Xe du lịch & Tàu vịnh',
        'Xe giường nằm Limousine',
        'Xe Limousine',
        'Xe Limousine cao tốc',
        'Xe Limousine & Du thuyền 5*',
        'Xe Cabin VIP',
        'Xe Cabin VIP & Xe bản địa',
        'Tàu hỏa & Xe du lịch',
        'Du thuyền 5*',
    ];
}

function country_options(): array
{
    return [
        'Nội địa' => [
            'Việt Nam',
        ],
        'Đông Nam Á' => [
            'Thái Lan',
            'Singapore',
            'Indonesia',
            'Malaysia',
            'Campuchia',
            'Lào',
            'Philippines',
        ],
        'Đông Á' => [
            'Hàn Quốc',
            'Nhật Bản',
            'Trung Quốc',
            'Đài Loan',
            'Hồng Kông',
        ],
        'Châu Âu – Úc – Mỹ & Khác' => [
            'Úc',
            'Pháp',
            'Thụy Sĩ',
            'Ý',
            'Anh',
            'Đức',
            'Hoa Kỳ',
            'Canada',
            'UAE (Dubai)',
            'Ấn Độ',
            'Maldives',
        ],
    ];
}

function normalize_search_text(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    if ($text === '') {
        return '';
    }
    static $viMap = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
        'đ'=>'d',
    ];
    $text = strtr($text, $viMap);
    $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? $text;
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return trim($text);
}

function parse_search_query(string $raw): array
{
    $norm = normalize_search_text($raw);
    if ($norm === '') {
        return [
            'normalized' => '',
            'phrase' => '',
            'tokens' => [],
            'wants_departure' => false,
            'day_hint' => null,
        ];
    }

    // Nhận diện ý định lọc theo nơi khởi hành (VD: "từ Hà Nội", "Đà Nẵng từ Hà Nội", "khởi hành TP HCM")
    $wantsDeparture = (bool)preg_match(
        '/^(tu|khoi hanh|xuat phat|di tu)\b|\b(khoi hanh|xuat phat|di tu)\b|\btu\s+(ha noi|hn|ho chi minh|tp|sai gon|sg|hcm|tphcm|da nang|dn|can tho|hai phong|hue|nha trang|da lat|quy nhon|phu quoc|vung tau|binh duong|dong nai)\b/u',
        $norm
    );

    // Mở rộng viết tắt địa danh phổ biến
    $aliasMap = [
        'tphcm' => 'ho chi minh',
        'hcm' => 'ho chi minh',
        'sg' => 'ho chi minh',
        'sai gon' => 'ho chi minh',
        'hn' => 'ha noi',
        'dn' => 'da nang',
        'pq' => 'phu quoc',
        'dl' => 'da lat',
        'nt' => 'nha trang',
        'qn' => 'quy nhon',
        'hl' => 'ha long',
    ];
    $expanded = preg_replace_callback('/\b(' . implode('|', array_map(static fn($k) => preg_quote($k, '/'), array_keys($aliasMap))) . ')\b/u', static function ($m) use ($aliasMap) {
        return $aliasMap[$m[1]] ?? $m[1];
    }, $norm) ?? $norm;

    // Nhận diện số ngày (VD: "4 ngay", "4n3d", "3n")
    $dayHint = null;
    if (preg_match('/\b(\d{1,2})\s*(?:ngay|n\d*d|n)\b/u', $expanded, $dm)) {
        $d = (int)$dm[1];
        if ($d >= 1 && $d <= 30) {
            $dayHint = $d;
        }
        $expandedWithoutDays = trim(preg_replace('/\b\d{1,2}\s*(?:ngay|n\d*d|n)\b/u', ' ', $expanded) ?? $expanded);
    } else {
        $expandedWithoutDays = $expanded;
    }

    $cleanedPhrase = trim(preg_replace('/\bdu lich\b/u', ' ', $expandedWithoutDays) ?? $expandedWithoutDays);
    $rawTokens = array_values(array_filter(explode(' ', $cleanedPhrase), static fn($t) => $t !== ''));
    $stopWords = ['tour', 'di', 'choi', 'tai', 'o', 'den', 'tu', 'khoi', 'hanh', 'xuat', 'phat', 'gia', 're', 'tp', 'thanh', 'pho', 'va', 'cho', 'cua'];
    $filtered = array_values(array_filter($rawTokens, static fn($t) => !in_array($t, $stopWords, true)));

    $tokens = $filtered ?: array_values(array_filter(explode(' ', $expandedWithoutDays), static fn($t) => $t !== ''));
    $phrase = implode(' ', $tokens);

    return [
        'normalized' => $expanded,
        'phrase' => $phrase,
        'tokens' => $tokens,
        'wants_departure' => $wantsDeparture,
        'day_hint' => $dayHint,
    ];
}

function svg_icon(string $name, int $size = 16): string
{
    $icons = [
        'home' => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'map-pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="currentColor" stroke="none"/>',
        'sparkles' => '<path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'layers' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 12 12 17 22 12"/><polyline points="2 17 12 22 22 17"/>',
        'compass' => '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'tag' => '<path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><circle cx="7" cy="7" r="1.2" fill="currentColor"/>',
        'chart' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'trend' => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
        'wallet' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M16 12h.01"/><path d="M2 10h20"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'alert' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'utensils' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        'hotel' => '<path d="M18 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2Z"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
        'arrow-right' => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'arrow-left' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'ticket' => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/>',
        'chevron-left' => '<polyline points="15 18 9 12 15 6"/>',
        'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'send' => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'heart' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'heart-fill' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" fill="currentColor"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>',
        'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'plane' => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    ];
    $body = $icons[$name] ?? $icons['sparkles'];
    return '<svg class="ico" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}
