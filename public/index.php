<?php
session_start();

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Controller.php';
require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/helpers/functions.php';

verify_csrf();

$router = new Router();

// Trang chủ, Khuyến mãi, Giới thiệu & Liên hệ
$router->get('/', [HomeController::class, 'index']);
$router->get('/promotions', [HomeController::class, 'promotions']);
$router->get('/about', [HomeController::class, 'about']);
$router->post('/about/contact', [HomeController::class, 'contact']);

// Xác thực (Khách hàng: /auth/login | Nhân viên & Quản trị viên: /admin/login)
$router->get('/auth/login', [AuthController::class, 'login']);
$router->post('/auth/login', [AuthController::class, 'login']);
$router->get('/auth/register', [AuthController::class, 'register']);
$router->post('/auth/register', [AuthController::class, 'register']);
$router->get('/auth/logout', [AuthController::class, 'logout']);
$router->get('/admin/login', [AuthController::class, 'adminLogin']);
$router->post('/admin/login', [AuthController::class, 'adminLogin']);
$router->get('/admin/logout', [AuthController::class, 'adminLogout']);

// Khám phá tour (Công khai cho khách vãng lai & khách hàng) + API tìm kiếm nhanh, kiểm tra chỗ trống & mã KM
$router->get('/tours', [TourController::class, 'index']);
$router->get('/tour', [TourController::class, 'detail']);
$router->get('/api/search-tours', [TourController::class, 'searchSuggest']);
$router->get('/api/tour-availability', [TourController::class, 'availability']);
$router->get('/api/check-promo', [TourController::class, 'checkPromo']);

// Phân hệ Khách hàng (Yêu cầu đăng nhập)
$router->get('/account', [AccountController::class, 'index']);
$router->post('/account/update', [AccountController::class, 'update']);
$router->post('/account/password', [AccountController::class, 'password']);

$router->get('/wishlist', [WishlistController::class, 'index']);
$router->post('/wishlist/toggle', [WishlistController::class, 'toggle']);

$router->post('/bookings/create', [BookingController::class, 'create']);
$router->get('/bookings', [BookingController::class, 'history']);
$router->get('/bookings/detail', [BookingController::class, 'detail']);
$router->post('/bookings/cancel', [BookingController::class, 'cancel']);

$router->get('/payments/checkout', [PaymentController::class, 'checkout']);
$router->post('/payments/process', [PaymentController::class, 'process']);
$router->post('/payments/payos-create', [PaymentController::class, 'payosCreate']);
$router->post('/payments/payos-cancel-ajax', [PaymentController::class, 'payosCancelAjax']);
$router->get('/api/payos-status', [PaymentController::class, 'payosStatus']);
$router->get('/payments/payos-return', [PaymentController::class, 'payosReturn']);
$router->get('/payments/payos-cancel', [PaymentController::class, 'payosCancel']);
$router->get('/payments/payos-check', [PaymentController::class, 'payosCheck']);
$router->post('/payments/payos-webhook', [PaymentController::class, 'payosWebhook']);
$router->get('/payments/receipt', [PaymentController::class, 'receipt']);

$router->post('/reviews/create', [ReviewController::class, 'create']);
$router->post('/reviews/delete', [ReviewController::class, 'delete']);

// ============================================================================
// Phân hệ Nhân viên (Vận hành) & Quản trị viên (Toàn quyền + Nhân sự + Báo cáo + AI)
// ============================================================================
$router->get('/admin', [AdminController::class, 'index']);

// Vận hành chung (Nhân viên & Quản trị viên; riêng thao tác Xóa chỉ Admin)
$router->get('/admin/categories', [AdminController::class, 'categories']);
$router->post('/admin/categories/save', [AdminController::class, 'saveCategory']);
$router->post('/admin/categories/delete', [AdminController::class, 'deleteCategory']);
$router->post('/admin/destinations/save', [AdminController::class, 'saveDestination']);
$router->post('/admin/destinations/delete', [AdminController::class, 'deleteDestination']);

$router->get('/admin/tours', [AdminController::class, 'tours']);
$router->post('/admin/tours/save', [AdminController::class, 'saveTour']);
$router->post('/admin/tours/toggle', [AdminController::class, 'toggleTour']);
$router->post('/admin/tours/delete', [AdminController::class, 'deleteTour']);
$router->get('/admin/tours/itinerary', [AdminController::class, 'itinerary']);
$router->post('/admin/tours/itinerary/save', [AdminController::class, 'saveItinerary']);
$router->post('/admin/tours/itinerary/delete', [AdminController::class, 'deleteItinerary']);
$router->get('/admin/tours/departures', [AdminController::class, 'departures']);
$router->post('/admin/tours/departures/save', [AdminController::class, 'saveDeparture']);
$router->post('/admin/tours/departures/toggle', [AdminController::class, 'toggleDeparture']);
$router->post('/admin/tours/departures/delete', [AdminController::class, 'deleteDeparture']);

$router->get('/admin/bookings', [AdminController::class, 'bookings']);
$router->post('/admin/bookings/status', [AdminController::class, 'updateBooking']);
$router->get('/admin/payments', [AdminController::class, 'payments']);
$router->post('/admin/payments/verify', [AdminController::class, 'verifyPayment']);

$router->get('/admin/inquiries', [AdminController::class, 'inquiries']);
$router->post('/admin/inquiries/update', [AdminController::class, 'updateInquiry']);

$router->get('/admin/reviews', [AdminController::class, 'reviews']);
$router->post('/admin/reviews/delete', [AdminController::class, 'deleteReview']);

$router->get('/admin/customers', [AdminController::class, 'customers']);
$router->post('/admin/customers/save', [AdminController::class, 'saveCustomer']);
$router->post('/admin/customers/toggle', [AdminController::class, 'toggleCustomer']);

// Quản trị cấp cao (CHỈ Quản trị viên - Admin)
$router->get('/admin/staff', [AdminController::class, 'staff']);
$router->post('/admin/staff/save', [AdminController::class, 'saveStaff']);
$router->post('/admin/staff/toggle', [AdminController::class, 'toggleStaff']);

$router->get('/admin/promotions', [AdminController::class, 'promotions']);
$router->post('/admin/promotions/save', [AdminController::class, 'savePromotion']);
$router->post('/admin/promotions/toggle', [AdminController::class, 'togglePromotion']);
$router->post('/admin/promotions/delete', [AdminController::class, 'deletePromotion']);

$router->get('/admin/reports', [AdminController::class, 'reports']);
$router->get('/admin/reports/export', [AdminController::class, 'exportReport']);

$router->get('/admin/demand', [AdminController::class, 'demand']);
$router->post('/admin/demand/run', [AdminController::class, 'runAI']);
$router->post('/admin/demand/recommendation', [AdminController::class, 'updateRecommendation']);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
