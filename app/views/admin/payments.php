<?php $adminActive = 'payments'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">QUẢN LÝ GIAO DỊCH &amp; ĐỐI SOÁT THANH TOÁN</div>
                <h1>Giao dịch thanh toán (<?= count($payments) ?>)</h1>
                <p>Đối soát chuyển khoản ngân hàng kèm ảnh biên lai, kiểm tra giao dịch payOS và xử lý hoàn tiền.</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-top"><span>Tổng đã thu</span><span class="stat-ico stat-ico-green"><?= svg_icon('wallet', 18) ?></span></div>
                <b><?= money($summary['paid_total']) ?></b>
            </div>
            <div class="stat-card">
                <div class="stat-card-top"><span>Chờ duyệt chuyển khoản</span><span class="stat-ico stat-ico-amber"><?= svg_icon('clock', 18) ?></span></div>
                <b><?= (int)$summary['pending_verify_count'] ?> <small class="muted">(<?= money($summary['pending_verify_amount']) ?>)</small></b>
            </div>
            <div class="stat-card">
                <div class="stat-card-top"><span>Đơn chưa thanh toán</span><span class="stat-ico stat-ico-blue"><?= svg_icon('calendar', 18) ?></span></div>
                <b><?= (int)$summary['unpaid_count'] ?> đơn</b>
            </div>
            <div class="stat-card">
                <div class="stat-card-top"><span>Đã hoàn tiền</span><span class="stat-ico"><?= svg_icon('alert', 18) ?></span></div>
                <b><?= money($summary['refunded_total']) ?></b>
            </div>
        </div>

        <div class="quick-filter-pills">
            <a class="qpill <?= $filters['status'] === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/payments">Tất cả</a>
            <a class="qpill <?= $filters['status'] === 'pending_verification' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/payments?status=pending_verification">
                Chờ duyệt CK <b><?= (int)$summary['pending_verify_count'] ?></b>
            </a>
            <a class="qpill <?= $filters['status'] === 'paid' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/payments?status=paid">Đã thanh toán</a>
            <a class="qpill <?= $filters['status'] === 'pending' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/payments?status=pending">Tiền mặt / Chờ TT</a>
            <a class="qpill <?= $filters['status'] === 'failed' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/payments?status=failed">Thất bại</a>
            <a class="qpill <?= $filters['status'] === 'refunded' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/payments?status=refunded">Đã hoàn tiền</a>
        </div>

        <form method="get" action="<?= BASE_URL ?>/admin/payments" class="filter-bar compact-filter">
            <div class="filter-field filter-wide">
                <label>Tìm kiếm</label>
                <input name="q" value="<?= e($filters['q']) ?>" placeholder="Mã giao dịch, mã đơn, tên khách hàng, tên tour...">
            </div>
            <div class="filter-field">
                <label>Phương thức</label>
                <select name="method">
                    <option value="">Tất cả</option>
                    <option value="payos" <?= $filters['method'] === 'payos' ? 'selected' : '' ?>>payOS</option>
                    <option value="vnpay" <?= $filters['method'] === 'vnpay' ? 'selected' : '' ?>>VNPay</option>
                    <option value="momo" <?= $filters['method'] === 'momo' ? 'selected' : '' ?>>MoMo</option>
                    <option value="bank" <?= $filters['method'] === 'bank' ? 'selected' : '' ?>>Chuyển khoản</option>
                    <option value="cash" <?= $filters['method'] === 'cash' ? 'selected' : '' ?>>Tiền mặt</option>
                </select>
            </div>
            <div class="filter-field">
                <label>Trạng thái</label>
                <select name="status">
                    <option value="">Tất cả</option>
                    <option value="pending_verification" <?= $filters['status'] === 'pending_verification' ? 'selected' : '' ?>>Chờ duyệt CK</option>
                    <option value="paid" <?= $filters['status'] === 'paid' ? 'selected' : '' ?>>Đã thanh toán</option>
                    <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Chưa thanh toán</option>
                    <option value="failed" <?= $filters['status'] === 'failed' ? 'selected' : '' ?>>Thất bại</option>
                    <option value="refunded" <?= $filters['status'] === 'refunded' ? 'selected' : '' ?>>Đã hoàn tiền</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary">Lọc</button>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/payments">Đặt lại</a>
            </div>
        </form>

        <div class="panel">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Giao dịch &amp; Đơn</th><th>Khách hàng</th><th>Phương thức &amp; Chứng từ</th><th>Số tiền</th><th>Trạng thái</th><th>Đối soát / Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p):
                            [$pl, $pc] = payment_status_label($p['status']);
                        ?>
                            <tr>
                                <td>
                                    <code><b><?= e($p['transaction_code']) ?></b></code>
                                    <div class="muted">Đơn <a class="text-link" style="font-size:11.5px" href="<?= BASE_URL ?>/bookings/detail?id=<?= (int)$p['booking_id'] ?>">#<?= (int)$p['booking_id'] ?></a> · <?= e($p['tour_name']) ?></div>
                                    <div class="muted"><?= format_date($p['paid_at'] ?: $p['created_at'], 'd/m/Y H:i') ?></div>
                                </td>
                                <td>
                                    <b><?= e($p['customer_name']) ?></b>
                                    <div class="muted"><?= e($p['customer_phone'] ?: $p['customer_email']) ?></div>
                                </td>
                                <td>
                                    <b><?= e(payment_method_label($p['method'])) ?></b>
                                    <?php if (!empty($p['gateway_ref'])): ?>
                                        <div class="muted">Ref: <code><?= e($p['gateway_ref']) ?></code></div>
                                    <?php endif; ?>
                                    <?php if (!empty($p['proof_image'])): ?>
                                        <div style="margin-top:6px">
                                            <a class="proof-thumb-link" href="<?= BASE_URL . '/' . e($p['proof_image']) ?>" target="_blank" rel="noopener">
                                                <img src="<?= BASE_URL . '/' . e($p['proof_image']) ?>" alt="Biên lai CK">
                                                <span>Xem ảnh CK</span>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($p['note'])): ?>
                                        <div class="muted wrap-cell" style="margin-top:3px"><?= e($p['note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-nowrap"><b style="color:var(--teal-dark)"><?= money($p['amount']) ?></b></td>
                                <td>
                                    <span class="status <?= $pc ?>"><?= e($pl) ?></span>
                                    <?php if (!empty($p['verifier_name'])): ?>
                                        <div class="muted" style="margin-top:4px">Duyệt: <?= e($p['verifier_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <?php if ($p['method'] === 'payos' && $p['status'] === 'processing'): ?>
                                            <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/payments/payos-check?tx=<?= urlencode($p['transaction_code']) ?>&return=admin">↻ Đồng bộ payOS</a>
                                        <?php endif; ?>
                                        <?php if (in_array($p['status'], ['pending_verification', 'pending'], true)): ?>
                                            <form method="post" action="<?= BASE_URL ?>/admin/payments/verify" style="display:inline" onsubmit="return confirm('Xác nhận đã nhận đủ <?= money($p['amount']) ?> cho đơn #<?= (int)$p['booking_id'] ?>?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button class="btn btn-sm btn-primary">✓ Duyệt đã thu</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($p['status'] === 'pending_verification'): ?>
                                            <form method="post" action="<?= BASE_URL ?>/admin/payments/verify" style="display:inline" onsubmit="return confirm('Từ chối xác nhận chuyển khoản này?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button class="btn btn-sm btn-danger-outline">Từ chối CK</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($p['status'] === 'paid' && is_admin()): ?>
                                            <form method="post" action="<?= BASE_URL ?>/admin/payments/verify" style="display:inline" onsubmit="return confirm('Xác nhận hoàn tiền giao dịch <?= e($p['transaction_code']) ?> và hủy đơn #<?= (int)$p['booking_id'] ?>?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                                                <input type="hidden" name="action" value="refund">
                                                <button class="btn btn-sm btn-danger-outline">Hoàn tiền</button>
                                            </form>
                                        <?php endif; ?>
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/payments/receipt?booking_id=<?= (int)$p['booking_id'] ?>">Biên lai</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!$payments): ?>
                    <div class="empty">Không có giao dịch thanh toán nào phù hợp bộ lọc.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
