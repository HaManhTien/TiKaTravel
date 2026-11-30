<?php

class HomeController extends Controller
{
    public function index(): void
    {
        $wishlistIds = !empty($_SESSION['user'])
            ? $this->model('Wishlist')->idsForUser((int)$_SESSION['user']['id'])
            : [];

        $tours = $this->model('Tour')->search(['sort' => 'popular'], 6, 0);
        $departureMap = $this->model('TourDeparture')->upcomingMapForTours(array_column($tours, 'id'), 3);

        $this->view('home/index', [
            'title' => 'TiKaTravel – Khám phá hành trình Việt Nam & Quốc tế',
            'tours' => $tours,
            'departureMap' => $departureMap,
            'destinations' => $this->model('Destination')->active(),
            'promotions' => $this->model('Promotion')->activePublic(),
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function about(): void
    {
        $stats = $this->model('Analytics')->summary();
        $this->view('home/about', [
            'title' => 'Về chúng tôi & Liên hệ – TiKaTravel',
            'stats' => $stats,
        ]);
    }

    public function promotions(): void
    {
        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'scope' => trim($_GET['scope'] ?? ''),
            'type' => trim($_GET['type'] ?? ''),
            'sort' => trim($_GET['sort'] ?? 'best'),
        ];

        $promoModel = $this->model('Promotion');
        $allActive = $promoModel->publicCatalog([]);
        $promotions = $promoModel->publicCatalog($filters);

        $today = date('Y-m-d');
        $stats = [
            'total' => count($allActive),
            'available' => 0,
            'sitewide' => 0,
            'specific' => 0,
            'max_percent' => 0,
        ];
        foreach ($allActive as $p) {
            $isAvail = ($today >= $p['start_date'] && $today <= $p['end_date'] && (int)$p['used_count'] < (int)$p['usage_limit']);
            if ($isAvail) {
                $stats['available']++;
            }
            if (empty($p['tour_id'])) {
                $stats['sitewide']++;
            } else {
                $stats['specific']++;
            }
            if ($p['discount_type'] === 'percent') {
                $stats['max_percent'] = max($stats['max_percent'], (int)round((float)$p['discount_value']));
            }
        }

        $this->view('home/promotions', [
            'title' => 'Tất cả mã khuyến mãi & Ưu đãi – TiKaTravel',
            'promotions' => $promotions,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function contact(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $topic = trim($_POST['topic'] ?? 'tour');
            $message = trim($_POST['message'] ?? '');

            if ($name === '' || (!filter_var($email, FILTER_VALIDATE_EMAIL) && $phone === '') || $message === '') {
                $this->setFlash('Vui lòng nhập đầy đủ họ tên, thông tin liên hệ (email hoặc SĐT) và nội dung cần tư vấn.', 'error');
            } else {
                $id = $this->model('ContactMessage')->create($name, $phone, $email, $topic, $message);
                $this->setFlash('Cảm ơn ' . $name . '! Yêu cầu tư vấn #' . $id . ' đã được gửi tới đội ngũ CSKH TiKaTravel. Chúng tôi sẽ phản hồi sớm nhất.', 'success');
            }
        }
        $this->redirect('/about#contact');
    }
}
