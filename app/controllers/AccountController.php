<?php

/**
 * Use Case: Quản lý tài khoản (Khách hàng <<Include>> Đăng nhập)
 */
class AccountController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $userId = (int)$_SESSION['user']['id'];
        $userModel = $this->model('User');

        $this->view('account/index', [
            'title' => 'Quản lý tài khoản – TiKaTravel',
            'user' => $userModel->findById($userId),
            'stats' => $userModel->accountStats($userId),
            'reviews' => $this->model('Review')->byUser($userId),
        ]);
    }

    public function update(): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = (int)$_SESSION['user']['id'];
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');

            if ($name === '') {
                $this->setFlash('Họ và tên không được để trống.', 'error');
            } else {
                $this->model('User')->updateProfile($userId, $name, $phone, $address);
                $_SESSION['user']['name'] = $name;
                $this->setFlash('Đã cập nhật thông tin tài khoản thành công.', 'success');
            }
        }
        $this->redirect('/account');
    }

    public function password(): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userId = (int)$_SESSION['user']['id'];
            $current = $_POST['current_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            $userModel = $this->model('User');
            $user = $userModel->findById($userId);

            if (!$user || !password_verify($current, $user['password'])) {
                $this->setFlash('Mật khẩu hiện tại không chính xác.', 'error');
            } elseif (strlen($newPass) < 8) {
                $this->setFlash('Mật khẩu mới phải có ít nhất 8 ký tự.', 'error');
            } elseif ($newPass !== $confirm) {
                $this->setFlash('Mật khẩu mới xác nhận không khớp.', 'error');
            } else {
                $userModel->updatePassword($userId, $newPass);
                $this->setFlash('Đổi mật khẩu thành công.', 'success');
            }
        }
        $this->redirect('/account');
    }
}
