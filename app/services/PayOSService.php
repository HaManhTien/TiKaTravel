<?php

class PayOSService
{
    private string $clientId;
    private string $apiKey;
    private string $checksumKey;
    private string $apiBase;

    public function __construct()
    {
        $this->clientId = defined('PAYOS_CLIENT_ID') ? trim((string)PAYOS_CLIENT_ID) : '';
        $this->apiKey = defined('PAYOS_API_KEY') ? trim((string)PAYOS_API_KEY) : '';
        $this->checksumKey = defined('PAYOS_CHECKSUM_KEY') ? trim((string)PAYOS_CHECKSUM_KEY) : '';
        $this->apiBase = defined('PAYOS_API_BASE') ? rtrim((string)PAYOS_API_BASE, '/') : 'https://api-merchant.payos.vn';
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->apiKey !== '' && $this->checksumKey !== '';
    }

    /**
     * Tạo chữ ký HMAC-SHA256 cho payload tạo link thanh toán payOS v2.
     * Thứ tự alphabet bắt buộc: amount, cancelUrl, description, orderCode, returnUrl.
     */
    public function signPaymentRequest(array $payload): string
    {
        $fields = [
            'amount' => (int)$payload['amount'],
            'cancelUrl' => (string)$payload['cancelUrl'],
            'description' => (string)$payload['description'],
            'orderCode' => (int)$payload['orderCode'],
            'returnUrl' => (string)$payload['returnUrl'],
        ];
        ksort($fields);

        $parts = [];
        foreach ($fields as $key => $val) {
            $parts[] = $key . '=' . $val;
        }
        return hash_hmac('sha256', implode('&', $parts), $this->checksumKey);
    }

    /**
     * Gọi POST /v2/payment-requests tạo link thanh toán payOS.
     */
    public function createPaymentLink(array $params): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Cổng payOS chưa được cấu hình Client ID / API Key / Checksum Key.');
        }

        $orderCode = (int)($params['orderCode'] ?? 0);
        $amount = (int)round((float)($params['amount'] ?? 0));
        if ($orderCode <= 0) {
            throw new RuntimeException('Mã đơn hàng payOS (orderCode) không hợp lệ.');
        }
        if ($amount < 2000) {
            throw new RuntimeException('Số tiền thanh toán qua payOS tối thiểu là 2.000₫.');
        }

        $description = trim((string)($params['description'] ?? ('TIKA ' . $orderCode)));
        $description = preg_replace('/[^A-Za-z0-9 \-]/', '', $description) ?: ('TIKA ' . $orderCode);
        $description = substr($description, 0, 25);

        $returnUrl = (string)($params['returnUrl'] ?? '');
        $cancelUrl = (string)($params['cancelUrl'] ?? '');

        $body = [
            'orderCode' => $orderCode,
            'amount' => $amount,
            'description' => $description,
            'cancelUrl' => $cancelUrl,
            'returnUrl' => $returnUrl,
            'expiredAt' => (int)($params['expiredAt'] ?? (time() + 900)),
        ];

        if (!empty($params['buyerName'])) {
            $body['buyerName'] = mb_substr(trim((string)$params['buyerName']), 0, 100);
        }
        if (!empty($params['buyerEmail']) && filter_var($params['buyerEmail'], FILTER_VALIDATE_EMAIL)) {
            $body['buyerEmail'] = trim((string)$params['buyerEmail']);
        }
        if (!empty($params['buyerPhone'])) {
            $body['buyerPhone'] = mb_substr(trim((string)$params['buyerPhone']), 0, 20);
        }
        if (!empty($params['items']) && is_array($params['items'])) {
            $body['items'] = $params['items'];
        }

        $body['signature'] = $this->signPaymentRequest($body);

        $res = $this->request('POST', '/v2/payment-requests', $body);
        if (($res['code'] ?? '') !== '00' || empty($res['data']['checkoutUrl'])) {
            $msg = (string)($res['desc'] ?? 'Không thể tạo liên kết thanh toán payOS.');
            throw new RuntimeException('Lỗi payOS (' . ($res['code'] ?? 'ERR') . '): ' . $msg);
        }

        return $res['data'];
    }

    /**
     * Gọi GET /v2/payment-requests/{orderCode} để xác minh trạng thái thanh toán thực tế từ payOS.
     */
    public function getPaymentInfo(int|string $orderCodeOrId): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Cổng payOS chưa được cấu hình.');
        }

        $res = $this->request('GET', '/v2/payment-requests/' . rawurlencode((string)$orderCodeOrId));
        if (($res['code'] ?? '') !== '00' || empty($res['data'])) {
            $msg = (string)($res['desc'] ?? 'Không thể tra cứu giao dịch trên payOS.');
            throw new RuntimeException('Lỗi tra cứu payOS (' . ($res['code'] ?? 'ERR') . '): ' . $msg);
        }

        return $res['data'];
    }

    /**
     * Gọi POST /v2/payment-requests/{orderCode}/cancel để hủy link đang chờ (best-effort).
     */
    public function cancelPaymentLink(int|string $orderCodeOrId, string $reason = 'Khách hàng hủy thanh toán'): ?array
    {
        if (!$this->isConfigured()) {
            return null;
        }
        try {
            $res = $this->request('POST', '/v2/payment-requests/' . rawurlencode((string)$orderCodeOrId) . '/cancel', [
                'cancellationReason' => mb_substr($reason, 0, 120),
            ]);
            return $res['data'] ?? null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Xác thực chữ ký HMAC-SHA256 của Webhook gửi từ payOS.
     */
    public function verifyWebhookSignature(array $body): array
    {
        $receivedSignature = (string)($body['signature'] ?? '');
        $data = $body['data'] ?? null;

        if ($receivedSignature === '' || !is_array($data)) {
            throw new RuntimeException('Payload webhook payOS thiếu dữ liệu hoặc chữ ký.');
        }

        ksort($data);
        $pairs = [];
        foreach ($data as $key => $value) {
            if ($value === null || $value === 'null' || $value === 'undefined') {
                $strVal = '';
            } elseif (is_bool($value)) {
                $strVal = $value ? 'true' : 'false';
            } elseif (is_array($value)) {
                $strVal = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $strVal = (string)$value;
            }
            $pairs[] = $key . '=' . $strVal;
        }

        $expected = hash_hmac('sha256', implode('&', $pairs), $this->checksumKey);
        if (!hash_equals($expected, $receivedSignature)) {
            throw new RuntimeException('Chữ ký webhook payOS không hợp lệ.');
        }

        return $data;
    }

    private function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->apiBase . $path;
        $headers = [
            'x-client-id: ' . $this->clientId,
            'x-api-key: ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0 || $raw === false) {
            throw new RuntimeException('Không thể kết nối máy chủ payOS: ' . ($err ?: ('cURL #' . $errno)));
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Phản hồi không hợp lệ từ payOS (HTTP ' . $httpCode . ').');
        }

        return $decoded;
    }
}
