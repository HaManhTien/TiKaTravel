<?php

class Controller
{
    protected function model(string $name)
    {
        require_once __DIR__ . '/../models/' . $name . '.php';
        return new $name();
    }

    protected function view(string $name, array $data = []): void
    {
        extract($data);
        $viewFile = __DIR__ . '/../views/' . $name . '.php';
        if (!file_exists($viewFile)) {
            http_response_code(404);
            echo 'Không tìm thấy trang.';
            return;
        }
        require __DIR__ . '/../views/layouts/header.php';
        require $viewFile;
        require __DIR__ . '/../views/layouts/footer.php';
    }

    protected function viewStandalone(string $name, array $data = []): void
    {
        extract($data);
        $viewFile = __DIR__ . '/../views/' . $name . '.php';
        if (!file_exists($viewFile)) {
            http_response_code(404);
            echo 'Không tìm thấy trang.';
            return;
        }
        require $viewFile;
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }

    protected function setFlash(string $message, string $type = 'success'): void
    {
        $_SESSION['flash'] = $message;
        $_SESSION['flash_type'] = $type;
    }

    protected function currentRelativePath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $basePath = rtrim((string)(parse_url(BASE_URL, PHP_URL_PATH) ?: ''), '/');
        if ($basePath !== '' && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }
        return ($uri === '' || $uri[0] !== '/') ? '/' . ltrim($uri, '/') : $uri;
    }

    private function refreshAuthenticatedSession(string $loginRedirect): void
    {
        $userModel = $this->model('User');
        $fresh = $userModel->findById((int)$_SESSION['user']['id']);
        if (!$fresh || ($fresh['status'] ?? 'active') !== 'active') {
            $_SESSION = [];
            session_destroy();
            session_start();
            $this->setFlash('Tài khoản của bạn đã bị khóa hoặc không tồn tại.', 'error');
            $this->redirect($loginRedirect);
        }

        $_SESSION['user']['name'] = $fresh['name'];
        $_SESSION['user']['email'] = $fresh['email'];
        $_SESSION['user']['role'] = $fresh['role'];
        $_SESSION['user']['staff_title'] = $fresh['staff_title'] ?? null;
        $_SESSION['user']['department'] = $fresh['department'] ?? null;
    }

    protected function requireLogin(): void
    {
        if (empty($_SESSION['user'])) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['intended_url'] = $this->currentRelativePath();
            }
            $this->setFlash('Vui lòng đăng nhập để sử dụng chức năng này.', 'info');
            $this->redirect('/auth/login');
        }

        $this->refreshAuthenticatedSession('/auth/login');
    }

    protected function requireAdminAreaLogin(): void
    {
        if (empty($_SESSION['user'])) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['admin_intended_url'] = $this->currentRelativePath();
            }
            $this->setFlash('Vui lòng đăng nhập Cổng Quản trị để tiếp tục.', 'info');
            $this->redirect('/admin/login');
        }

        $this->refreshAuthenticatedSession('/admin/login');
    }

    protected function requireBrowseAuth(): void
    {
        if (defined('REQUIRE_LOGIN_FOR_BROWSE') && REQUIRE_LOGIN_FOR_BROWSE) {
            $this->requireLogin();
        }
    }

    protected function requireStaffOrAdmin(): void
    {
        $this->requireAdminAreaLogin();
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, ['staff', 'admin'], true)) {
            $this->renderForbidden('Khu vực này chỉ dành riêng cho Nhân viên và Quản trị viên.');
        }
    }

    protected function requireAdmin(): void
    {
        $this->requireAdminAreaLogin();
        if (($_SESSION['user']['role'] ?? '') !== 'admin') {
            $this->renderForbidden('Chức năng này chỉ dành riêng cho Quản trị viên (Admin). Nhân viên không có quyền truy cập.');
        }
    }

    protected function renderForbidden(string $message): void
    {
        http_response_code(403);
        $this->view('errors/403', [
            'title' => 'Không có quyền truy cập – TiKaTravel',
            'message' => $message,
        ]);
        exit;
    }
}
