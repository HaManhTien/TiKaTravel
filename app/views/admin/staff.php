<?php $adminActive = 'staff'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">CHỈ QUẢN TRỊ VIÊN · QUẢN LÝ NHÂN SỰ</div>
                <h1>Quản lý nhân viên (<?= count($staffList) ?>)</h1>
                <p>Tạo tài khoản nhân viên điều hành/CSKH, phân bổ bộ phận, đặt lại mật khẩu, khóa/mở khóa và theo dõi hiệu suất xử lý công việc.</p>
            </div>
            <?php if ($editStaff): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/staff">+ Thêm nhân viên mới</a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= BASE_URL ?>/admin/staff/save" class="form-card admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)($editStaff['id'] ?? 0) ?>">
            <h2 style="margin-top:0"><?= $editStaff ? 'Cập nhật hồ sơ nhân viên: ' . e($editStaff['name']) : 'Thêm tài khoản nhân viên mới' ?></h2>
            <div class="form-grid">
                <div>
                    <label>Họ và tên *</label>
                    <input name="name" value="<?= e($editStaff['name'] ?? '') ?>" required placeholder="VD: Nguyễn Văn B">
                </div>
                <div>
                    <label>Email đăng nhập *</label>
                    <input type="email" name="email" value="<?= e($editStaff['email'] ?? '') ?>" <?= $editStaff ? 'disabled' : 'required' ?> placeholder="ten@tikatravel.vn">
                </div>
                <div>
                    <label>Chức vụ *</label>
                    <?php
                    $curTitle = trim((string)($editStaff['staff_title'] ?? 'Chuyên viên Điều hành Tour'));
                    $titleOpts = staff_title_options();
                    ?>
                    <select name="staff_title" required>
                        <?php if ($curTitle !== '' && !in_array($curTitle, $titleOpts, true)): ?>
                            <option value="<?= e($curTitle) ?>" selected><?= e($curTitle) ?></option>
                        <?php endif; ?>
                        <?php foreach ($titleOpts as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $curTitle === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Phòng ban *</label>
                    <select name="department">
                        <?php foreach (['Phòng Điều hành & CSKH', 'Phòng Kinh doanh Tour', 'Phòng Kế toán & Đối soát', 'Phòng Nội dung & Sản phẩm'] as $dept): ?>
                            <option value="<?= $dept ?>" <?= ($editStaff['department'] ?? 'Phòng Điều hành & CSKH') === $dept ? 'selected' : '' ?>><?= $dept ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Số điện thoại</label>
                    <input name="phone" value="<?= e($editStaff['phone'] ?? '') ?>" placeholder="09xxxxxxxx">
                </div>
                <div>
                    <label>Trạng thái</label>
                    <select name="status">
                        <option value="active" <?= ($editStaff['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang làm việc</option>
                        <option value="locked" <?= ($editStaff['status'] ?? '') === 'locked' ? 'selected' : '' ?>>Tạm khóa tài khoản</option>
                    </select>
                </div>
                <div>
                    <label><?= $editStaff ? 'Đặt lại mật khẩu mới (để trống nếu giữ nguyên)' : 'Mật khẩu khởi tạo (≥ 8 ký tự) *' ?></label>
                    <input type="password" name="password" <?= $editStaff ? '' : 'required minlength="8"' ?> placeholder="••••••••">
                </div>
                <div>
                    <label>Địa chỉ (Tỉnh / Thành phố)</label>
                    <?php
                    $curAddr = trim((string)($editStaff['address'] ?? ''));
                    $provGroups = vietnam_provinces();
                    $allProvs = [];
                    foreach ($provGroups as $grpItems) {
                        foreach ($grpItems as $pv) {
                            $allProvs[] = $pv;
                        }
                    }
                    ?>
                    <select name="address">
                        <option value="">— Chọn Tỉnh / Thành phố —</option>
                        <?php if ($curAddr !== '' && !in_array($curAddr, $allProvs, true)): ?>
                            <option value="<?= e($curAddr) ?>" selected><?= e($curAddr) ?></option>
                        <?php endif; ?>
                        <?php foreach ($provGroups as $groupLabel => $items): ?>
                            <optgroup label="<?= e($groupLabel) ?>">
                                <?php foreach ($items as $prov): ?>
                                    <option value="<?= e($prov) ?>" <?= $curAddr === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button class="btn btn-primary" style="margin-top:14px"><?= $editStaff ? 'Lưu thay đổi nhân viên' : 'Tạo tài khoản nhân viên' ?></button>
        </form>

        <div class="panel">
            <div class="panel-head" style="margin-bottom:14px">
                <h2 style="margin:0">Danh sách nhân viên</h2>
                <form method="get" action="<?= BASE_URL ?>/admin/staff" class="panel-search-form">
                    <input name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên, email, bộ phận...">
                    <button class="btn btn-sm btn-outline"><?= svg_icon('search', 14) ?> Tìm</button>
                </form>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Nhân viên</th><th>Chức vụ &amp; Bộ phận</th><th>Liên hệ</th><th>Hiệu suất xử lý</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staffList as $st): ?>
                            <tr>
                                <td>
                                    <div class="table-user-cell">
                                        <span class="user-avatar table-avatar"><?= e(user_initials($st['name'])) ?></span>
                                        <div>
                                            <b><?= e($st['name']) ?></b>
                                            <div class="muted">Từ <?= format_date($st['created_at']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <b><?= e($st['staff_title'] ?: 'Nhân viên') ?></b>
                                    <div class="muted"><?= e($st['department'] ?: '—') ?></div>
                                </td>
                                <td>
                                    <div><?= e($st['email']) ?></div>
                                    <div class="muted"><?= e($st['phone'] ?: 'Chưa có SĐT') ?></div>
                                </td>
                                <td>
                                    <div><b><?= (int)$st['processed_bookings'] ?></b> đơn đặt tour</div>
                                    <div class="muted"><?= (int)$st['handled_inquiries'] ?> yêu cầu tư vấn</div>
                                </td>
                                <td>
                                    <span class="status <?= $st['status'] === 'active' ? 'status-completed' : 'status-cancelled' ?>">
                                        <?= $st['status'] === 'active' ? 'Đang làm việc' : 'Đã khóa' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/staff?edit_id=<?= (int)$st['id'] ?>">Sửa / Đổi MK</a>
                                        <form method="post" action="<?= BASE_URL ?>/admin/staff/toggle" style="display:inline" onsubmit="return confirm('Đổi trạng thái khóa/mở khóa tài khoản nhân viên này?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                                            <button class="btn btn-sm <?= $st['status'] === 'active' ? 'btn-danger-outline' : 'btn-primary' ?>">
                                                <?= $st['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!$staffList): ?><div class="empty">Chưa có nhân viên nào.</div><?php endif; ?>
            </div>
        </div>
    </div>
</section>
