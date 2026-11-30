<?php

require_once __DIR__ . '/../services/AIService.php';

/**
 * Phân quyền rõ ràng giữa 2 vai trò nội bộ:
 *  - Nhân viên (staff): Tổng quan vận hành, Danh mục & Điểm đến (thêm/sửa), Tour & Lịch trình (thêm/sửa/bật-tắt),
 *                       Quản lý đặt tour (xác nhận, duyệt CK), Chăm sóc yêu cầu tư vấn, Kiểm duyệt đánh giá, Tra cứu & hỗ trợ khách hàng.
 *  - Quản trị viên (admin): Toàn bộ quyền của Nhân viên + Quản lý Nhân viên, Quản lý Khuyến mãi,
 *                           Xóa dữ liệu & khóa tài khoản khách hàng, Thống kê & Báo cáo doanh thu, Hệ thống AI Dự báo & Đề xuất tối ưu.
 */
class AdminController extends Controller
{
    public function index(): void
    {
        $this->requireStaffOrAdmin();
        $latestRun = null;
        $recommendations = [];
        if (is_admin()) {
            $latestRun = $this->model('AIForecast')->latestRun();
            $recommendations = $latestRun ? $this->model('AIForecast')->recommendationsForRun((int)$latestRun['id']) : [];
        }

        $this->view('admin/dashboard', [
            'title' => (is_admin() ? 'Bảng điều khiển Quản trị' : 'Không gian làm việc Nhân viên') . ' – TiKaTravel',
            'stats' => $this->model('Analytics')->summary(),
            'bookings' => $this->model('Booking')->all(),
            'inquiries' => array_slice($this->model('ContactMessage')->all('new'), 0, 5),
            'latestRun' => $latestRun,
            'recommendations' => array_slice($recommendations, 0, 4),
        ]);
    }

    // =========================================================================
    // 1. QUẢN LÝ DANH MỤC & ĐIỂM ĐẾN (Nhân viên: thêm/sửa | Admin: toàn quyền)
    // =========================================================================
    public function categories(): void
    {
        $this->requireStaffOrAdmin();
        $catModel = $this->model('Category');
        $destModel = $this->model('Destination');

        $editCat = !empty($_GET['edit_cat']) ? $catModel->find((int)$_GET['edit_cat']) : null;
        $editDest = !empty($_GET['edit_dest']) ? $destModel->find((int)$_GET['edit_dest']) : null;

        $this->view('admin/categories', [
            'title' => 'Quản lý danh mục & điểm đến – TiKaTravel',
            'categories' => $catModel->allWithCounts(),
            'destinations' => $destModel->allWithCounts(),
            'editCat' => $editCat,
            'editDest' => $editDest,
        ]);
    }

    public function saveCategory(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->model('Category')->save($_POST);
                $this->setFlash(!empty($_POST['id']) ? 'Đã cập nhật danh mục.' : 'Đã thêm danh mục mới.', 'success');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/categories');
    }

    public function deleteCategory(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model('Category')->delete((int)($_POST['id'] ?? 0));
            $this->setFlash('Đã xóa danh mục.', 'info');
        }
        $this->redirect('/admin/categories');
    }

    public function saveDestination(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $data = $_POST;
                if (
                    !empty($_FILES['image_file'])
                    && is_array($_FILES['image_file'])
                    && (int)($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
                ) {
                    $data['image'] = $this->saveUploadedImage($_FILES['image_file'], 'destinations', 'dest', 'Ảnh điểm đến');
                }
                $this->model('Destination')->save($data);
                $this->setFlash(!empty($_POST['id']) ? 'Đã cập nhật điểm đến.' : 'Đã thêm điểm đến mới.', 'success');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/categories#destinations');
    }

    public function deleteDestination(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model('Destination')->delete((int)($_POST['id'] ?? 0));
            $this->setFlash('Đã xóa điểm đến.', 'info');
        }
        $this->redirect('/admin/categories#destinations');
    }

    // =========================================================================
    // 2. QUẢN LÝ TOUR & LỊCH TRÌNH (Nhân viên: thêm/sửa/bật-tắt | Admin: toàn quyền)
    // =========================================================================
    public function tours(): void
    {
        $this->requireStaffOrAdmin();
        $tourModel = $this->model('Tour');
        $editTour = !empty($_GET['edit_id']) ? $tourModel->find((int)$_GET['edit_id']) : null;
        $editImages = $editTour ? $tourModel->getImages((int)$editTour['id']) : [];
        $editItineraries = $editTour ? $tourModel->getItineraries((int)$editTour['id']) : [];

        $this->view('admin/tours', [
            'title' => 'Quản lý tour & lịch trình – TiKaTravel',
            'tours' => $tourModel->adminAll(trim($_GET['q'] ?? '')),
            'categories' => $this->model('Category')->allWithCounts(),
            'destinations' => $this->model('Destination')->allWithCounts(),
            'editTour' => $editTour,
            'editImages' => $editImages,
            'editItineraries' => $editItineraries,
            'q' => trim($_GET['q'] ?? ''),
        ]);
    }

    public function saveTour(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $isUpdate = !empty($_POST['id']);
                $data = $_POST;
                $urls = isset($data['gallery_urls']) && is_array($data['gallery_urls']) ? $data['gallery_urls'] : [];
                for ($i = 0; $i < 5; $i++) {
                    if (!isset($urls[$i])) {
                        $urls[$i] = '';
                    }
                }

                if (!empty($_FILES['gallery_files']) && is_array($_FILES['gallery_files']['name'] ?? null)) {
                    for ($i = 0; $i < 5; $i++) {
                        $err = (int)($_FILES['gallery_files']['error'][$i] ?? UPLOAD_ERR_NO_FILE);
                        if ($err === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }
                        $file = [
                            'name' => $_FILES['gallery_files']['name'][$i] ?? '',
                            'type' => $_FILES['gallery_files']['type'][$i] ?? '',
                            'tmp_name' => $_FILES['gallery_files']['tmp_name'][$i] ?? '',
                            'error' => $err,
                            'size' => (int)($_FILES['gallery_files']['size'][$i] ?? 0),
                        ];
                        $urls[$i] = $this->saveTourImageUpload($file, $i);
                    }
                }

                $data['gallery_urls'] = $urls;
                if (trim((string)($urls[0] ?? '')) !== '') {
                    $data['image'] = trim((string)$urls[0]);
                }

                $this->model('Tour')->save($data);
                $this->setFlash($isUpdate ? 'Đã cập nhật thông tin tour.' : 'Đã thêm tour mới thành công.', 'success');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/tours');
    }

    private function saveTourImageUpload(array $file, int $slot): string
    {
        $slotNum = $slot + 1;
        return $this->saveUploadedImage($file, 'tours', 'tour_s' . $slotNum, "Ảnh #$slotNum");
    }

    private function saveUploadedImage(array $file, string $subDir, string $prefix, string $label): string
    {
        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                throw new RuntimeException("$label vượt quá dung lượng cho phép.");
            }
            throw new RuntimeException("Tải $label thất bại (mã lỗi $err).");
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new RuntimeException("$label vượt quá giới hạn 5MB.");
        }
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException("Tệp tải lên cho $label không hợp lệ.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($file['tmp_name']);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!isset($extMap[$mime])) {
            throw new RuntimeException("$label chỉ hỗ trợ định dạng JPG, PNG, WEBP hoặc GIF.");
        }

        $safeDir = trim($subDir, '/\\');
        $dir = __DIR__ . '/../../public/uploads/' . $safeDir;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu hình ảnh.');
        }

        $filename = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];
        $dest = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new RuntimeException("Không thể lưu $label lên máy chủ.");
        }

        return rtrim(BASE_URL, '/') . '/uploads/' . $safeDir . '/' . $filename;
    }

    public function toggleTour(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model('Tour')->toggleStatus((int)($_POST['id'] ?? 0));
            $this->setFlash('Đã đổi trạng thái hiển thị tour.', 'info');
        }
        $this->redirect('/admin/tours');
    }

    public function deleteTour(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $deleted = $this->model('Tour')->delete((int)($_POST['id'] ?? 0));
            $this->setFlash(
                $deleted ? 'Đã xóa tour.' : 'Tour đã có đơn đặt nên hệ thống chuyển sang trạng thái tạm ngưng (inactive).',
                'info'
            );
        }
        $this->redirect('/admin/tours');
    }

    public function itinerary(): void
    {
        $this->requireStaffOrAdmin();
        $tourId = (int)($_GET['tour_id'] ?? 0);
        $tourModel = $this->model('Tour');
        $tour = $tourModel->find($tourId);
        if (!$tour) {
            $this->setFlash('Không tìm thấy tour.', 'error');
            $this->redirect('/admin/tours');
        }

        $itineraries = $tourModel->getItineraries($tourId);
        $editItem = null;
        if (!empty($_GET['edit_day'])) {
            foreach ($itineraries as $it) {
                if ((int)$it['id'] === (int)$_GET['edit_day']) {
                    $editItem = $it;
                    break;
                }
            }
        }

        $this->view('admin/itinerary', [
            'title' => 'Lịch trình tour: ' . $tour['name'],
            'tour' => $tour,
            'itineraries' => $itineraries,
            'editItem' => $editItem,
        ]);
    }

    public function saveItinerary(): void
    {
        $this->requireStaffOrAdmin();
        $tourId = (int)($_POST['tour_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tourId > 0) {
            try {
                $this->model('Tour')->saveItinerary($tourId, $_POST);
                $this->setFlash('Đã lưu lịch trình ngày tour.', 'success');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/tours/itinerary?tour_id=' . $tourId);
    }

    public function deleteItinerary(): void
    {
        $this->requireStaffOrAdmin();
        $tourId = (int)($_POST['tour_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tourId > 0) {
            $this->model('Tour')->deleteItinerary((int)($_POST['id'] ?? 0), $tourId);
            $this->setFlash('Đã xóa mục lịch trình.', 'info');
        }
        $this->redirect('/admin/tours/itinerary?tour_id=' . $tourId);
    }

    // =========================================================================
    // 2B. QUẢN LÝ ĐỢT KHỞI HÀNH THEO TOUR (Nhân viên & Admin | Xóa: Admin)
    // =========================================================================
    public function departures(): void
    {
        $this->requireStaffOrAdmin();
        $tourId = (int)($_GET['tour_id'] ?? 0);
        $tour = $this->model('Tour')->find($tourId);
        if (!$tour) {
            $this->setFlash('Không tìm thấy tour.', 'error');
            $this->redirect('/admin/tours');
        }

        $depModel = $this->model('TourDeparture');
        $departures = $depModel->allForTourAdmin($tourId);
        $editDep = !empty($_GET['edit_dep']) ? $depModel->find((int)$_GET['edit_dep']) : null;
        if ($editDep && (int)$editDep['tour_id'] !== $tourId) {
            $editDep = null;
        }

        // Gợi ý ngày mở đợt mới từ Đề xuất tối ưu AI
        $aiSuggest = null;
        if (!$editDep && !empty($_GET['suggest_open'])) {
            $latestDate = date('Y-m-d', strtotime('+14 days'));
            foreach ($departures as $d) {
                if ($d['departure_date'] >= $latestDate) {
                    $latestDate = date('Y-m-d', strtotime($d['departure_date'] . ' +7 days'));
                }
            }
            $aiSuggest = [
                'departure_date' => $latestDate,
                'return_date' => date('Y-m-d', strtotime($latestDate . ' +' . max(0, (int)$tour['days'] - 1) . ' days')),
                'price' => (float)$tour['price'],
                'capacity' => (int)$tour['capacity'],
                'note' => 'Đợt tăng cường theo Đề xuất tối ưu AI',
                'rec_id' => (int)($_GET['rec_id'] ?? 0),
            ];
        }

        $this->view('admin/departures', [
            'title' => 'Lịch khởi hành: ' . $tour['name'],
            'tour' => $tour,
            'departures' => $departures,
            'editDep' => $editDep,
            'aiSuggest' => $aiSuggest,
        ]);
    }

    public function saveDeparture(): void
    {
        $this->requireStaffOrAdmin();
        $tourId = (int)($_POST['tour_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tourId > 0) {
            try {
                $isUpdate = !empty($_POST['id']);
                $this->model('TourDeparture')->save($tourId, $_POST);
                if (!empty($_POST['rec_id']) && is_admin()) {
                    $this->model('AIForecast')->updateRecommendationStatus((int)$_POST['rec_id'], 'applied');
                }
                $this->setFlash($isUpdate ? 'Đã cập nhật đợt khởi hành.' : 'Đã mở đợt khởi hành mới thành công!', 'success');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/tours/departures?tour_id=' . $tourId);
    }

    public function toggleDeparture(): void
    {
        $this->requireStaffOrAdmin();
        $tourId = (int)($_POST['tour_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tourId > 0) {
            try {
                $this->model('TourDeparture')->toggleStatus((int)($_POST['id'] ?? 0), $tourId);
                $this->setFlash('Đã thay đổi trạng thái đợt khởi hành.', 'info');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'warning');
            }
        }
        $this->redirect('/admin/tours/departures?tour_id=' . $tourId);
    }

    public function deleteDeparture(): void
    {
        $this->requireAdmin();
        $tourId = (int)($_POST['tour_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tourId > 0) {
            $deleted = $this->model('TourDeparture')->delete((int)($_POST['id'] ?? 0), $tourId);
            $this->setFlash(
                $deleted ? 'Đã xóa đợt khởi hành.' : 'Đợt khởi hành đã có khách đặt nên được chuyển sang trạng thái Đã đóng.',
                'info'
            );
        }
        $this->redirect('/admin/tours/departures?tour_id=' . $tourId);
    }

    // =========================================================================
    // 3. QUẢN LÝ ĐẶT TOUR (Nhân viên & Quản trị viên)
    // =========================================================================
    public function bookings(): void
    {
        $this->requireStaffOrAdmin();
        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'status' => trim($_GET['status'] ?? ''),
            'payment_status' => trim($_GET['payment_status'] ?? ''),
        ];

        $this->view('admin/bookings', [
            'title' => 'Quản lý đặt tour – TiKaTravel',
            'bookings' => $this->model('Booking')->all($filters),
            'filters' => $filters,
        ]);
    }

    public function updateBooking(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->model('Booking')->updateStatus(
                    (int)($_POST['booking_id'] ?? 0),
                    trim($_POST['status'] ?? 'pending'),
                    trim($_POST['payment_status'] ?? 'unpaid'),
                    (int)$_SESSION['user']['id']
                );
                $this->setFlash('Đã cập nhật trạng thái đơn #' . (int)$_POST['booking_id'] . '.', 'success');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/bookings');
    }

    // =========================================================================
    // 3B. QUẢN LÝ GIAO DỊCH & ĐỐI SOÁT THANH TOÁN (Nhân viên & Quản trị viên)
    // =========================================================================
    public function payments(): void
    {
        $this->requireStaffOrAdmin();
        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'status' => trim($_GET['status'] ?? ''),
            'method' => trim($_GET['method'] ?? ''),
        ];
        $payModel = $this->model('Payment');
        $this->view('admin/payments', [
            'title' => 'Giao dịch & Đối soát thanh toán – TiKaTravel',
            'payments' => $payModel->allForAdmin($filters),
            'summary' => $payModel->adminSummary(),
            'filters' => $filters,
        ]);
    }

    public function verifyPayment(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $paymentId = (int)($_POST['payment_id'] ?? 0);
            $action = trim($_POST['action'] ?? '');
            $note = trim($_POST['note'] ?? '');

            if ($action === 'refund' && !is_admin()) {
                $this->setFlash('Chỉ Quản trị viên mới có quyền xác nhận hoàn tiền.', 'error');
                $this->redirect('/admin/payments');
            }

            try {
                $this->model('Payment')->verifyAction($paymentId, $action, (int)$_SESSION['user']['id'], $note);
                $msg = match ($action) {
                    'approve' => 'Đã duyệt nhận tiền và xác nhận đơn đặt tour!',
                    'reject' => 'Đã từ chối giao dịch chuyển khoản để khách kiểm tra và gửi lại.',
                    'refund' => 'Đã xác nhận hoàn tiền thành công.',
                    default => 'Đã cập nhật giao dịch.',
                };
                $this->setFlash($msg, $action === 'approve' ? 'success' : 'info');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/payments');
    }

    // =========================================================================
    // 4. CHĂM SÓC YÊU CẦU TƯ VẤN & KIỂM DUYỆT ĐÁNH GIÁ (Nhân viên & Admin)
    // =========================================================================
    public function inquiries(): void
    {
        $this->requireStaffOrAdmin();
        $status = trim($_GET['status'] ?? '');
        $this->view('admin/inquiries', [
            'title' => 'Yêu cầu tư vấn khách hàng – TiKaTravel',
            'inquiries' => $this->model('ContactMessage')->all($status),
            'activeStatus' => $status,
        ]);
    }

    public function updateInquiry(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $status = trim($_POST['status'] ?? 'processing');
            $note = trim($_POST['staff_note'] ?? '');
            if ($id > 0) {
                $this->model('ContactMessage')->updateStatus($id, $status, $note, (int)$_SESSION['user']['id']);
                $this->setFlash('Đã cập nhật trạng thái yêu cầu tư vấn #' . $id . '.', 'success');
            }
        }
        $this->redirect('/admin/inquiries');
    }

    public function reviews(): void
    {
        $this->requireStaffOrAdmin();
        $q = trim($_GET['q'] ?? '');
        $rating = (int)($_GET['rating'] ?? 0);
        $this->view('admin/reviews', [
            'title' => 'Kiểm duyệt đánh giá tour – TiKaTravel',
            'reviews' => $this->model('Review')->allForModeration($q, $rating),
            'q' => $q,
            'rating' => $rating,
        ]);
    }

    public function deleteReview(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model('Review')->delete((int)($_POST['id'] ?? 0), (int)$_SESSION['user']['id'], true);
            $this->setFlash('Đã xóa đánh giá vi phạm.', 'info');
        }
        $this->redirect('/admin/reviews');
    }

    // =========================================================================
    // 5. QUẢN LÝ KHÁCH HÀNG (Nhân viên: xem & sửa thông tin | Admin: khóa/mở khóa)
    // =========================================================================
    public function customers(): void
    {
        $this->requireStaffOrAdmin();
        $userModel = $this->model('User');
        $q = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $editCustomer = !empty($_GET['edit_id']) ? $userModel->findById((int)$_GET['edit_id']) : null;
        if ($editCustomer && ($editCustomer['role'] ?? '') !== 'customer') {
            $editCustomer = null;
        }
        $customerBookings = $editCustomer ? $this->model('Booking')->byUser((int)$editCustomer['id']) : [];

        $this->view('admin/customers', [
            'title' => 'Quản lý khách hàng – TiKaTravel',
            'customers' => $userModel->customers($q, $status),
            'editCustomer' => $editCustomer,
            'customerBookings' => $customerBookings,
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function saveCustomer(): void
    {
        $this->requireStaffOrAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            if ($id > 0 && $name !== '') {
                $status = is_admin() ? trim($_POST['status'] ?? 'active') : null;
                $this->model('User')->adminUpdate(
                    $id,
                    $name,
                    trim($_POST['phone'] ?? ''),
                    trim($_POST['address'] ?? ''),
                    $status
                );
                $this->setFlash('Đã cập nhật hồ sơ khách hàng.', 'success');
            } else {
                $this->setFlash('Thông tin khách hàng không hợp lệ.', 'error');
            }
        }
        $this->redirect('/admin/customers');
    }

    public function toggleCustomer(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model('User')->toggleStatus((int)($_POST['id'] ?? 0));
            $this->setFlash('Đã thay đổi trạng thái tài khoản khách hàng.', 'info');
        }
        $this->redirect('/admin/customers');
    }

    // =========================================================================
    // 6. QUẢN LÝ NHÂN VIÊN (CHỈ QUẢN TRỊ VIÊN - ADMIN)
    // =========================================================================
    public function staff(): void
    {
        $this->requireAdmin();
        $userModel = $this->model('User');
        $q = trim($_GET['q'] ?? '');
        $editStaff = !empty($_GET['edit_id']) ? $userModel->findById((int)$_GET['edit_id']) : null;
        if ($editStaff && ($editStaff['role'] ?? '') !== 'staff') {
            $editStaff = null;
        }

        $this->view('admin/staff', [
            'title' => 'Quản lý nhân viên – TiKaTravel',
            'staffList' => $userModel->staffList($q),
            'editStaff' => $editStaff,
            'q' => $q,
        ]);
    }

    public function saveStaff(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $isUpdate = !empty($_POST['id']);
                $this->model('User')->saveStaff($_POST);
                $this->setFlash($isUpdate ? 'Đã cập nhật hồ sơ nhân viên.' : 'Đã tạo tài khoản nhân viên mới thành công.', 'success');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/staff');
    }

    public function toggleStaff(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model('User')->toggleStaffStatus((int)($_POST['id'] ?? 0));
            $this->setFlash('Đã thay đổi trạng thái tài khoản nhân viên.', 'info');
        }
        $this->redirect('/admin/staff');
    }

    // =========================================================================
    // 7. QUẢN LÝ KHUYẾN MÃI (CHỈ QUẢN TRỊ VIÊN - ADMIN)
    // =========================================================================
    public function promotions(): void
    {
        $this->requireAdmin();
        $promoModel = $this->model('Promotion');
        $editPromo = !empty($_GET['edit_id']) ? $promoModel->find((int)$_GET['edit_id']) : null;

        $prefill = null;
        if (!$editPromo && !empty($_GET['suggest_tour_id'])) {
            $disc = max(5, min(50, (int)($_GET['suggest_discount'] ?? 10)));
            $tid = (int)$_GET['suggest_tour_id'];
            $prefill = [
                'code' => 'AI' . $tid . 'OFF' . $disc,
                'name' => trim($_GET['suggest_name'] ?? ('Ưu đãi kích cầu AI giảm ' . $disc . '%')),
                'description' => 'Chương trình khuyến mãi tạo từ Đề xuất tối ưu của Hệ thống AI dự báo nhu cầu.',
                'discount_type' => 'percent',
                'discount_value' => $disc,
                'min_order_amount' => 2000000,
                'max_discount' => 1500000,
                'usage_limit' => 50,
                'start_date' => date('Y-m-d'),
                'end_date' => date('Y-m-d', strtotime('+30 days')),
                'tour_id' => $tid,
                'status' => 'active',
                'rec_id' => (int)($_GET['rec_id'] ?? 0),
            ];
        }

        $this->view('admin/promotions', [
            'title' => 'Quản lý khuyến mãi – TiKaTravel',
            'promotions' => $promoModel->all(),
            'tours' => $this->model('Tour')->adminAll(),
            'editPromo' => $editPromo,
            'prefill' => $prefill,
        ]);
    }

    public function savePromotion(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->model('Promotion')->save($_POST);
                if (!empty($_POST['rec_id'])) {
                    $this->model('AIForecast')->updateRecommendationStatus((int)$_POST['rec_id'], 'applied');
                }
                $this->setFlash(!empty($_POST['id']) ? 'Đã cập nhật khuyến mãi.' : 'Đã tạo khuyến mãi mới.', 'success');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/promotions');
    }

    public function togglePromotion(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model('Promotion')->toggleStatus((int)($_POST['id'] ?? 0));
            $this->setFlash('Đã cập nhật trạng thái khuyến mãi.', 'info');
        }
        $this->redirect('/admin/promotions');
    }

    public function deletePromotion(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->model('Promotion')->delete((int)($_POST['id'] ?? 0));
            $this->setFlash('Đã xóa khuyến mãi.', 'info');
        }
        $this->redirect('/admin/promotions');
    }

    // =========================================================================
    // 8. XEM THỐNG KÊ & BÁO CÁO (CHỈ QUẢN TRỊ VIÊN - ADMIN)
    // =========================================================================
    public function reports(): void
    {
        $this->requireAdmin();
        $preset = trim($_GET['preset'] ?? '');
        $today = date('Y-m-d');

        if ($preset !== '') {
            $to = $today;
            $from = match ($preset) {
                '30d' => date('Y-m-d', strtotime('-30 days')),
                '90d' => date('Y-m-d', strtotime('-3 months')),
                '6m' => date('Y-m-d', strtotime('-6 months')),
                'ytd' => date('Y-01-01'),
                '1y' => date('Y-m-d', strtotime('-12 months')),
                'all' => '2020-01-01',
                default => date('Y-m-d', strtotime('-6 months')),
            };
        } else {
            $from = trim($_GET['from'] ?? date('Y-m-d', strtotime('-6 months')));
            $to = trim($_GET['to'] ?? $today);
            if (!isset($_GET['from']) && !isset($_GET['to'])) {
                $preset = '6m';
            }
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $categoryId = (int)($_GET['category_id'] ?? 0);
        $analytics = $this->model('Analytics');

        $this->view('admin/reports', [
            'title' => 'Thống kê & Báo cáo – TiKaTravel',
            'from' => $from,
            'to' => $to,
            'preset' => $preset,
            'categoryId' => $categoryId,
            'categories' => $this->model('Category')->allWithCounts(),
            'summary' => $analytics->reportSummary($from, $to, $categoryId),
            'monthly' => $analytics->monthlySeries($from, $to, $categoryId),
            'byCategory' => $analytics->byCategory($from, $to),
            'topTours' => $analytics->topTours($from, $to, $categoryId),
            'byDestination' => $analytics->byDestination($from, $to, $categoryId),
            'statusRows' => $analytics->statusBreakdown($from, $to, $categoryId),
            'paymentRows' => $analytics->paymentMethodBreakdown($from, $to, $categoryId),
            'occupancyRows' => $analytics->departureOccupancy($from, $to, $categoryId),
            'promoStats' => $analytics->promotionPerformance($from, $to, $categoryId),
            'topCustomers' => $analytics->topCustomers($from, $to, $categoryId),
        ]);
    }

    public function exportReport(): void
    {
        $this->requireAdmin();
        $from = trim($_GET['from'] ?? date('Y-m-d', strtotime('-6 months')));
        $to = trim($_GET['to'] ?? date('Y-m-d'));
        $categoryId = (int)($_GET['category_id'] ?? 0);

        $rows = $this->model('Analytics')->exportRows($from, $to, $categoryId);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="bao_cao_tikatravel_' . $from . '_' . $to . '.csv"');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'Ma don', 'Ngay tao', 'Khach hang', 'Email', 'Tour', 'Diem den',
            'Ngay khoi hanh', 'Nguoi lon', 'Tre em', 'Tong khach', 'Tam tinh', 'Giam gia', 'Thanh tien',
            'Phuong thuc TT', 'Trang thai TT', 'Trang thai don',
        ]);
        foreach ($rows as $r) {
            fputcsv($out, [
                '#' . $r['id'], $r['created_at'], $r['customer_name'], $r['email'],
                $r['tour_name'], $r['destination'], $r['departure_date'],
                $r['adults'], $r['children'], $r['quantity'],
                $r['subtotal'], $r['discount_amount'], $r['total_amount'],
                $r['payment_method'], $r['payment_status'], $r['status'],
            ]);
        }
        fclose($out);
        exit;
    }

    // =========================================================================
    // 9. XEM BÁO CÁO DỰ BÁO NHU CẦU & HỆ THỐNG AI (CHỈ QUẢN TRỊ VIÊN - ADMIN)
    // =========================================================================
    public function demand(): void
    {
        $this->requireAdmin();
        $aiModel = $this->model('AIForecast');
        $run = $aiModel->latestRun();

        if (!$run) {
            $aiService = new AIService();
            $aiService->runPipeline(3);
            $run = $aiModel->latestRun();
        }

        $runId = (int)$run['id'];
        $showOptimize = ($_GET['extend'] ?? '1') !== '0';

        $this->view('admin/demand', [
            'title' => 'Báo cáo dự báo nhu cầu & Đề xuất tối ưu AI – TiKaTravel',
            'run' => $run,
            'recentRuns' => $aiModel->recentRuns(5),
            'tourForecasts' => $aiModel->tourSummaryForRun($runId),
            'detailForecasts' => $aiModel->forecastsForRun($runId),
            'destForecasts' => $aiModel->destinationSummaryForRun($runId),
            'recommendations' => $aiModel->recommendationsForRun($runId),
            'showOptimize' => $showOptimize,
        ]);
    }

    public function runAI(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $horizon = max(1, min(6, (int)($_POST['horizon_months'] ?? 3)));
            try {
                $aiService = new AIService();
                $runId = $aiService->runPipeline($horizon);
                $this->setFlash("Hệ thống AI đã hoàn tất dự báo $horizon tháng tới và cập nhật Đề xuất tối ưu – Phiên #$runId.", 'success');
            } catch (Throwable $e) {
                $this->setFlash('Lỗi chạy phân tích AI: ' . $e->getMessage(), 'error');
            }
        }
        $this->redirect('/admin/demand');
    }

    public function updateRecommendation(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $status = trim($_POST['status'] ?? 'applied');
            $this->model('AIForecast')->updateRecommendationStatus($id, $status);
            $this->setFlash('Đã cập nhật trạng thái đề xuất tối ưu.', 'success');
        }
        $this->redirect('/admin/demand#optimization');
    }
}
