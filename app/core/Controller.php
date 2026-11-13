<?php
class Controller {
    protected function model(string $name) {
        require_once __DIR__ . '/../models/' . $name . '.php';
        return new $name();
    }
    protected function view(string $name, array $data = []): void {
        extract($data);
        $viewFile = __DIR__ . '/../views/' . $name . '.php';
        if (!file_exists($viewFile)) { http_response_code(404); echo 'Không tìm thấy trang.'; return; }
        require __DIR__ . '/../views/layouts/header.php';
        require $viewFile;
        require __DIR__ . '/../views/layouts/footer.php';
    }
    protected function redirect(string $path): void {
        header('Location: ' . BASE_URL . $path); exit;
    }
    protected function requireLogin(): void {
        if (empty($_SESSION['user'])) { $_SESSION['flash'] = 'Vui lòng đăng nhập để tiếp tục.'; $this->redirect('/auth/login'); }
    }
    protected function requireAdmin(): void {
        $this->requireLogin();
        if (($_SESSION['user']['role'] ?? '') !== 'admin') { http_response_code(403); exit('Bạn không có quyền truy cập.'); }
    }
}
