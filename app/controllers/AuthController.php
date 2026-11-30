<?php

class AuthController extends Controller
{
    /**
     * Đăng nhập dành riêng cho Khách hàng (/auth/login).
     */
    public function login(): void
    {
        if (!empty($_SESSION['user'])) {
            $role = $_SESSION['user']['role'] ?? 'customer';
            $this->redirect(in_array($role, ['admin', 'staff'], true) ? '/admin' : '/tours');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $u = $this->model('User')->findByEmail($email);

            if ($u && password_verify($password, $u['password'])) {
                if (in_array($u['role'], ['admin', 'staff'], true)) {
                    $this->setFlash('Tài khoản Nhân viên / Quản trị viên vui lòng đăng nhập tại Cổng Quản trị nội bộ.', 'info');
                    $this->redirect('/admin/login');
                }

                if (($u['status'] ?? 'active') !== 'active') {
                    $this->setFlash('Tài khoản của bạn hiện đang bị khóa. Vui lòng liên hệ bộ phận hỗ trợ.', 'error');
                    $this->redirect('/auth/login');
                }

                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$u['id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'role' => $u['role'],
                    'staff_title' => null,
                    'department' => null,
                ];

                $intended = $_SESSION['intended_url'] ?? '';
                unset($_SESSION['intended_url']);

                if ($intended && str_starts_with($intended, '/') && !str_starts_with($intended, '/auth/') && !str_starts_with($intended, '/admin')) {
                    $this->redirect($intended);
                }

                $this->redirect('/tours');
            }

            $this->setFlash('Email hoặc mật khẩu không chính xác.', 'error');
        }

        $this->view('auth/login', ['title' => 'Đăng nhập – TiKaTravel']);
    }

    /**
     * Trang đăng nhập riêng biệt cho Nhân viên & Quản trị viên (/admin/login).
     */
    public function adminLogin(): void
    {
        if (!empty($_SESSION['user']) && in_array($_SESSION['user']['role'] ?? '', ['admin', 'staff'], true)) {
            $this->redirect('/admin');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $u = $this->model('User')->findByEmail($email);

            if ($u && password_verify($password, $u['password'])) {
                if (!in_array($u['role'], ['admin', 'staff'], true)) {
                    $this->setFlash('Tài khoản Khách hàng không có quyền truy cập Cổng Quản trị.', 'error');
                    $this->redirect('/admin/login');
                }

                if (($u['status'] ?? 'active') !== 'active') {
                    $this->setFlash('Tài khoản nội bộ này hiện đang bị khóa. Vui lòng liên hệ Quản trị viên.', 'error');
                    $this->redirect('/admin/login');
                }

                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$u['id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'role' => $u['role'],
                    'staff_title' => $u['staff_title'] ?? null,
                    'department' => $u['department'] ?? null,
                ];

                $intended = $_SESSION['admin_intended_url'] ?? '';
                unset($_SESSION['admin_intended_url'], $_SESSION['intended_url']);

                $roleText = $u['role'] === 'admin' ? 'Quản trị viên' : 'Nhân viên';
                $this->setFlash('Đăng nhập thành công! Chào mừng ' . $roleText . ' ' . $u['name'] . '.', 'success');

                if ($intended && str_starts_with($intended, '/admin') && !str_starts_with($intended, '/admin/login')) {
                    $this->redirect($intended);
                }

                $this->redirect('/admin');
            }

            $this->setFlash('Thông tin đăng nhập Quản trị không chính xác.', 'error');
        }

        $this->viewStandalone('auth/admin_login', [
            'title' => 'Cổng đăng nhập Quản trị & Nhân viên – TiKaTravel',
        ]);
    }

    public function register(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirect('/tours');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $pass = $_POST['password'] ?? '';
            $confirm = $_POST['password_confirm'] ?? '';

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->setFlash('Vui lòng nhập họ tên và địa chỉ email hợp lệ.', 'error');
            } elseif (strlen($pass) < 8) {
                $this->setFlash('Mật khẩu phải có ít nhất 8 ký tự.', 'error');
            } elseif ($pass !== $confirm) {
                $this->setFlash('Mật khẩu xác nhận không khớp.', 'error');
            } elseif ($this->model('User')->findByEmail($email)) {
                $this->setFlash('Email này đã được sử dụng. Vui lòng chọn email khác.', 'error');
            } else {
                $this->model('User')->create($name, $email, $pass, $phone, $address);
                $this->setFlash('Đăng ký tài khoản thành công! Vui lòng đăng nhập.', 'success');
                $this->redirect('/auth/login');
            }
        }

        $this->view('auth/register', ['title' => 'Đăng ký tài khoản – TiKaTravel']);
    }

    public function logout(): void
    {
        $wasInternal = in_array($_SESSION['user']['role'] ?? '', ['admin', 'staff'], true);
        $_SESSION = [];
        session_destroy();
        header('Location: ' . BASE_URL . ($wasInternal ? '/admin/login' : '/'));
        exit;
    }

    public function adminLogout(): void
    {
        $_SESSION = [];
        session_destroy();
        session_start();
        $this->setFlash('Bạn đã đăng xuất khỏi Cổng Quản trị.', 'info');
        $this->redirect('/admin/login');
    }
}
