<?php $adminActive = 'customers'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">QUẢN LÝ KHÁCH HÀNG</div>
                <h1>Quản lý khách hàng (<?= count($customers) ?>)</h1>
                <p>Tra cứu hồ sơ, lịch sử đặt tour, hỗ trợ cập nhật thông tin liên hệ. <?= !is_admin() ? '(Quyền khóa/mở khóa tài khoản chỉ dành cho Quản trị viên).' : '' ?></p>
            </div>
        </div>

        <form method="get" action="<?= BASE_URL ?>/admin/customers" class="filter-bar compact-filter compact-filter-3">
            <div class="filter-field filter-wide">
                <label>Tìm khách hàng</label>
                <input name="q" value="<?= e($q) ?>" placeholder="Họ tên, email, số điện thoại...">
            </div>
            <div class="filter-field">
                <label>Trạng thái</label>
                <select name="status">
                    <option value="">Tất cả</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="locked" <?= $status === 'locked' ? 'selected' : '' ?>>Đang khóa</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary">Tìm kiếm</button>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/customers">Đặt lại</a>
            </div>
        </form>

        <?php if ($editCustomer): ?>
        <div class="panel">
            <div class="panel-head">
                <h2 style="margin:0">Hồ sơ khách hàng: <?= e($editCustomer['name']) ?></h2>
                <a href="<?= BASE_URL ?>/admin/customers">Đóng chi tiết</a>
            </div>
            <form method="post" action="<?= BASE_URL ?>/admin/customers/save" class="form-card admin-form" style="margin-top:12px">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$editCustomer['id'] ?>">
                <div class="form-grid">
                    <div>
                        <label>Họ và tên *</label>
                        <input name="name" value="<?= e($editCustomer['name']) ?>" required>
                    </div>
                    <div>
                        <label>Email</label>
                        <input value="<?= e($editCustomer['email']) ?>" disabled>
                    </div>
                    <div>
                        <label>Số điện thoại</label>
                        <input name="phone" value="<?= e($editCustomer['phone'] ?? '') ?>">
                    </div>
                    <?php if (is_admin()): ?>
                        <div>
                            <label>Trạng thái tài khoản</label>
                            <select name="status">
                                <option value="active" <?= $editCustomer['status'] === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                <option value="locked" <?= $editCustomer['status'] === 'locked' ? 'selected' : '' ?>>Khóa tài khoản</option>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="full">
                        <label>Địa chỉ</label>
                        <input name="address" value="<?= e($editCustomer['address'] ?? '') ?>">
                    </div>
                </div>
                <button class="btn btn-primary" style="margin-top:12px">Cập nhật hồ sơ khách hàng</button>
            </form>

            <h3>Lịch sử đặt tour của khách (<?= count($customerBookings) ?> đơn)</h3>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Mã</th><th>Tour</th><th>Ngày đi</th><th>Khách</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                        <?php foreach ($customerBookings as $cb):
                            [$bl, $bc] = booking_status_label($cb['status']);
                        ?>
                            <tr>
                                <td>#<?= (int)$cb['id'] ?></td>
                                <td><?= e($cb['tour_name']) ?></td>
                                <td><?= format_date($cb['departure_date']) ?></td>
                                <td><?= (int)$cb['quantity'] ?></td>
                                <td><b><?= money($cb['total_amount']) ?></b></td>
                                <td><span class="status <?= $bc ?>"><?= e($bl) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!$customerBookings): ?><div class="empty">Khách hàng chưa có đơn đặt tour nào.</div><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="panel">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Khách hàng</th><th>Liên hệ</th><th>Số đơn</th><th>Tổng chi tiêu</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $u): ?>
                            <tr>
                                <td class="cell-nowrap">#<?= (int)$u['id'] ?></td>
                                <td>
                                    <div class="table-user-cell">
                                        <span class="user-avatar table-avatar"><?= e(user_initials($u['name'])) ?></span>
                                        <div>
                                            <b><?= e($u['name']) ?></b>
                                            <div class="muted">Tham gia: <?= format_date($u['created_at']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><?= e($u['email']) ?></div>
                                    <div class="muted"><?= e($u['phone'] ?: 'Chưa có SĐT') ?> · <?= e($u['address'] ?: 'Chưa có địa chỉ') ?></div>
                                </td>
                                <td class="cell-nowrap"><?= (int)$u['total_bookings'] ?></td>
                                <td class="cell-nowrap"><b style="color:var(--teal-dark)"><?= money($u['total_spent']) ?></b></td>
                                <td>
                                    <span class="status <?= $u['status'] === 'active' ? 'status-completed' : 'status-cancelled' ?>">
                                        <?= $u['status'] === 'active' ? 'Hoạt động' : 'Đã khóa' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/customers?edit_id=<?= (int)$u['id'] ?>">Chi tiết / Sửa</a>
                                        <?php if (is_admin()): ?>
                                            <form method="post" action="<?= BASE_URL ?>/admin/customers/toggle" style="display:inline" onsubmit="return confirm('Đổi trạng thái khóa/mở khóa tài khoản khách hàng này?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                <button class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-danger-outline' : 'btn-primary' ?>">
                                                    <?= $u['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!$customers): ?><div class="empty">Không tìm thấy khách hàng nào.</div><?php endif; ?>
            </div>
        </div>
    </div>
</section>
