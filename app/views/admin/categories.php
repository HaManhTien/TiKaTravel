<?php $adminActive = 'categories'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">QUẢN LÝ DANH MỤC &amp; ĐIỂM ĐẾN</div>
                <h1>Danh mục tour &amp; Điểm đến</h1>
                <p>Thêm, chỉnh sửa và quản lý danh mục loại hình tour cùng các điểm đến du lịch trong và ngoài nước. <?= !is_admin() ? '(Quyền xóa chỉ dành cho Quản trị viên).' : '' ?></p>
            </div>
        </div>

        <div class="panel" style="margin-top:0">
            <div class="panel-head">
                <h2>1. Quản lý Danh mục tour (<?= count($categories) ?>)</h2>
                <?php if ($editCat): ?><a href="<?= BASE_URL ?>/admin/categories">+ Thêm danh mục mới</a><?php endif; ?>
            </div>

            <form method="post" action="<?= BASE_URL ?>/admin/categories/save" class="form-card admin-form" style="margin-top:12px">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editCat['id'] ?? 0) ?>">
                <div class="form-grid">
                    <div>
                        <label>Tên danh mục *</label>
                        <input name="name" value="<?= e($editCat['name'] ?? '') ?>" required placeholder="VD: Biển đảo, Nghỉ dưỡng...">
                    </div>
                    <div>
                        <label>Trạng thái</label>
                        <select name="status">
                            <option value="active" <?= ($editCat['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                            <option value="inactive" <?= ($editCat['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                        </select>
                    </div>
                    <div class="full">
                        <label>Mô tả danh mục</label>
                        <textarea name="description" rows="2" placeholder="Mô tả ngắn gọn về nhóm tour này"><?= e($editCat['description'] ?? '') ?></textarea>
                    </div>
                </div>
                <button class="btn btn-primary" style="margin-top:12px"><?= $editCat ? 'Cập nhật danh mục' : 'Thêm danh mục' ?></button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Tên danh mục</th><th>Mô tả</th><th>Số tour</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td>#<?= (int)$c['id'] ?></td>
                                <td><b><?= e($c['name']) ?></b></td>
                                <td class="wrap-cell"><?= e($c['description'] ?? '') ?></td>
                                <td><?= (int)$c['tour_count'] ?></td>
                                <td><span class="status <?= $c['status'] === 'active' ? 'status-completed' : 'status-cancelled' ?>"><?= $c['status'] === 'active' ? 'Hoạt động' : 'Tạm ngưng' ?></span></td>
                                <td>
                                    <div class="action-group">
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/categories?edit_cat=<?= (int)$c['id'] ?>">Sửa</a>
                                        <?php if (is_admin()): ?>
                                            <form method="post" action="<?= BASE_URL ?>/admin/categories/delete" style="display:inline" onsubmit="return confirm('Xóa danh mục này?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                                <button class="btn btn-sm btn-danger-outline">Xóa</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel" id="destinations">
            <div class="panel-head">
                <h2>2. Quản lý Điểm đến du lịch (<?= count($destinations) ?>)</h2>
                <?php if ($editDest): ?><a href="<?= BASE_URL ?>/admin/categories#destinations">+ Thêm điểm đến mới</a><?php endif; ?>
            </div>

            <form method="post" action="<?= BASE_URL ?>/admin/destinations/save" enctype="multipart/form-data" class="form-card admin-form" style="margin-top:12px">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($editDest['id'] ?? 0) ?>">
                <div class="form-grid">
                    <div>
                        <label>Tên điểm đến *</label>
                        <input name="name" value="<?= e($editDest['name'] ?? '') ?>" required placeholder="VD: Phú Quốc, Kiên Giang">
                    </div>
                    <div>
                        <label>Vùng miền</label>
                        <select name="region">
                            <?php foreach (['Miền Bắc', 'Miền Trung', 'Tây Nguyên', 'Miền Nam', 'Quốc tế'] as $reg): ?>
                                <option value="<?= $reg ?>" <?= ($editDest['region'] ?? 'Miền Nam') === $reg ? 'selected' : '' ?>><?= $reg ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Quốc gia *</label>
                        <?php
                        $curCountry = trim((string)($editDest['country'] ?? 'Việt Nam'));
                        $countryGroups = country_options();
                        $allCountries = [];
                        foreach ($countryGroups as $grpItems) {
                            foreach ($grpItems as $ct) {
                                $allCountries[] = $ct;
                            }
                        }
                        ?>
                        <select name="country" required>
                            <?php if ($curCountry !== '' && !in_array($curCountry, $allCountries, true)): ?>
                                <option value="<?= e($curCountry) ?>" selected><?= e($curCountry) ?></option>
                            <?php endif; ?>
                            <?php foreach ($countryGroups as $grpLabel => $items): ?>
                                <optgroup label="<?= e($grpLabel) ?>">
                                    <?php foreach ($items as $ct): ?>
                                        <option value="<?= e($ct) ?>" <?= $curCountry === $ct ? 'selected' : '' ?>><?= e($ct) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Trạng thái</label>
                        <select name="status">
                            <option value="active" <?= ($editDest['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                            <option value="inactive" <?= ($editDest['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                        </select>
                    </div>
                    <div class="full">
                        <label>Hình ảnh đại diện điểm đến (Tải ảnh từ máy tính hoặc nhập URL)</label>
                        <?php $destImgVal = trim((string)($editDest['image'] ?? '')); ?>
                        <div class="admin-gallery-inputs">
                            <div class="admin-dest-upload-row">
                                <img class="admin-gallery-preview" src="<?= e($destImgVal ?: 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=300') ?>" alt="" data-preview-for="destImgUrl">
                                <label class="admin-upload-btn" title="Chọn ảnh điểm đến từ máy tính (JPG, PNG, WEBP, GIF ≤ 5MB)">
                                    <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" data-gallery-file-input="destImgUrl">
                                    <span class="admin-upload-label">Tải ảnh lên</span>
                                </label>
                                <input id="destImgUrl" name="image" value="<?= e($destImgVal) ?>" placeholder="Hoặc dán URL hình ảnh đại diện (https://...)" data-gallery-url-input="1">
                            </div>
                        </div>
                        <small class="muted" style="display:block;margin-top:6px">Hỗ trợ JPG, PNG, WEBP, GIF (tối đa 5MB). Nếu chọn tải ảnh từ máy, ảnh mới sẽ tự động thay thế URL hiện tại.</small>
                    </div>
                    <div class="full">
                        <label>Giới thiệu điểm đến</label>
                        <textarea name="description" rows="2" placeholder="Đặc trưng khí hậu, cảnh quan, văn hóa..."><?= e($editDest['description'] ?? '') ?></textarea>
                    </div>
                </div>
                <button class="btn btn-primary" style="margin-top:12px"><?= $editDest ? 'Cập nhật điểm đến' : 'Thêm điểm đến' ?></button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Điểm đến</th><th>Vùng miền</th><th>Quốc gia</th><th>Số tour</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($destinations as $d): ?>
                            <tr>
                                <td>#<?= (int)$d['id'] ?></td>
                                <td>
                                    <div class="table-tour-cell">
                                        <?php if (!empty($d['image'])): ?>
                                            <img class="table-thumb" src="<?= e($d['image']) ?>" alt="">
                                        <?php endif; ?>
                                        <b><?= e($d['name']) ?></b>
                                    </div>
                                </td>
                                <td><?= e($d['region']) ?></td>
                                <td><?= e($d['country']) ?></td>
                                <td><?= (int)$d['tour_count'] ?></td>
                                <td><span class="status <?= $d['status'] === 'active' ? 'status-completed' : 'status-cancelled' ?>"><?= $d['status'] === 'active' ? 'Hoạt động' : 'Tạm ngưng' ?></span></td>
                                <td>
                                    <div class="action-group">
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/categories?edit_dest=<?= (int)$d['id'] ?>#destinations">Sửa</a>
                                        <?php if (is_admin()): ?>
                                            <form method="post" action="<?= BASE_URL ?>/admin/destinations/delete" style="display:inline" onsubmit="return confirm('Xóa điểm đến này?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                                <button class="btn btn-sm btn-danger-outline">Xóa</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
