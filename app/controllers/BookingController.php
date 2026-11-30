<?php

class BookingController extends Controller
{
    public function create(): void
    {
        $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tourId = (int)($_POST['tour_id'] ?? 0);
            try {
                $adults = max(1, (int)($_POST['adults'] ?? ($_POST['quantity'] ?? 1)));
                $children = max(0, (int)($_POST['children'] ?? 0));
                $departureId = !empty($_POST['departure_id']) ? (int)$_POST['departure_id'] : null;
                $bookingId = $this->model('Booking')->create(
                    (int)$_SESSION['user']['id'],
                    $tourId,
                    $adults,
                    $children,
                    trim($_POST['departure_date'] ?? ''),
                    trim($_POST['payment_method'] ?? 'payos'),
                    trim($_POST['promo_code'] ?? ''),
                    trim($_POST['contact_name'] ?? ($_SESSION['user']['name'] ?? '')),
                    trim($_POST['contact_phone'] ?? ''),
                    trim($_POST['note'] ?? ''),
                    $departureId
                );
                $this->setFlash('Tạo đơn đặt tour #' . $bookingId . ' thành công! Vui lòng hoàn tất thanh toán.', 'success');
                $this->redirect('/payments/checkout?booking_id=' . $bookingId);
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
                $this->redirect($tourId > 0 ? '/tour?id=' . $tourId : '/tours');
            }
        }

        $this->redirect('/tours');
    }

    public function history(): void
    {
        $this->requireLogin();
        $status = trim($_GET['status'] ?? '');

        $this->view('bookings/history', [
            'title' => 'Quản lý lịch sử đặt tour – TiKaTravel',
            'bookings' => $this->model('Booking')->byUser((int)$_SESSION['user']['id'], $status),
            'activeStatus' => $status,
        ]);
    }

    public function detail(): void
    {
        $this->requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        $booking = $this->model('Booking')->find($id);

        if (!$booking || ((int)$booking['user_id'] !== (int)$_SESSION['user']['id'] && !is_staff_or_admin())) {
            http_response_code(404);
            exit('Không tìm thấy đơn đặt tour.');
        }

        $this->view('bookings/detail', [
            'title' => 'Chi tiết đơn đặt tour #' . $id . ' – TiKaTravel',
            'booking' => $booking,
            'payments' => $this->model('Payment')->allByBooking($id),
            'itineraries' => $this->model('Tour')->getItineraries((int)$booking['tour_id']),
        ]);
    }

    public function cancel(): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            try {
                $this->model('Booking')->cancelByUser($bookingId, (int)$_SESSION['user']['id']);
                $this->setFlash('Đã hủy đơn đặt tour #' . $bookingId . '.', 'info');
            } catch (Throwable $e) {
                $this->setFlash($e->getMessage(), 'error');
            }
        }
        $this->redirect('/bookings');
    }
}
