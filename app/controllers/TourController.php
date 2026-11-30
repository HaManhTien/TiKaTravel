<?php

class TourController extends Controller
{
    public function index(): void
    {
        $this->requireBrowseAuth();

        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'category_id' => (int)($_GET['category_id'] ?? 0),
            'destination_id' => (int)($_GET['destination_id'] ?? 0),
            'departure_location' => trim($_GET['departure_location'] ?? ''),
            'min_price' => trim($_GET['min_price'] ?? ''),
            'max_price' => trim($_GET['max_price'] ?? ''),
            'days' => trim($_GET['days'] ?? ''),
            'sort' => trim($_GET['sort'] ?? 'popular'),
        ];

        $perPage = 9;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $tourModel = $this->model('Tour');
        $totalTours = $tourModel->countSearch($filters);
        $totalPages = max(1, (int)ceil($totalTours / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $tours = $tourModel->search($filters, $perPage, $offset);
        $departureMap = $this->model('TourDeparture')->upcomingMapForTours(array_column($tours, 'id'), 3);

        $wishlistIds = !empty($_SESSION['user'])
            ? $this->model('Wishlist')->idsForUser((int)$_SESSION['user']['id'])
            : [];

        $this->view('tours/index', [
            'title' => 'Tìm kiếm & lọc tour – TiKaTravel',
            'tours' => $tours,
            'departureMap' => $departureMap,
            'totalTours' => $totalTours,
            'page' => $page,
            'totalPages' => $totalPages,
            'categories' => $this->model('Category')->active(),
            'destinations' => $this->model('Destination')->active(),
            'departures' => $tourModel->departureLocations(),
            'promotions' => $this->model('Promotion')->activePublic(),
            'wishlistIds' => $wishlistIds,
            'filters' => $filters,
        ]);
    }

    public function detail(): void
    {
        $this->requireBrowseAuth();

        $id = (int)($_GET['id'] ?? 0);
        $tourModel = $this->model('Tour');
        $tour = $tourModel->find($id);

        if (!$tour) {
            http_response_code(404);
            exit('Không tìm thấy tour.');
        }

        $departures = $this->model('TourDeparture')->upcomingForTour($id);
        $requestedDepId = (int)($_GET['dep'] ?? 0);
        $selectedDep = null;

        foreach ($departures as $d) {
            if ($requestedDepId > 0 && (int)$d['id'] === $requestedDepId && !$d['is_full']) {
                $selectedDep = $d;
                break;
            }
        }
        if (!$selectedDep) {
            foreach ($departures as $d) {
                if (!$d['is_full']) {
                    $selectedDep = $d;
                    break;
                }
            }
        }
        if (!$selectedDep && $departures) {
            $selectedDep = $departures[0];
        }

        $defaultDate = $selectedDep ? $selectedDep['departure_date'] : date('Y-m-d', strtotime('+7 days'));
        $availability = $selectedDep
            ? ['capacity' => $selectedDep['capacity'], 'booked' => $selectedDep['booked_guests'], 'remaining' => $selectedDep['remaining']]
            : $tourModel->availability($id, $defaultDate);

        $canReview = false;
        $isWishlisted = false;
        $currentUser = null;
        if (!empty($_SESSION['user'])) {
            $uid = (int)$_SESSION['user']['id'];
            $canReview = is_staff_or_admin() || $this->model('Booking')->hasVerifiedBooking($uid, $id);
            $isWishlisted = in_array($id, $this->model('Wishlist')->idsForUser($uid), true);
            $currentUser = $this->model('User')->findById($uid);
        }

        $this->view('tours/detail', [
            'title' => $tour['name'] . ' – TiKaTravel',
            'tour' => $tour,
            'images' => $tourModel->getImages($id),
            'departures' => $departures,
            'selectedDep' => $selectedDep,
            'itineraries' => $tourModel->getItineraries($id),
            'promotions' => $this->model('Promotion')->activeForTour($id),
            'reviews' => $this->model('Review')->forTour($id),
            'defaultDate' => $defaultDate,
            'availability' => $availability,
            'canReview' => $canReview,
            'isWishlisted' => $isWishlisted,
            'currentUser' => $currentUser,
        ]);
    }

    public function searchSuggest(): void
    {
        $q = trim($_GET['q'] ?? '');
        if ($q === '') {
            $this->json(['ok' => true, 'q' => '', 'total' => 0, 'items' => []]);
        }

        $tourModel = $this->model('Tour');
        $allMatches = $tourModel->search(['q' => $q, 'sort' => 'popular'], null, 0);
        $items = [];
        foreach (array_slice($allMatches, 0, 6) as $t) {
            $items[] = [
                'id' => (int)$t['id'],
                'name' => $t['name'],
                'destination' => $t['destination'],
                'category' => $t['category_name'] ?? '',
                'departure_location' => $t['departure_location'] ?? 'TP. Hồ Chí Minh',
                'days' => (int)$t['days'],
                'price_formatted' => money($t['price']),
                'image' => $t['image'],
                'url' => BASE_URL . '/tour?id=' . (int)$t['id'],
            ];
        }

        $this->json([
            'ok' => true,
            'q' => $q,
            'total' => count($allMatches),
            'items' => $items,
        ]);
    }

    public function availability(): void
    {
        $departureId = (int)($_GET['departure_id'] ?? 0);
        if ($departureId > 0) {
            $dep = $this->model('TourDeparture')->find($departureId);
            if (!$dep) {
                $this->json(['ok' => false, 'message' => 'Không tìm thấy đợt khởi hành.'], 404);
            }
            $isClosedOrPast = ($dep['status'] === 'closed' || $dep['departure_date'] < date('Y-m-d'));
            $this->json([
                'ok' => true,
                'departure_id' => (int)$dep['id'],
                'departure_date' => $dep['departure_date'],
                'return_date' => $dep['return_date'],
                'price' => (float)$dep['price'],
                'capacity' => (int)$dep['capacity'],
                'booked' => (int)$dep['booked_guests'],
                'remaining' => $isClosedOrPast ? 0 : (int)$dep['remaining'],
                'status' => $isClosedOrPast ? 'closed' : $dep['status'],
                'is_closed' => $isClosedOrPast,
            ]);
        }

        $tourId = (int)($_GET['tour_id'] ?? 0);
        $date = trim($_GET['date'] ?? date('Y-m-d'));
        if ($tourId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->json(['ok' => false, 'message' => 'Tham số không hợp lệ.'], 400);
        }
        $info = $this->model('Tour')->availability($tourId, $date);
        $this->json(['ok' => true] + $info);
    }

    public function checkPromo(): void
    {
        $tourId = (int)($_GET['tour_id'] ?? 0);
        $code = trim($_GET['code'] ?? '');
        $subtotal = (float)($_GET['subtotal'] ?? 0);

        if ($code === '') {
            $this->json(['ok' => true, 'discount' => 0, 'message' => '']);
        }
        try {
            $calc = $this->model('Promotion')->validateAndCalculate($code, $tourId, $subtotal);
            $this->json([
                'ok' => true,
                'code' => $calc['promotion']['code'],
                'discount' => (float)$calc['discount'],
                'message' => 'Áp dụng mã ' . $calc['promotion']['code'] . ': giảm ' . money($calc['discount']),
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'discount' => 0, 'message' => $e->getMessage()]);
        }
    }
}
