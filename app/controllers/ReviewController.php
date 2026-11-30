<?php

class ReviewController extends Controller
{
    public function create(): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = (int)$_SESSION['user']['id'];
            $tourId = (int)($_POST['tour_id'] ?? 0);
            $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
            $content = trim($_POST['content'] ?? '');

            if (!is_staff_or_admin() && !$this->model('Booking')->hasVerifiedBooking($userId, $tourId)) {
                $this->setFlash('Chỉ khách hàng đã đặt và được xác nhận tham gia tour này mới có thể gửi đánh giá.', 'warning');
                $this->redirect('/tour?id=' . $tourId . '#reviews');
            }

            if ($tourId > 0 && $content !== '') {
                $this->model('Review')->add($userId, $tourId, $rating, $content);
                $this->setFlash('Cảm ơn bạn đã gửi đánh giá xác thực cho tour!', 'success');
                $this->redirect('/tour?id=' . $tourId . '#reviews');
            }
            $this->setFlash('Vui lòng nhập nội dung đánh giá.', 'error');
            $this->redirect($tourId > 0 ? '/tour?id=' . $tourId : '/tours');
        }
        $this->redirect('/tours');
    }

    public function delete(): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $reviewId = (int)($_POST['review_id'] ?? 0);
            $returnTo = trim($_POST['return_to'] ?? '/account');
            $this->model('Review')->delete($reviewId, (int)$_SESSION['user']['id'], is_staff_or_admin());
            $this->setFlash('Đã xóa đánh giá.', 'info');
            if (str_starts_with($returnTo, '/')) {
                $this->redirect($returnTo);
            }
        }
        $this->redirect('/account');
    }
}
