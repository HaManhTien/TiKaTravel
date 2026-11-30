<?php

class WishlistController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $this->view('wishlist/index', [
            'title' => 'Tour yêu thích – TiKaTravel',
            'tours' => $this->model('Wishlist')->toursForUser((int)$_SESSION['user']['id']),
        ]);
    }

    public function toggle(): void
    {
        if (empty($_SESSION['user'])) {
            if (!empty($_POST['ajax'])) {
                $this->json(['ok' => false, 'require_login' => true, 'login_url' => BASE_URL . '/auth/login'], 401);
            }
            $this->requireLogin();
        }

        $tourId = (int)($_POST['tour_id'] ?? 0);
        if ($tourId <= 0) {
            $this->redirect('/tours');
        }

        $saved = $this->model('Wishlist')->toggle((int)$_SESSION['user']['id'], $tourId);
        if (!empty($_POST['ajax'])) {
            $this->json(['ok' => true, 'saved' => $saved]);
        }

        $this->setFlash($saved ? 'Đã lưu tour vào danh sách yêu thích.' : 'Đã bỏ tour khỏi danh sách yêu thích.', 'info');
        $returnTo = trim($_POST['return_to'] ?? '/wishlist');
        $this->redirect(str_starts_with($returnTo, '/') ? $returnTo : '/wishlist');
    }
}
