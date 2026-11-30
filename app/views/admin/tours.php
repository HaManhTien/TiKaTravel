<?php $adminActive = 'tours'; ?>
<section class="admin-shell container">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="admin-heading">
            <div>
                <div class="eyebrow">QUẢN LÝ TOUR &amp; LỊCH TRÌNH</div>
                <h1>Quản lý tour &amp; lịch trình (<?= count($tours) ?>)</h1>
                <p>Thêm mới, chỉnh sửa thông tin tour, nơi khởi hành, phương tiện và soạn lịch trình chi tiết từng ngày.</p>
            </div>
            <?php if ($editTour): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/tours">+ Thêm tour mới</a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= BASE_URL ?>/admin/tours/save" enctype="multipart/form-data" class="form-card admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)($editTour['id'] ?? 0) ?>">
            <h2 style="margin-top:0"><?= $editTour ? 'Chỉnh sửa tour #' . (int)$editTour['id'] : 'Thêm tour mới' ?></h2>
            <div class="form-grid">
                <div>
                    <label>Tên tour *</label>
                    <input name="name" value="<?= e($editTour['name'] ?? '') ?>" required placeholder="VD: Thiên đường biển đảo Phú Quốc 4N3Đ">
                </div>
                <div>
                    <label>Danh mục</label>
                    <select name="category_id">
                        <option value="">— Chọn danh mục —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (int)($editTour['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Điểm đến *</label>
                    <select name="destination_id">
                        <option value="">— Chọn từ danh sách điểm đến —</option>
                        <?php foreach ($destinations as $d): ?>
                            <option value="<?= (int)$d['id'] ?>" <?= (int)($editTour['destination_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>>
                                <?= e($d['name']) ?> (<?= e($d['region']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Tên điểm đến hiển thị (nếu tự nhập)</label>
                    <input name="destination" value="<?= e($editTour['destination'] ?? '') ?>" placeholder="VD: Phú Quốc, Kiên Giang">
                </div>
                <div>
                    <label>Nơi khởi hành *</label>
                    <?php
                    $curDepLoc = trim((string)($editTour['departure_location'] ?? 'TP. Hồ Chí Minh'));
                    $depOpts = departure_location_options();
                    ?>
                    <select name="departure_location" required>
                        <?php if ($curDepLoc !== '' && !in_array($curDepLoc, $depOpts, true)): ?>
                            <option value="<?= e($curDepLoc) ?>" selected><?= e($curDepLoc) ?></option>
                        <?php endif; ?>
                        <?php foreach ($depOpts as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $curDepLoc === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Phương tiện di chuyển *</label>
                    <?php
                    $curTransport = trim((string)($editTour['transport'] ?? 'Máy bay & Xe du lịch'));
                    $transOpts = transport_options();
                    ?>
                    <select name="transport" required>
                        <?php if ($curTransport !== '' && !in_array($curTransport, $transOpts, true)): ?>
                            <option value="<?= e($curTransport) ?>" selected><?= e($curTransport) ?></option>
                        <?php endif; ?>
                        <?php foreach ($transOpts as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= $curTransport === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Số ngày *</label>
                    <input type="number" id="tourDaysInput" name="days" value="<?= (int)($editTour['days'] ?? 3) ?>" min="1" max="30" required>
                </div>
                <div>
                    <label>Giá người lớn (VNĐ) *</label>
                    <input type="number" name="price" value="<?= (float)($editTour['price'] ?? 2990000) ?>" min="0" step="10000" required>
                </div>
                <div>
                    <label>Sức chứa tối đa / đợt *</label>
                    <input type="number" name="capacity" value="<?= (int)($editTour['capacity'] ?? 24) ?>" min="1" required>
                </div>
                <div>
                    <label>Trạng thái &amp; Hiển thị</label>
                    <div style="display:flex;gap:12px;align-items:center">
                        <select name="status" style="flex:1">
                            <option value="active" <?= ($editTour['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang mở bán</option>
                            <option value="inactive" <?= ($editTour['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                        </select>
                        <label style="display:inline-flex;align-items:center;gap:6px;margin:0;white-space:nowrap;cursor:pointer">
                            <input type="checkbox" name="is_featured" value="1" style="width:auto" <?= !empty($editTour['is_featured']) ? 'checked' : '' ?>>
                            Tour nổi bật
                        </label>
                    </div>
                </div>
                <div class="full">
                    <label>Bộ 5 hình ảnh mô tả tour (Ảnh #1 là ảnh đại diện chính · Tải ảnh từ máy tính hoặc nhập URL)</label>
                    <input type="hidden" name="image" value="<?= e($editTour['image'] ?? '') ?>">
                    <div class="admin-gallery-inputs">
                        <?php
                        $gRows = $editImages ?? [];
                        for ($gi = 0; $gi < 5; $gi++):
                            $gUrl = $gRows[$gi]['image_url'] ?? ($gi === 0 ? ($editTour['image'] ?? '') : '');
                            $gCap = $gRows[$gi]['caption'] ?? '';
                        ?>
                            <div class="admin-gallery-row">
                                <span class="admin-gallery-num">#<?= $gi + 1 ?></span>
                                <img class="admin-gallery-preview" src="<?= e($gUrl ?: 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=300') ?>" alt="" data-preview-for="galUrl<?= $gi ?>">
                                <label class="admin-upload-btn" title="Chọn ảnh từ máy tính (JPG, PNG, WEBP, GIF ≤ 5MB)">
                                    <input type="file" name="gallery_files[<?= $gi ?>]" accept="image/jpeg,image/png,image/webp,image/gif" data-gallery-file-input="galUrl<?= $gi ?>">
                                    <span class="admin-upload-label">Tải ảnh #<?= $gi + 1 ?></span>
                                </label>
                                <input id="galUrl<?= $gi ?>" name="gallery_urls[]" value="<?= e($gUrl) ?>" placeholder="<?= $gi === 0 ? 'Hoặc dán URL ảnh chính #1 (https://...)' : 'Hoặc dán URL ảnh #' . ($gi + 1) . ' (tùy chọn)' ?>" data-gallery-url-input="1">
                                <input name="gallery_captions[]" value="<?= e($gCap) ?>" placeholder="Chú thích ảnh #<?= $gi + 1 ?> (tùy chọn)">
                            </div>
                        <?php endfor; ?>
                    </div>
                    <small class="muted" style="display:block;margin-top:6px">Hỗ trợ tải file JPG, PNG, WEBP, GIF (tối đa 5MB/ảnh). Nếu chọn tải ảnh từ máy, ảnh vừa tải sẽ tự động thay thế URL tương ứng.</small>
                </div>
                <div class="full">
                    <label>Mô tả tour *</label>
                    <textarea name="description" rows="3" required><?= e($editTour['description'] ?? '') ?></textarea>
                </div>
                <div class="full">
                    <?php
                    $defaultDays = max(1, (int)($editTour['days'] ?? 3));
                    $itinRows = !empty($editItineraries) ? array_values($editItineraries) : [];
                    if (!$itinRows) {
                        for ($di = 1; $di <= min($defaultDays, 10); $di++) {
                            $itinRows[] = [
                                'day_number' => $di,
                                'title' => '',
                                'meals' => $di === 1 ? 'Trưa, Tối' : ($di === $defaultDays ? 'Sáng, Trưa' : 'Sáng, Trưa, Tối'),
                                'accommodation' => $di === $defaultDays ? 'Về lại điểm đón' : '',
                                'description' => '',
                            ];
                        }
                    }
                    ?>
                    <input type="hidden" name="has_itinerary_editor" value="1">
                    <div class="admin-itin-wrap" id="tourItineraryEditor">
                        <div class="admin-itin-head">
                            <div>
                                <label style="margin:0">Lịch trình chi tiết theo từng ngày</label>
                                <small class="muted" style="display:block;margin-top:2px">Nhập lịch trình từng ngày ngay khi tạo/sửa tour (những ngày để trống tiêu đề và nội dung sẽ tự động bỏ qua).</small>
                            </div>
                            <div class="admin-itin-actions">
                                <button type="button" class="btn btn-sm btn-outline" id="btnSyncItinDays">↻ Tạo theo số ngày</button>
                                <button type="button" class="btn btn-sm btn-primary" id="btnAddItinDay">+ Thêm ngày</button>
                            </div>
                        </div>

                        <datalist id="tikaMealOptions">
                            <option value="Sáng, Trưa, Tối">
                            <option value="Trưa, Tối">
                            <option value="Sáng, Trưa">
                            <option value="Sáng">
                            <option value="Tự túc">
                        </datalist>

                        <div class="admin-itin-list" id="tourItineraryList">
                            <?php foreach ($itinRows as $idx => $it): ?>
                                <div class="admin-itin-card" data-itin-card>
                                    <div class="admin-itin-card-head">
                                        <span class="admin-itin-badge" data-itin-badge>Ngày <?= (int)($it['day_number'] ?? ($idx + 1)) ?></span>
                                        <input type="hidden" name="itinerary_days[]" value="<?= (int)($it['day_number'] ?? ($idx + 1)) ?>" data-itin-day-input>
                                        <button type="button" class="admin-itin-remove" data-itin-remove title="Xóa ngày này">× Xóa ngày</button>
                                    </div>
                                    <div class="admin-itin-grid">
                                        <div class="admin-itin-title-col">
                                            <input name="itinerary_titles[]" value="<?= e($it['title'] ?? '') ?>" placeholder="Tiêu đề ngày (VD: Đón sân bay – Tham quan điểm nổi bật)">
                                        </div>
                                        <div>
                                            <input name="itinerary_meals[]" list="tikaMealOptions" value="<?= e($it['meals'] ?? '') ?>" placeholder="Bữa ăn (VD: Sáng, Trưa, Tối)">
                                        </div>
                                        <div>
                                            <input name="itinerary_accommodations[]" value="<?= e($it['accommodation'] ?? '') ?>" placeholder="Lưu trú (VD: Khách sạn 4* trung tâm)">
                                        </div>
                                        <div class="admin-itin-desc-col">
                                            <textarea name="itinerary_descriptions[]" rows="2" placeholder="Mô tả chi tiết các hoạt động sáng, trưa, chiều, tối của ngày này..."><?= e($it['description'] ?? '') ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div style="margin-top:14px;display:flex;gap:10px">
                <button class="btn btn-primary"><?= $editTour ? 'Lưu thay đổi tour' : 'Thêm tour mới' ?></button>
                <?php if ($editTour): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/tours/departures?tour_id=<?= (int)$editTour['id'] ?>">Đợt khởi hành →</a>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/tours/itinerary?tour_id=<?= (int)$editTour['id'] ?>">Lịch trình ngày →</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="panel">
            <div class="panel-head" style="margin-bottom:14px">
                <h2 style="margin:0">Danh sách tour (<?= count($tours) ?>)</h2>
                <form method="get" action="<?= BASE_URL ?>/admin/tours" class="panel-search-form">
                    <input name="q" value="<?= e($q) ?>" placeholder="Tìm tour, điểm đến...">
                    <button class="btn btn-sm btn-outline"><?= svg_icon('search', 14) ?> Tìm</button>
                </form>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Tên tour &amp; Thông tin</th><th>Danh mục</th><th>Giá</th><th>Lịch trình</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tours as $t): ?>
                            <tr>
                                <td class="cell-nowrap">#<?= (int)$t['id'] ?></td>
                                <td>
                                    <div class="table-tour-cell">
                                        <img class="table-thumb" src="<?= e($t['image']) ?>" alt="">
                                        <div>
                                            <b><?= e($t['name']) ?></b>
                                            <?php if (!empty($t['is_featured'])): ?><span class="tag" style="margin-left:5px">Nổi bật</span><?php endif; ?>
                                            <div class="muted"><?= e($t['destination']) ?> · Khởi hành: <?= e($t['departure_location'] ?? 'TP.HCM') ?> · <?= (int)$t['days'] ?>N · <?= (int)$t['capacity'] ?> chỗ · <?= (int)($t['image_count'] ?? 0) ?> ảnh</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="cell-nowrap"><?= e($t['category_name'] ?? '—') ?></td>
                                <td class="cell-nowrap"><b style="color:var(--teal-dark)"><?= money($t['price']) ?></b></td>
                                <td>
                                    <div class="action-group">
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/tours/departures?tour_id=<?= (int)$t['id'] ?>">
                                            Đợt đi (<?= (int)($t['departure_count'] ?? 0) ?>)
                                        </a>
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/tours/itinerary?tour_id=<?= (int)$t['id'] ?>">
                                            Lịch trình (<?= (int)$t['itinerary_count'] ?>/<?= (int)$t['days'] ?>N)
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <span class="status <?= $t['status'] === 'active' ? 'status-completed' : 'status-cancelled' ?>">
                                        <?= $t['status'] === 'active' ? 'Đang bán' : 'Tạm ngưng' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/tours?edit_id=<?= (int)$t['id'] ?>">Sửa</a>
                                        <form method="post" action="<?= BASE_URL ?>/admin/tours/toggle" style="display:inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                            <button class="btn btn-sm btn-outline"><?= $t['status'] === 'active' ? 'Ẩn' : 'Mở' ?></button>
                                        </form>
                                        <?php if (is_admin()): ?>
                                            <form method="post" action="<?= BASE_URL ?>/admin/tours/delete" style="display:inline" onsubmit="return confirm('Xóa tour này? (Nếu đã có đơn đặt, tour sẽ chuyển sang tạm ngưng)')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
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
