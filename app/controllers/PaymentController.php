<?php

require_once __DIR__ . '/../services/PayOSService.php';

class PaymentController extends Controller
{
    public function checkout(): void
    {
        $this->requireLogin();
        $bookingId = (int)($_GET['booking_id'] ?? 0);
        $booking = $this->model('Booking')->find($bookingId);

        if (!$booking || (int)$booking['user_id'] !== (int)$_SESSION['user']['id']) {
            $this->setFlash('Không tìm thấy đơn đặt tour cần thanh toán.', 'error');
            $this->redirect('/bookings');
        }

        if ($booking['status'] === 'cancelled') {
            $this->setFlash('Đơn đặt tour #' . $bookingId . ' đã bị hủy.', 'error');
            $this->redirect('/bookings');
        }

        if ($booking['payment_status'] === 'paid') {
            $this->redirect('/payments/receipt?booking_id=' . $bookingId);
        }

        $payModel = $this->model('Payment');
        $activePayos = null;
        $cached = $_SESSION['payos_sessions'][$bookingId] ?? null;
        if (is_array($cached) && !empty($cached['tx_code']) && (int)($cached['expired_at'] ?? 0) > time() + 15) {
            $cachedPayment = $payModel->findByTxCode((string)$cached['tx_code']);
            if ($cachedPayment && $cachedPayment['status'] === 'processing') {
                $cached['remaining_seconds'] = max(0, (int)$cached['expired_at'] - time());
                $activePayos = $cached;
            } else {
                unset($_SESSION['payos_sessions'][$bookingId]);
            }
        }

        $this->view('payments/checkout', [
            'title' => 'Thanh toán đơn #' . $bookingId . ' – TiKaTravel',
            'booking' => $booking,
            'payment' => $payModel->findByBooking($bookingId),
            'attempts' => $payModel->allByBooking($bookingId),
            'activePayos' => $activePayos,
        ]);
    }

    public function process(): void
    {
        $this->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/bookings');
        }

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $method = trim($_POST['payment_method'] ?? 'payos');
        $refNote = trim($_POST['reference_note'] ?? '');
        $userId = (int)$_SESSION['user']['id'];

        try {
            $payModel = $this->model('Payment');

            // 1. Cổng thanh toán thật payOS -> tạo mã QR hiển thị ngay tại trang checkout (không nhảy trang khác)
            if ($method === 'payos') {
                $this->createOrReusePayosSession($bookingId, $userId, false);
                $this->setFlash('Đã tạo mã QR payOS ngay bên dưới. Quét mã bằng app ngân hàng để thanh toán tự động!', 'info');
                $this->redirect('/payments/checkout?booking_id=' . $bookingId . '#payosInlineBox');
            }

            // 2. Chuyển khoản ngân hàng (có hỗ trợ đính kèm ảnh chứng từ chuyển khoản) hoặc Tiền mặt
            $proofPath = null;
            if ($method === 'bank' && !empty($_FILES['proof_image']['name']) && ($_FILES['proof_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $proofPath = $this->saveProofImage($_FILES['proof_image'], $bookingId);
            }

            $res = $payModel->processOffline($bookingId, $userId, $method, $refNote, $proofPath);
            if ($res['payment_status'] === 'pending_verification') {
                $this->setFlash('Đã gửi xác nhận chuyển khoản (' . $res['transaction_code'] . '). Nhân viên TiKaTravel sẽ đối soát và xác nhận trong ít phút.', 'info');
            } else {
                $this->setFlash('Đã giữ chỗ thành công! Vui lòng thanh toán tiền mặt tại văn phòng TiKaTravel trước ngày khởi hành ít nhất 48 giờ.', 'info');
            }
            $this->redirect('/payments/receipt?booking_id=' . $bookingId);
        } catch (Throwable $e) {
            $this->setFlash($e->getMessage(), 'error');
            $this->redirect('/payments/checkout?booking_id=' . $bookingId);
        }
    }

    /**
     * AJAX: Tạo mã QR payOS ngay tại trang checkout (không chuyển hướng sang pay.payos.vn).
     */
    public function payosCreate(): void
    {
        if (empty($_SESSION['user'])) {
            $this->json(['ok' => false, 'message' => 'Vui lòng đăng nhập lại để tiếp tục.'], 401);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
        }

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $forceNew = !empty($_POST['force_new']);
        $userId = (int)$_SESSION['user']['id'];

        try {
            $payload = $this->createOrReusePayosSession($bookingId, $userId, $forceNew);
            $this->json(['ok' => true, 'data' => $payload]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * AJAX polling: Kiểm tra trạng thái giao dịch payOS mỗi vài giây ngay trên trang checkout.
     */
    public function payosStatus(): void
    {
        if (empty($_SESSION['user'])) {
            $this->json(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }

        $txCode = trim($_GET['tx'] ?? '');
        $payModel = $this->model('Payment');
        $payment = $payModel->findByTxCode($txCode);

        if (!$payment || ((int)$payment['user_id'] !== (int)$_SESSION['user']['id'] && !is_staff_or_admin())) {
            $this->json(['ok' => false, 'message' => 'Không tìm thấy giao dịch payOS.'], 404);
        }

        $bookingId = (int)$payment['booking_id'];
        if ($payment['status'] === 'paid') {
            unset($_SESSION['payos_sessions'][$bookingId]);
            $this->json([
                'ok' => true,
                'status' => 'PAID',
                'receipt_url' => BASE_URL . '/payments/receipt?booking_id=' . $bookingId,
            ]);
        }

        $orderCode = $this->extractPayosOrderCode($payment);
        try {
            $info = (new PayOSService())->getPaymentInfo($orderCode);
            $remoteStatus = strtoupper((string)($info['status'] ?? 'PENDING'));
            $amountPaid = (int)($info['amountPaid'] ?? 0);
            $expectedAmount = (int)round((float)$payment['amount']);

            if ($remoteStatus === 'PAID' && $amountPaid >= $expectedAmount) {
                $bankRef = (string)($info['transactions'][0]['reference'] ?? '');
                $payModel->markPayOSPaid($orderCode, $bankRef, 'Thanh toán tự động qua cổng payOS thành công');
                unset($_SESSION['payos_sessions'][$bookingId]);
                $this->setFlash('Thanh toán qua payOS thành công! Đơn đặt tour #' . $bookingId . ' đã được xác nhận.', 'success');
                $this->json([
                    'ok' => true,
                    'status' => 'PAID',
                    'receipt_url' => BASE_URL . '/payments/receipt?booking_id=' . $bookingId,
                ]);
            }

            if (in_array($remoteStatus, ['CANCELLED', 'EXPIRED'], true)) {
                $payModel->markPayOSFailedOrCancelled($orderCode, 'cancelled', 'Trạng thái payOS: ' . $remoteStatus);
                unset($_SESSION['payos_sessions'][$bookingId]);
                $this->json(['ok' => true, 'status' => $remoteStatus]);
            }

            $this->json(['ok' => true, 'status' => $remoteStatus]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 502);
        }
    }

    /**
     * AJAX: Hủy mã QR payOS hiện tại ngay trên trang checkout.
     */
    public function payosCancelAjax(): void
    {
        if (empty($_SESSION['user'])) {
            $this->json(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
        }

        $txCode = trim($_POST['tx'] ?? '');
        $payModel = $this->model('Payment');
        $payment = $payModel->findByTxCode($txCode);
        if (!$payment || (int)$payment['user_id'] !== (int)$_SESSION['user']['id']) {
            $this->json(['ok' => false, 'message' => 'Không tìm thấy giao dịch cần hủy.'], 404);
        }

        $bookingId = (int)$payment['booking_id'];
        $orderCode = $this->extractPayosOrderCode($payment);

        try {
            $payos = new PayOSService();
            $info = $payos->getPaymentInfo($orderCode);
            if (strtoupper((string)($info['status'] ?? '')) === 'PAID') {
                $bankRef = (string)($info['transactions'][0]['reference'] ?? '');
                $payModel->markPayOSPaid($orderCode, $bankRef, 'Thanh toán tự động qua cổng payOS thành công');
                unset($_SESSION['payos_sessions'][$bookingId]);
                $this->json([
                    'ok' => true,
                    'status' => 'PAID',
                    'receipt_url' => BASE_URL . '/payments/receipt?booking_id=' . $bookingId,
                ]);
            }
            $payos->cancelPaymentLink($orderCode, 'Khách hàng chọn hủy mã QR trên trang thanh toán');
        } catch (Throwable $e) {
            // Tiếp tục đánh dấu hủy ở local
        }

        $payModel->markPayOSFailedOrCancelled($orderCode, 'cancelled', 'Khách hàng đã hủy mã QR payOS');
        unset($_SESSION['payos_sessions'][$bookingId]);
        $this->json(['ok' => true, 'status' => 'CANCELLED']);
    }

    /**
     * Tạo mới hoặc tái sử dụng phiên QR payOS đang còn hiệu lực cho đơn hàng.
     */
    private function createOrReusePayosSession(int $bookingId, int $userId, bool $forceNew = false): array
    {
        $payModel = $this->model('Payment');
        $cached = $_SESSION['payos_sessions'][$bookingId] ?? null;

        if (!$forceNew && is_array($cached) && !empty($cached['tx_code']) && (int)($cached['expired_at'] ?? 0) > time() + 30) {
            $existing = $payModel->findByTxCode((string)$cached['tx_code']);
            if ($existing && $existing['status'] === 'processing' && (int)$existing['user_id'] === $userId) {
                $cached['remaining_seconds'] = max(0, (int)$cached['expired_at'] - time());
                return $cached;
            }
        }

        if ($forceNew && is_array($cached) && !empty($cached['order_code'])) {
            (new PayOSService())->cancelPaymentLink((string)$cached['order_code'], 'Khách hàng tạo mã QR mới');
            $payModel->markPayOSFailedOrCancelled((string)$cached['order_code'], 'cancelled', 'Đã hủy để tạo mã QR payOS mới');
            unset($_SESSION['payos_sessions'][$bookingId]);
        }

        $init = $payModel->initiatePayOS($bookingId, $userId);
        $orderCode = (int)$init['order_code'];
        $txCode = $init['transaction_code'];
        $bk = $init['booking'];
        $amountInt = (int)round((float)$bk['total_amount']);
        $expiredAt = time() + 900;

        try {
            $payos = new PayOSService();
            $link = $payos->createPaymentLink([
                'orderCode' => $orderCode,
                'amount' => $amountInt,
                'description' => 'TIKA ' . $bookingId,
                'buyerName' => $bk['contact_name'] ?: $bk['customer_name'],
                'buyerEmail' => $bk['customer_email'] ?? '',
                'buyerPhone' => $bk['contact_phone'] ?: ($bk['customer_phone'] ?? ''),
                'expiredAt' => $expiredAt,
                'items' => [
                    [
                        'name' => mb_substr($bk['tour_name'] . ' (' . (int)$bk['quantity'] . ' khach)', 0, 100),
                        'quantity' => 1,
                        'price' => $amountInt,
                    ],
                ],
                'returnUrl' => BASE_URL . '/payments/payos-return?tx=' . urlencode($txCode),
                'cancelUrl' => BASE_URL . '/payments/payos-cancel?tx=' . urlencode($txCode),
            ]);

            $qrRaw = (string)($link['qrCode'] ?? '');
            $bin = (string)($link['bin'] ?? PAYMENT_BANK_CODE);
            $accNo = (string)($link['accountNumber'] ?? PAYMENT_ACCOUNT_NO);
            $accName = (string)($link['accountName'] ?? PAYMENT_ACCOUNT_NAME);
            $desc = (string)($link['description'] ?? ('TIKA ' . $bookingId));
            $exp = (int)($link['expiredAt'] ?? $expiredAt);

            $qrUrl = $qrRaw !== ''
                ? ('https://api.qrserver.com/v1/create-qr-code/?size=260x260&ecc=M&margin=8&format=svg&data=' . rawurlencode($qrRaw))
                : ('https://img.vietqr.io/image/' . rawurlencode($bin) . '-' . rawurlencode($accNo) . '-qr_only.png?amount=' . $amountInt . '&addInfo=' . urlencode($desc) . '&accountName=' . urlencode($accName));
            $qrFallbackUrl = 'https://img.vietqr.io/image/' . rawurlencode($bin) . '-' . rawurlencode($accNo) . '-qr_only.png?amount=' . $amountInt . '&addInfo=' . urlencode($desc) . '&accountName=' . urlencode($accName);

            $payload = [
                'booking_id' => $bookingId,
                'tx_code' => $txCode,
                'order_code' => $orderCode,
                'amount' => $amountInt,
                'amount_formatted' => money($amountInt),
                'bank_name' => PAYMENT_BANK_NAME,
                'bin' => $bin,
                'account_number' => $accNo,
                'account_name' => $accName,
                'description' => $desc,
                'qr_code' => $qrRaw,
                'qr_url' => $qrUrl,
                'qr_fallback_url' => $qrFallbackUrl,
                'expired_at' => $exp,
                'remaining_seconds' => max(0, $exp - time()),
            ];

            $_SESSION['payos_sessions'][$bookingId] = $payload;
            return $payload;
        } catch (Throwable $payosErr) {
            $payModel->markPayOSFailedOrCancelled((string)$orderCode, 'failed', $payosErr->getMessage());
            throw $payosErr;
        }
    }

    /**
     * Khách hàng quay về từ trang thanh toán payOS (returnUrl) — xác minh trực tiếp qua API payOS.
     */
    public function payosReturn(): void
    {
        $this->requireLogin();
        $txCode = trim($_GET['tx'] ?? '');
        $orderCodeParam = preg_replace('/\D+/', '', (string)($_GET['orderCode'] ?? ''));

        $payModel = $this->model('Payment');
        $payment = $txCode !== '' ? $payModel->findByTxCode($txCode) : $payModel->findByPayosOrderCode($orderCodeParam);

        if (!$payment || ((int)$payment['user_id'] !== (int)$_SESSION['user']['id'] && !is_staff_or_admin())) {
            $this->setFlash('Không tìm thấy giao dịch payOS tương ứng.', 'error');
            $this->redirect('/bookings');
        }

        $bookingId = (int)$payment['booking_id'];
        if ($payment['status'] === 'paid') {
            $this->redirect('/payments/receipt?booking_id=' . $bookingId);
        }

        $orderCode = $this->extractPayosOrderCode($payment, $orderCodeParam);
        try {
            $info = (new PayOSService())->getPaymentInfo($orderCode);
            $remoteStatus = strtoupper((string)($info['status'] ?? ''));
            $amountPaid = (int)($info['amountPaid'] ?? 0);
            $expectedAmount = (int)round((float)$payment['amount']);

            if ($remoteStatus === 'PAID' && $amountPaid >= $expectedAmount) {
                $bankRef = (string)($info['transactions'][0]['reference'] ?? '');
                $done = $payModel->markPayOSPaid($orderCode, $bankRef, 'Thanh toán tự động qua cổng payOS thành công');
                $this->setFlash(
                    'Thanh toán qua payOS thành công! Mã giao dịch ' . ($done['transaction_code'] ?? $payment['transaction_code']) . '. Đơn tour đã được xác nhận.',
                    'success'
                );
                $this->redirect('/payments/receipt?booking_id=' . $bookingId);
            }

            if (in_array($remoteStatus, ['CANCELLED', 'EXPIRED'], true)) {
                $payModel->markPayOSFailedOrCancelled($orderCode, 'cancelled', 'Giao dịch payOS đã ' . ($remoteStatus === 'EXPIRED' ? 'hết hạn' : 'bị hủy'));
                $this->setFlash('Giao dịch payOS #' . $orderCode . ' đã hủy hoặc hết hạn. Bạn có thể tạo lại mã thanh toán mới.', 'warning');
                $this->redirect('/payments/checkout?booking_id=' . $bookingId);
            }

            $this->setFlash('Giao dịch payOS #' . $orderCode . ' đang chờ ngân hàng xác nhận (' . $remoteStatus . '). Nếu bạn vừa chuyển khoản, nhấn "Kiểm tra payOS" sau vài giây.', 'info');
            $this->redirect('/payments/checkout?booking_id=' . $bookingId);
        } catch (Throwable $e) {
            $this->setFlash('Chưa thể xác minh trạng thái từ payOS: ' . $e->getMessage(), 'warning');
            $this->redirect('/payments/checkout?booking_id=' . $bookingId);
        }
    }

    /**
     * Khách hàng bấm Hủy trên trang payOS (cancelUrl).
     */
    public function payosCancel(): void
    {
        $this->requireLogin();
        $txCode = trim($_GET['tx'] ?? '');
        $orderCodeParam = preg_replace('/\D+/', '', (string)($_GET['orderCode'] ?? ''));

        $payModel = $this->model('Payment');
        $payment = $txCode !== '' ? $payModel->findByTxCode($txCode) : $payModel->findByPayosOrderCode($orderCodeParam);

        if (!$payment || ((int)$payment['user_id'] !== (int)$_SESSION['user']['id'] && !is_staff_or_admin())) {
            $this->redirect('/bookings');
        }

        $bookingId = (int)$payment['booking_id'];
        $orderCode = $this->extractPayosOrderCode($payment, $orderCodeParam);

        try {
            $payos = new PayOSService();
            $info = $payos->getPaymentInfo($orderCode);
            $remoteStatus = strtoupper((string)($info['status'] ?? ''));

            // Phòng trường hợp khách đã chuyển tiền kịp trước khi bấm hủy
            if ($remoteStatus === 'PAID') {
                $bankRef = (string)($info['transactions'][0]['reference'] ?? '');
                $payModel->markPayOSPaid($orderCode, $bankRef, 'Thanh toán tự động qua cổng payOS thành công');
                $this->setFlash('Giao dịch payOS đã thanh toán thành công! Đơn tour đã được xác nhận.', 'success');
                $this->redirect('/payments/receipt?booking_id=' . $bookingId);
            }

            if ($remoteStatus === 'PENDING') {
                $payos->cancelPaymentLink($orderCode, 'Khách hàng chọn hủy trên trang thanh toán');
            }
        } catch (Throwable $e) {
            // Bỏ qua lỗi gọi cancel để vẫn cập nhật trạng thái local gọn gàng
        }

        $payModel->markPayOSFailedOrCancelled($orderCode, 'cancelled', 'Khách hàng đã hủy thanh toán tại cổng payOS');
        $this->setFlash('Bạn đã hủy phiên thanh toán payOS. Bạn có thể thanh toán lại hoặc chọn phương thức khác.', 'warning');
        $this->redirect('/payments/checkout?booking_id=' . $bookingId);
    }

    /**
     * Đồng bộ / kiểm tra lại trạng thái giao dịch payOS (cho cả Khách hàng, Nhân viên & Admin).
     */
    public function payosCheck(): void
    {
        $this->requireLogin();
        $txCode = trim($_GET['tx'] ?? '');
        $returnTarget = trim($_GET['return'] ?? 'checkout');

        $payModel = $this->model('Payment');
        $payment = $payModel->findByTxCode($txCode);

        if (!$payment || ((int)$payment['user_id'] !== (int)$_SESSION['user']['id'] && !is_staff_or_admin())) {
            $this->setFlash('Không tìm thấy giao dịch payOS cần kiểm tra.', 'error');
            $this->redirect($returnTarget === 'admin' ? '/admin/payments' : '/bookings');
        }

        $bookingId = (int)$payment['booking_id'];
        $orderCode = $this->extractPayosOrderCode($payment);
        $fallbackUrl = ($returnTarget === 'admin' && is_staff_or_admin())
            ? '/admin/payments'
            : ('/payments/checkout?booking_id=' . $bookingId);

        try {
            $info = (new PayOSService())->getPaymentInfo($orderCode);
            $remoteStatus = strtoupper((string)($info['status'] ?? ''));
            $amountPaid = (int)($info['amountPaid'] ?? 0);
            $expectedAmount = (int)round((float)$payment['amount']);

            if ($remoteStatus === 'PAID' && $amountPaid >= $expectedAmount) {
                $bankRef = (string)($info['transactions'][0]['reference'] ?? '');
                $payModel->markPayOSPaid($orderCode, $bankRef, 'Đồng bộ thành công từ hệ thống payOS');
                $this->setFlash('Đã xác nhận thanh toán thành công từ payOS cho đơn #' . $bookingId . '!', 'success');
                $this->redirect($returnTarget === 'admin' && is_staff_or_admin() ? '/admin/payments' : ('/payments/receipt?booking_id=' . $bookingId));
            }

            if (in_array($remoteStatus, ['CANCELLED', 'EXPIRED'], true)) {
                $payModel->markPayOSFailedOrCancelled($orderCode, 'cancelled', 'Trạng thái payOS: ' . $remoteStatus);
                $this->setFlash('Giao dịch payOS #' . $orderCode . ' có trạng thái ' . $remoteStatus . '.', 'warning');
                $this->redirect($fallbackUrl);
            }

            $this->setFlash('Giao dịch payOS #' . $orderCode . ' vẫn đang chờ chuyển khoản (' . $remoteStatus . ').', 'info');
            $this->redirect($fallbackUrl);
        } catch (Throwable $e) {
            $this->setFlash('Lỗi kiểm tra trạng thái payOS: ' . $e->getMessage(), 'error');
            $this->redirect($fallbackUrl);
        }
    }

    /**
     * Webhook server-to-server nhận thông báo thanh toán tự động từ máy chủ payOS.
     * Endpoint: POST /payments/payos-webhook (được miễn CSRF và xác thực bằng HMAC-SHA256).
     */
    public function payosWebhook(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        $raw = file_get_contents('php://input') ?: '';
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
            exit;
        }

        // Hỗ trợ kiểm tra kết nối webhook từ trang quản trị my.payos.vn
        $rawOrderCode = (string)($body['data']['orderCode'] ?? '');
        if ($rawOrderCode === '123' || ($body['data']['description'] ?? '') === 'Ma giao dich thu nghiem') {
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'Webhook verified']);
            exit;
        }

        try {
            $data = (new PayOSService())->verifyWebhookSignature($body);
            $isSuccess = (($body['code'] ?? '') === '00')
                && (($body['success'] ?? true) === true)
                && (($data['code'] ?? '00') === '00');

            $orderCode = (string)($data['orderCode'] ?? '');
            if ($isSuccess && $orderCode !== '') {
                $bankRef = (string)($data['reference'] ?? '');
                $this->model('Payment')->markPayOSPaid(
                    $orderCode,
                    $bankRef,
                    'Đã tự động xác nhận qua Webhook payOS'
                );
            }

            http_response_code(200);
            echo json_encode(['success' => true]);
            exit;
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    public function receipt(): void
    {
        $this->requireLogin();
        $bookingId = (int)($_GET['booking_id'] ?? 0);
        $booking = $this->model('Booking')->find($bookingId);

        if (!$booking || ((int)$booking['user_id'] !== (int)$_SESSION['user']['id'] && !is_staff_or_admin())) {
            $this->setFlash('Không tìm thấy biên lai thanh toán.', 'error');
            $this->redirect('/bookings');
        }

        $payModel = $this->model('Payment');

        $this->view('payments/receipt', [
            'title' => 'Biên lai & Vé điện tử #' . $bookingId . ' – TiKaTravel',
            'booking' => $booking,
            'payment' => $payModel->findByBooking($bookingId),
            'attempts' => $payModel->allByBooking($bookingId),
        ]);
    }

    private function extractPayosOrderCode(array $payment, string $fallback = ''): string
    {
        $tx = (string)($payment['transaction_code'] ?? '');
        if (str_starts_with($tx, 'PAYOS')) {
            return substr($tx, 5);
        }
        $ref = preg_replace('/\D+/', '', (string)($payment['gateway_ref'] ?? ''));
        return $ref !== '' ? $ref : $fallback;
    }

    private function saveProofImage(array $file, int $bookingId): string
    {
        if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
            throw new RuntimeException('Ảnh biên lai chuyển khoản tối đa 3MB.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            throw new RuntimeException('Chỉ hỗ trợ ảnh biên lai định dạng JPG, PNG hoặc WEBP.');
        }

        $dir = __DIR__ . '/../../public/uploads/proofs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $filename = 'proof_' . $bookingId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $extMap[$mime];
        $dest = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new RuntimeException('Không thể lưu ảnh biên lai. Vui lòng thử lại.');
        }
        return 'uploads/proofs/' . $filename;
    }
}
