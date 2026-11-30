document.addEventListener('DOMContentLoaded', () => {
    const baseUrl = (document.querySelector('meta[name="base-url"]')?.content || '').replace(/\/$/, '');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    // =========================================================================
    // 0A. HIỆU ỨNG TẢI TRANG, THANH TIẾN TRÌNH & SCROLL REVEAL MƯỢT MÀ
    // =========================================================================
    const pageLoader = document.getElementById('tikaPageLoader');
    const loaderText = document.getElementById('tikaLoaderText');
    const progressBar = document.getElementById('tikaProgressBar');
    let progressTimer = null;
    let overlayDelayTimer = null;
    let currentProgress = 0;

    const setProgress = (pct) => {
        if (!progressBar) return;
        currentProgress = Math.max(0, Math.min(100, pct));
        progressBar.classList.add('is-active');
        progressBar.style.width = `${currentProgress}%`;
    };

    const finishProgress = () => {
        if (!progressBar) return;
        if (progressTimer) {
            clearInterval(progressTimer);
            progressTimer = null;
        }
        setProgress(100);
        setTimeout(() => {
            progressBar.classList.remove('is-active');
            setTimeout(() => {
                if (!progressBar.classList.contains('is-active')) {
                    progressBar.style.width = '0%';
                }
            }, 280);
        }, 180);
    };

    const hidePageLoader = () => {
        if (overlayDelayTimer) {
            clearTimeout(overlayDelayTimer);
            overlayDelayTimer = null;
        }
        document.body.classList.remove('is-page-loading', 'is-page-leaving');
        document.body.classList.add('is-page-ready');
        if (pageLoader) {
            pageLoader.classList.add('is-hidden');
            pageLoader.classList.remove('is-navigating');
        }
        finishProgress();
    };

    const startPageLoader = (message = 'Đang tải trang...', showOverlayImmediately = false) => {
        if (loaderText && message) loaderText.textContent = message;
        if (progressTimer) clearInterval(progressTimer);
        if (overlayDelayTimer) clearTimeout(overlayDelayTimer);

        setProgress(18);
        progressTimer = setInterval(() => {
            if (currentProgress < 84) {
                setProgress(currentProgress + Math.max(2, (86 - currentProgress) * 0.14));
            }
        }, 160);

        document.body.classList.add('is-page-leaving');
        if (pageLoader) {
            const revealOverlay = () => {
                pageLoader.classList.add('is-navigating');
                pageLoader.classList.remove('is-hidden');
            };
            if (showOverlayImmediately) {
                revealOverlay();
            } else {
                // Chỉ bật lớp kính mờ nếu quá trình chuyển trang mất >150ms để tạo cảm giác siêu nhanh
                overlayDelayTimer = setTimeout(revealOverlay, 150);
            }
        }
    };
    window.tikaPageLoading = startPageLoader;

    // Khởi động thanh tiến trình khi trang vừa nạp và mở màn mượt mà
    setProgress(58);
    let loaderHidden = false;
    const releaseInitialLoader = () => {
        if (loaderHidden) return;
        loaderHidden = true;
        hidePageLoader();
    };
    setTimeout(releaseInitialLoader, 240);
    window.addEventListener('load', () => setTimeout(releaseInitialLoader, 60), { once: true });
    // Safety fallback đảm bảo không bao giờ kẹt loader
    setTimeout(releaseInitialLoader, 1300);

    // Khi người dùng bấm nút Back / Forward trình duyệt (bfcache), luôn tắt loader ngay
    window.addEventListener('pageshow', () => {
        loaderHidden = true;
        hidePageLoader();
    });

    // Bắt click các liên kết nội bộ để hiển thị thanh tiến trình & chuyển cảnh mượt
    document.addEventListener('click', (ev) => {
        if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
        const link = ev.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (
            !href
            || href.startsWith('#')
            || href.startsWith('javascript:')
            || href.startsWith('mailto:')
            || href.startsWith('tel:')
            || link.target === '_blank'
            || link.hasAttribute('download')
            || href.includes('/reports/export')
        ) {
            return;
        }
        try {
            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin) return;
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

            let msg = 'Đang tải trang...';
            if (url.pathname.includes('/tour')) msg = 'Đang mở hành trình tour...';
            else if (url.pathname.includes('/payments')) msg = 'Đang chuẩn bị cổng thanh toán...';
            else if (url.pathname.includes('/admin/demand')) msg = 'Đang tải bảng điều khiển AI...';
            else if (url.pathname.includes('/admin/reports')) msg = 'Đang tổng hợp báo cáo kinh doanh...';
            else if (url.pathname.includes('/admin')) msg = 'Đang tải không gian quản trị...';
            else if (url.pathname.includes('/bookings')) msg = 'Đang tải đơn đặt tour...';

            startPageLoader(msg, false);
        } catch (_) {}
    });

    // Hiệu ứng tải cho các biểu mẫu thông thường (bỏ qua form AJAX hoặc form chờ modal xác nhận)
    document.addEventListener('submit', (ev) => {
        if (ev.defaultPrevented) return;
        const form = ev.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.target === '_blank' || form.dataset.noLoader === '1') return;

        const action = (form.getAttribute('action') || window.location.pathname).toLowerCase();
        let msg = 'Đang xử lý yêu cầu...';
        let immediate = true;
        if (action.includes('/demand/run')) msg = 'Hệ thống AI đang phân tích & dự báo nhu cầu...';
        else if (action.includes('/tours/save')) msg = 'Đang lưu thông tin & tải hình ảnh tour...';
        else if (action.includes('/destinations/save')) msg = 'Đang lưu điểm đến & tải hình ảnh...';
        else if (action.includes('/bookings/create')) msg = 'Đang giữ chỗ & khởi tạo đơn đặt tour...';
        else if (action.includes('/login')) msg = 'Đang xác thực tài khoản...';
        else if (action.includes('/register')) msg = 'Đang khởi tạo tài khoản mới...';
        else if ((form.method || 'get').toLowerCase() === 'get') {
            msg = 'Đang tìm kiếm dữ liệu...';
            immediate = false;
        }

        startPageLoader(msg, immediate);
    });

    // Staggered Scroll Reveal cho các thẻ nội dung (tour, điểm đến, thống kê, panel...)
    const revealSelectors = [
        '.tour-card',
        '.dest-card',
        '.cat-card',
        '.why-card',
        '.voucher-card',
        '.promo-ticket',
        '.stat-card',
        '.ai-step-card',
        '.dep-card',
        '.panel',
    ].join(',');
    const revealNodes = Array.from(document.querySelectorAll(revealSelectors));
    if (revealNodes.length && 'IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const io = new IntersectionObserver((entries, observer) => {
            let batchIndex = 0;
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                el.style.setProperty('--reveal-delay', `${Math.min(batchIndex * 55, 280)}ms`);
                el.classList.add('is-visible');
                observer.unobserve(el);
                batchIndex++;
            });
        }, { threshold: 0.06, rootMargin: '0px 0px -24px 0px' });

        let aboveFoldIdx = 0;
        revealNodes.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.94) {
                el.style.setProperty('--reveal-delay', `${Math.min(aboveFoldIdx * 45, 220)}ms`);
                el.classList.add('tika-reveal');
                aboveFoldIdx++;
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => el.classList.add('is-visible'));
                });
            } else {
                el.classList.add('tika-reveal');
                io.observe(el);
            }
        });
    }

    // Hiệu ứng shimmer + fade-in mượt cho ảnh tour / điểm đến / thư viện 5 ảnh
    document.querySelectorAll('.tour-card img, .dest-card img, .vt-gallery img').forEach((img) => {
        if (img.complete && img.naturalWidth > 0) return;
        const parent = img.parentElement;
        img.classList.add('tika-img-fade');
        if (parent) parent.classList.add('tika-img-loading');
        const onDone = () => {
            img.classList.add('is-loaded');
            if (parent) parent.classList.remove('tika-img-loading');
        };
        img.addEventListener('load', onDone, { once: true });
        img.addEventListener('error', onDone, { once: true });
    });

    // 0. Hệ thống Thông báo nổi (Toast) & Hộp thoại xác nhận (Modal) đồng bộ toàn trang
    const toastStack = document.getElementById('tikaToastStack');
    const toastIcons = {
        success: '<svg class="ico" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
        error: '<svg class="ico" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
        warning: '<svg class="ico" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        info: '<svg class="ico" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
    };
    const toastDefaultTitles = {
        success: 'Thành công',
        error: 'Không thể thực hiện',
        warning: 'Lưu ý',
        info: 'Thông báo',
    };

    const bindToastLifecycle = (toastEl, durationMs = 5500) => {
        if (!toastEl || toastEl.dataset.bound === '1') return;
        toastEl.dataset.bound = '1';
        let remaining = durationMs;
        let startedAt = Date.now();
        let timerId = null;
        let closed = false;

        const dismiss = () => {
            if (closed) return;
            closed = true;
            if (timerId) clearTimeout(timerId);
            toastEl.classList.add('is-leaving');
            setTimeout(() => toastEl.remove(), 260);
        };

        const schedule = () => {
            if (closed || remaining <= 0) return;
            startedAt = Date.now();
            timerId = setTimeout(dismiss, remaining);
        };

        const pause = () => {
            if (closed) return;
            if (timerId) clearTimeout(timerId);
            remaining = Math.max(800, remaining - (Date.now() - startedAt));
            toastEl.classList.add('is-paused');
        };

        const resume = () => {
            if (closed) return;
            toastEl.classList.remove('is-paused');
            schedule();
        };

        const closeBtn = toastEl.querySelector('.tika-toast-close');
        if (closeBtn) closeBtn.addEventListener('click', dismiss);
        toastEl.addEventListener('mouseenter', pause);
        toastEl.addEventListener('mouseleave', resume);
        schedule();
    };

    const showToast = (message, type = 'info', title = '', durationMs = 4500) => {
        if (!toastStack || !message) return;
        const safeType = toastIcons[type] ? type : 'info';
        const el = document.createElement('div');
        el.className = `tika-toast tika-toast-${safeType}`;
        el.setAttribute('role', 'status');
        el.style.setProperty('--toast-duration', `${durationMs}ms`);
        el.innerHTML =
            `<div class="tika-toast-icon">${toastIcons[safeType]}</div>`
            + `<div class="tika-toast-body"><strong></strong><p></p></div>`
            + `<button type="button" class="tika-toast-close" aria-label="Đóng thông báo">×</button>`
            + `<span class="tika-toast-bar"></span>`;
        el.querySelector('strong').textContent = title || toastDefaultTitles[safeType];
        el.querySelector('p').textContent = message;
        toastStack.appendChild(el);
        while (toastStack.children.length > 4) {
            toastStack.firstElementChild?.remove();
        }
        bindToastLifecycle(el, durationMs);
    };
    window.tikaToast = showToast;

    if (toastStack) {
        toastStack.querySelectorAll('.tika-toast').forEach((el) => {
            const ms = parseInt(el.dataset.autoDismiss || '5500', 10);
            el.style.setProperty('--toast-duration', `${ms}ms`);
            bindToastLifecycle(el, ms);
        });
    }

    // Hộp thoại xác nhận đẹp thay thế hộp thoại confirm() mặc định của trình duyệt
    const modalBackdrop = document.getElementById('tikaConfirmModal');
    const modalIcon = document.getElementById('tikaModalIcon');
    const modalTitle = document.getElementById('tikaModalTitle');
    const modalMsg = document.getElementById('tikaModalMessage');
    const modalOk = document.getElementById('tikaModalOk');
    const modalCancel = document.getElementById('tikaModalCancel');
    const modalX = document.getElementById('tikaModalX');

    let confirmResolver = null;
    const closeConfirmModal = (accepted) => {
        if (!modalBackdrop) return;
        modalBackdrop.classList.remove('is-open');
        modalBackdrop.setAttribute('aria-hidden', 'true');
        setTimeout(() => { modalBackdrop.hidden = true; }, 180);
        if (confirmResolver) {
            const resolve = confirmResolver;
            confirmResolver = null;
            resolve(accepted);
        }
    };

    const showConfirmModal = ({ title = 'Xác nhận thao tác', message = '', confirmText = 'Xác nhận', tone = 'warning' } = {}) => {
        if (!modalBackdrop) return Promise.resolve(window.confirm(message || title));
        if (confirmResolver) closeConfirmModal(false);

        const iconMap = {
            danger: toastIcons.error,
            warning: toastIcons.warning,
            success: toastIcons.success,
            info: toastIcons.info,
        };
        if (modalIcon) {
            modalIcon.className = `tika-modal-icon is-${tone}`;
            modalIcon.innerHTML = iconMap[tone] || toastIcons.warning;
        }
        if (modalTitle) modalTitle.textContent = title;
        if (modalMsg) modalMsg.textContent = message;
        if (modalOk) {
            modalOk.textContent = confirmText;
            modalOk.className = tone === 'danger' ? 'btn btn-danger-solid' : 'btn btn-primary';
        }

        modalBackdrop.hidden = false;
        modalBackdrop.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(() => modalBackdrop.classList.add('is-open'));
        setTimeout(() => modalOk?.focus(), 60);

        return new Promise((resolve) => {
            confirmResolver = resolve;
        });
    };
    window.tikaConfirm = showConfirmModal;

    if (modalBackdrop) {
        if (modalOk) modalOk.addEventListener('click', () => closeConfirmModal(true));
        if (modalCancel) modalCancel.addEventListener('click', () => closeConfirmModal(false));
        if (modalX) modalX.addEventListener('click', () => closeConfirmModal(false));
        modalBackdrop.addEventListener('click', (e) => {
            if (e.target === modalBackdrop) closeConfirmModal(false);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalBackdrop.classList.contains('is-open')) {
                closeConfirmModal(false);
            }
        });
    }

    // Tự động nâng cấp toàn bộ form[onsubmit*="confirm("] sang hộp thoại TiKaTravel
    document.querySelectorAll('form[onsubmit]').forEach((form) => {
        const raw = form.getAttribute('onsubmit') || '';
        const match = raw.match(/return\s+confirm\(\s*(['"])([\s\S]*?)\1\s*\)/);
        if (!match) return;
        const msg = match[2].replace(/\\'/g, "'").replace(/\\"/g, '"');
        form.removeAttribute('onsubmit');
        form.addEventListener('submit', async (ev) => {
            if (form.dataset.confirmed === '1') {
                delete form.dataset.confirmed;
                return;
            }
            ev.preventDefault();
            const low = msg.toLowerCase();
            let tone = 'warning';
            let title = 'Xác nhận thao tác';
            let confirmText = 'Xác nhận';
            if (low.includes('xóa')) {
                tone = 'danger';
                title = 'Xác nhận xóa dữ liệu';
                confirmText = 'Xóa ngay';
            } else if (low.includes('hoàn tiền')) {
                tone = 'danger';
                title = 'Xác nhận hoàn tiền & hủy đơn';
                confirmText = 'Xác nhận hoàn tiền';
            } else if (low.includes('từ chối')) {
                tone = 'danger';
                title = 'Từ chối xác nhận chuyển khoản';
                confirmText = 'Từ chối';
            } else if (low.includes('hủy đơn')) {
                tone = 'danger';
                title = 'Xác nhận hủy đặt tour';
                confirmText = 'Hủy đơn tour';
            } else if (low.includes('khóa')) {
                tone = 'warning';
                title = 'Thay đổi trạng thái tài khoản';
                confirmText = 'Đồng ý';
            } else if (low.includes('nhận đủ') || low.includes('duyệt')) {
                tone = 'success';
                title = 'Xác nhận đối soát thanh toán';
                confirmText = 'Duyệt đã thu';
            }
            const ok = await showConfirmModal({ title, message: msg, confirmText, tone });
            if (ok) {
                form.dataset.confirmed = '1';
                if (typeof window.tikaPageLoading === 'function') {
                    window.tikaPageLoading('Đang xử lý yêu cầu...', true);
                }
                form.submit();
            }
        });
    });

    // 1. Banner trình chiếu địa danh tự động lướt mượt mà trên trang chủ
    const heroSlider = document.getElementById('heroSlider');
    if (heroSlider) {
        const slides = Array.from(heroSlider.querySelectorAll('.hero-slide'));
        const dots = Array.from(heroSlider.querySelectorAll('.hero-dot'));
        const spotCard = document.getElementById('heroSpotLink');
        const spotName = document.getElementById('heroSpotName');
        const spotRegion = document.getElementById('heroSpotRegion');
        const spotDesc = document.getElementById('heroSpotDesc');
        const spotCounter = document.getElementById('heroSpotCounter');
        const prevBtn = document.getElementById('heroPrev');
        const nextBtn = document.getElementById('heroNext');

        if (slides.length > 1) {
            let current = 0;
            let timer = null;
            const intervalMs = 4500;
            const pad2 = (n) => String(n).padStart(2, '0');

            const restartProgressBar = (idx) => {
                dots.forEach((d, i) => {
                    d.classList.remove('is-active');
                    const bar = d.querySelector('.hero-dot-bar');
                    if (bar) {
                        bar.style.animation = 'none';
                    }
                    if (i === idx) {
                        void d.offsetWidth;
                        d.classList.add('is-active');
                        if (bar) {
                            bar.style.animation = '';
                        }
                    }
                });
            };

            const goTo = (nextIdx) => {
                const targetIdx = (nextIdx + slides.length) % slides.length;
                if (targetIdx === current) return;

                const prevSlide = slides[current];
                const nextSlide = slides[targetIdx];

                prevSlide.classList.remove('is-active');
                prevSlide.classList.add('is-leaving');
                setTimeout(() => prevSlide.classList.remove('is-leaving'), 1150);

                nextSlide.classList.remove('is-leaving');
                nextSlide.classList.add('is-active');

                restartProgressBar(targetIdx);

                if (spotCard) {
                    spotCard.classList.add('is-updating');
                    setTimeout(() => {
                        if (spotName) spotName.textContent = nextSlide.dataset.name || '';
                        if (spotRegion) spotRegion.textContent = nextSlide.dataset.region || '';
                        if (spotDesc) spotDesc.textContent = nextSlide.dataset.desc || '';
                        if (spotCounter) spotCounter.textContent = pad2(targetIdx + 1) + ' / ' + pad2(slides.length);
                        if (nextSlide.dataset.href) spotCard.setAttribute('href', nextSlide.dataset.href);
                        spotCard.classList.remove('is-updating');
                    }, 180);
                }
                current = targetIdx;
            };

            const startAuto = () => {
                stopAuto();
                heroSlider.classList.remove('is-paused');
                restartProgressBar(current);
                timer = setInterval(() => goTo(current + 1), intervalMs);
            };
            const stopAuto = () => {
                if (timer) clearInterval(timer);
                timer = null;
            };

            if (prevBtn) prevBtn.addEventListener('click', () => { goTo(current - 1); startAuto(); });
            if (nextBtn) nextBtn.addEventListener('click', () => { goTo(current + 1); startAuto(); });
            dots.forEach((dot) => {
                dot.addEventListener('click', () => {
                    goTo(parseInt(dot.dataset.goto || '0', 10));
                    startAuto();
                });
            });

            // Chỉ tạm dừng khi người dùng đang gõ vào ô tìm kiếm trên banner (không dừng khi rê chuột qua nền ảnh)
            const heroSearchInput = heroSlider.querySelector('.search-box input');
            if (heroSearchInput) {
                heroSearchInput.addEventListener('focus', () => { stopAuto(); heroSlider.classList.add('is-paused'); });
                heroSearchInput.addEventListener('blur', startAuto);
            }

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    stopAuto();
                    heroSlider.classList.add('is-paused');
                } else {
                    startAuto();
                }
            });

            let touchX = 0;
            heroSlider.addEventListener('touchstart', (ev) => { touchX = ev.changedTouches[0].clientX; }, { passive: true });
            heroSlider.addEventListener('touchend', (ev) => {
                const dx = ev.changedTouches[0].clientX - touchX;
                if (Math.abs(dx) > 45) { goTo(dx < 0 ? current + 1 : current - 1); startAuto(); }
            }, { passive: true });

            startAuto();
        }
    }

    const today = new Date().toISOString().slice(0, 10);
    document.querySelectorAll('input[type="date"]').forEach((el) => {
        if (el.name === 'departure_date' && !el.min) el.min = today;
    });

    // 2. Sao chép mã khuyến mãi nhanh (trang chủ, danh sách tour & kho mã khuyến mãi)
    document.querySelectorAll('[data-copy-code]').forEach((el) => {
        el.addEventListener('click', () => {
            const code = el.dataset.copyCode || '';
            if (!code) return;
            if (navigator.clipboard) navigator.clipboard.writeText(code).catch(() => {});
            el.classList.add('copied');
            showToast(`Đã sao chép mã ${code}. Dán mã ở khung đặt tour để nhận ưu đãi.`, 'success', 'Đã sao chép mã khuyến mãi', 3400);
            const hint = el.querySelector('.voucher-copy-hint') || (el.classList.contains('promo-copy-btn') ? el : null);
            if (hint) {
                const orig = hint.innerHTML;
                hint.textContent = '✓ Đã sao chép';
                setTimeout(() => { hint.innerHTML = orig; el.classList.remove('copied'); }, 1600);
            }
        });
    });

    // 3. Lưu / Bỏ lưu tour yêu thích (Wishlist AJAX)
    const heartFilled = '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.9"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>';
    const heartOutline = '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>';

    document.querySelectorAll('button[data-wishlist-tour]').forEach((btn) => {
        btn.addEventListener('click', async (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            const tourId = btn.dataset.wishlistTour;
            if (!tourId || !baseUrl) return;
            try {
                const fd = new FormData();
                fd.append('csrf', csrfToken);
                fd.append('tour_id', tourId);
                fd.append('ajax', '1');
                const res = await fetch(baseUrl + '/wishlist/toggle', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.require_login && data.login_url) {
                    window.location.href = data.login_url;
                    return;
                }
                if (data.ok) {
                    btn.classList.toggle('is-saved', !!data.saved);
                    const lblSpan = btn.querySelector('span');
                    if (lblSpan) {
                        btn.innerHTML = (data.saved ? heartFilled : heartOutline) + '<span>' + (data.saved ? 'Đã lưu' : 'Yêu thích') + '</span>';
                    } else {
                        btn.innerHTML = data.saved ? heartFilled : heartOutline;
                    }
                    btn.title = data.saved ? 'Bỏ khỏi yêu thích' : 'Lưu vào yêu thích';
                    const wishBadge = document.getElementById('navWishlistBadge');
                    if (wishBadge) {
                        const curCount = parseInt(wishBadge.textContent || '0', 10) || 0;
                        const nextCount = Math.max(0, curCount + (data.saved ? 1 : -1));
                        wishBadge.textContent = String(nextCount);
                        wishBadge.hidden = nextCount <= 0;
                    }
                    showToast(
                        data.saved ? 'Đã lưu hành trình vào danh sách Yêu thích.' : 'Đã bỏ hành trình khỏi danh sách Yêu thích.',
                        data.saved ? 'success' : 'info',
                        'Danh sách yêu thích',
                        2800
                    );
                }
            } catch (_) {}
        });
    });

    // 4. Hiện / ẩn mật khẩu
    document.querySelectorAll('[data-toggle-pass]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.togglePass);
            if (target) target.type = target.type === 'password' ? 'text' : 'password';
        });
    });

    // 5. Chọn đợt khởi hành (đồng bộ thẻ + dropdown), tính giá Người lớn + Trẻ em (-30%), chỗ trống & mã KM
    const bookingCard = document.querySelector('.booking-card[data-unit-price]');
    const adultsInput = document.getElementById('bookingAdults');
    const childrenInput = document.getElementById('bookingChildren');
    const dateInput = document.getElementById('bookingDate');
    const depSelect = document.getElementById('bookingDepartureSelect');
    const depCards = Array.from(document.querySelectorAll('.dep-card[data-dep-card]'));
    const unitPriceDisplay = document.getElementById('jsUnitPriceDisplay');
    const childPriceDisplay = document.getElementById('jsChildPriceDisplay');
    const btnBookSubmit = document.getElementById('btnBookSubmit');
    const promoInput = document.getElementById('promoCodeInput');
    const btnCheckPromo = document.getElementById('btnCheckPromo');
    const promoMsg = document.getElementById('jsPromoMsg');
    const availBadge = document.getElementById('jsAvailBadge');
    const promoButtons = document.querySelectorAll('.promo-apply-chip');

    if (bookingCard && adultsInput) {
        const tourId = bookingCard.dataset.tourId || '0';
        let unitPrice = parseFloat(bookingCard.dataset.unitPrice || '0');
        let verifiedDiscount = 0;
        let verifiedCode = '';

        const fmtVnd = (n) => Math.max(0, Math.round(n)).toLocaleString('vi-VN') + '₫';
        const fmtDateVi = (ymd) => {
            const p = (ymd || '').split('-');
            return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : ymd;
        };

        const computeSubtotal = () => {
            const adults = Math.max(1, parseInt(adultsInput.value || '1', 10));
            const children = Math.max(0, parseInt(childrenInput?.value || '0', 10));
            return {
                adults,
                children,
                subtotal: Math.round(adults * unitPrice + children * unitPrice * 0.7),
            };
        };

        const renderPrice = () => {
            const { adults, children, subtotal } = computeSubtotal();
            const currentCode = promoInput ? promoInput.value.trim().toUpperCase() : '';
            const discount = (currentCode !== '' && currentCode === verifiedCode) ? Math.min(subtotal, verifiedDiscount) : 0;
            const total = Math.max(0, subtotal - discount);

            if (unitPriceDisplay) unitPriceDisplay.textContent = fmtVnd(unitPrice);
            if (childPriceDisplay) childPriceDisplay.textContent = fmtVnd(unitPrice * 0.7);

            const elBreak = document.getElementById('jsGuestBreakdown');
            const elSub = document.getElementById('jsSubtotal');
            const elDisc = document.getElementById('jsDiscount');
            const elTot = document.getElementById('jsTotal');

            if (elBreak) {
                elBreak.textContent = adults + ' người lớn' + (children > 0 ? ' + ' + children + ' trẻ em:' : ':');
            }
            if (elSub) elSub.textContent = fmtVnd(subtotal);
            if (elDisc) elDisc.textContent = discount > 0 ? ('-' + fmtVnd(discount)) : '0₫';
            if (elTot) elTot.textContent = fmtVnd(total);

            promoButtons.forEach((btn) => {
                btn.classList.toggle('is-active', (btn.dataset.promoCode || '').toUpperCase() === currentCode && currentCode !== '');
            });
        };

        const updateAvailUI = (remaining, capacity, ymd) => {
            if (adultsInput) adultsInput.max = String(Math.max(1, remaining));
            if (childrenInput) childrenInput.max = String(Math.max(0, remaining));
            if (btnBookSubmit) btnBookSubmit.disabled = remaining <= 0;
            if (!availBadge) return;
            const fmtDate = fmtDateVi(ymd);
            availBadge.classList.remove('is-low', 'is-full');
            const span = availBadge.querySelector('span');
            if (!span) return;
            if (remaining <= 0) {
                availBadge.classList.add('is-full');
                span.innerHTML = `Đợt ngày ${fmtDate} đã <b>hết chỗ</b>. Vui lòng chọn đợt khác.`;
            } else if (remaining <= 5) {
                availBadge.classList.add('is-low');
                span.innerHTML = `Sắp hết · chỉ còn <b>${remaining} / ${capacity}</b> chỗ cho ngày ${fmtDate}`;
            } else {
                span.innerHTML = `Còn <b>${remaining} / ${capacity}</b> chỗ trống cho ngày ${fmtDate}`;
            }
        };

        const verifyPromoServer = async () => {
            const code = promoInput ? promoInput.value.trim().toUpperCase() : '';
            if (!code) {
                verifiedDiscount = 0;
                verifiedCode = '';
                if (promoMsg) { promoMsg.textContent = ''; promoMsg.className = 'promo-msg'; }
                renderPrice();
                return;
            }
            const { subtotal } = computeSubtotal();
            try {
                const url = `${baseUrl}/api/check-promo?tour_id=${encodeURIComponent(tourId)}&code=${encodeURIComponent(code)}&subtotal=${encodeURIComponent(subtotal)}`;
                const res = await fetch(url);
                const data = await res.json();
                if (data.ok) {
                    verifiedCode = code;
                    verifiedDiscount = parseFloat(data.discount || '0');
                    if (promoMsg) { promoMsg.textContent = '✓ ' + (data.message || 'Mã hợp lệ'); promoMsg.className = 'promo-msg is-ok'; }
                } else {
                    verifiedCode = '';
                    verifiedDiscount = 0;
                    if (promoMsg) { promoMsg.textContent = '✕ ' + (data.message || 'Mã không hợp lệ'); promoMsg.className = 'promo-msg is-err'; }
                }
            } catch (_) {}
            renderPrice();
        };

        const selectDeparture = async (depId) => {
            const idStr = String(depId || '');
            if (!idStr) return;

            if (depSelect && depSelect.value !== idStr) {
                depSelect.value = idStr;
            }
            depCards.forEach((c) => c.classList.toggle('is-selected', c.dataset.depCard === idStr));

            const opt = depSelect ? depSelect.querySelector(`option[value="${idStr}"]`) : null;
            const card = depCards.find((c) => c.dataset.depCard === idStr);
            const depDate = opt?.dataset.date || card?.dataset.depDate || '';
            const depPrice = parseFloat(opt?.dataset.price || card?.dataset.depPrice || String(unitPrice));
            const depCap = parseInt(opt?.dataset.cap || card?.dataset.depCap || '20', 10);
            const depRem = parseInt(opt?.dataset.rem || card?.dataset.depRem || '0', 10);

            unitPrice = depPrice;
            if (dateInput && depDate) dateInput.value = depDate;
            updateAvailUI(depRem, depCap, depDate);
            renderPrice();
            if (promoInput?.value.trim()) verifyPromoServer();

            // Lấy lại số chỗ còn trống thời gian thực từ server
            try {
                const res = await fetch(`${baseUrl}/api/tour-availability?departure_id=${encodeURIComponent(idStr)}`);
                const data = await res.json();
                if (data.ok) {
                    unitPrice = parseFloat(data.price || String(unitPrice));
                    updateAvailUI(parseInt(data.remaining, 10), parseInt(data.capacity, 10), data.departure_date || depDate);
                    renderPrice();
                }
            } catch (_) {}
        };

        depCards.forEach((card) => {
            card.addEventListener('click', () => {
                if (card.disabled) return;
                selectDeparture(card.dataset.depCard);
            });
        });

        if (depSelect) {
            depSelect.addEventListener('change', () => selectDeparture(depSelect.value));
        } else if (dateInput) {
            dateInput.addEventListener('change', async () => {
                if (!dateInput.value) return;
                try {
                    const url = `${baseUrl}/api/tour-availability?tour_id=${encodeURIComponent(tourId)}&date=${encodeURIComponent(dateInput.value)}`;
                    const res = await fetch(url);
                    const data = await res.json();
                    if (data.ok) updateAvailUI(parseInt(data.remaining, 10), parseInt(data.capacity, 10), dateInput.value);
                } catch (_) {}
            });
        }

        promoButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (promoInput) {
                    promoInput.value = (btn.dataset.promoCode || '').toUpperCase();
                    verifyPromoServer();
                }
            });
        });

        adultsInput.addEventListener('input', () => { renderPrice(); if (promoInput?.value.trim()) verifyPromoServer(); });
        if (childrenInput) childrenInput.addEventListener('input', () => { renderPrice(); if (promoInput?.value.trim()) verifyPromoServer(); });
        if (btnCheckPromo) btnCheckPromo.addEventListener('click', verifyPromoServer);
        if (promoInput) promoInput.addEventListener('change', verifyPromoServer);
        renderPrice();
    }

    // Tự động tính ngày kết thúc khi mở đợt khởi hành trong trang Quản trị
    const adminDepDate = document.getElementById('adminDepDate');
    const adminRetDate = document.getElementById('adminRetDate');
    const adminDepForm = adminDepDate?.closest('form[data-tour-days]');
    if (adminDepDate && adminRetDate && adminDepForm) {
        const tourDays = Math.max(1, parseInt(adminDepForm.dataset.tourDays || '1', 10));
        adminDepDate.addEventListener('change', () => {
            if (!adminDepDate.value) return;
            const dt = new Date(adminDepDate.value + 'T00:00:00');
            if (isNaN(dt.getTime())) return;
            dt.setDate(dt.getDate() + (tourDays - 1));
            adminRetDate.value = dt.toISOString().slice(0, 10);
        });
    }

    // 6. Highlight thẻ phương thức thanh toán, tạo mã QR payOS trực tiếp tại trang checkout & auto-poll trạng thái
    const paymentForm = document.getElementById('paymentForm');
    const payosBox = document.getElementById('payosInlineBox');
    const bankBox = document.getElementById('bankInfoBox');
    const cashBox = document.getElementById('cashInfoBox');
    const submitBtn = document.getElementById('btnCheckoutSubmit');
    if (paymentForm) {
        let payosActiveTx = payosBox?.dataset.activeTx || '';
        let payosRemainSec = parseInt(payosBox?.dataset.remainingSec || '0', 10);
        let payosPollTimer = null;
        let payosTickTimer = null;
        let payosPaid = false;

        const elQrImg = document.getElementById('payosQrImg');
        const elBankName = document.getElementById('payosBankName');
        const elAccNo = document.getElementById('payosAccNo');
        const elAccName = document.getElementById('payosAccName');
        const elAmountText = document.getElementById('payosAmountText');
        const elDescText = document.getElementById('payosDescText');
        const elCopyAcc = document.getElementById('payosCopyAcc');
        const elCopyAmt = document.getElementById('payosCopyAmt');
        const elCopyDesc = document.getElementById('payosCopyDesc');
        const elCountdown = document.getElementById('payosCountdown');
        const elLiveStatus = document.getElementById('payosLiveStatus');
        const elInlineMsg = document.getElementById('payosInlineMsg');
        const btnCheckNow = document.getElementById('btnPayosCheckNow');
        const btnCancelQr = document.getElementById('btnPayosCancelQr');

        if (elQrImg) {
            elQrImg.addEventListener('error', () => {
                const fb = elQrImg.dataset.fallback || '';
                if (fb && elQrImg.src !== fb) {
                    elQrImg.src = fb;
                }
            });
        }

        const setPayosMessage = (text, kind = '') => {
            if (!elInlineMsg) return;
            elInlineMsg.textContent = text;
            elInlineMsg.className = 'payos-inline-msg' + (kind ? (' is-' + kind) : '');
        };

        const stopPayosTimers = () => {
            if (payosPollTimer) { clearInterval(payosPollTimer); payosPollTimer = null; }
            if (payosTickTimer) { clearInterval(payosTickTimer); payosTickTimer = null; }
        };

        const formatMmSs = (sec) => {
            const s = Math.max(0, sec);
            return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        };

        const pollPayosStatus = async (manual = false) => {
            if (!payosActiveTx || payosPaid) return;
            if (!manual && document.hidden) return;
            if (manual && btnCheckNow) {
                btnCheckNow.disabled = true;
                btnCheckNow.textContent = 'Đang kiểm tra payOS...';
            }
            try {
                const res = await fetch(`${baseUrl}/api/payos-status?tx=${encodeURIComponent(payosActiveTx)}`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (data.ok && data.status === 'PAID') {
                    payosPaid = true;
                    stopPayosTimers();
                    if (elLiveStatus) {
                        elLiveStatus.innerHTML = '<span class="payos-pulse is-paid"></span><span><b>✓ Thanh toán thành công!</b> Đang mở biên lai &amp; vé điện tử...</span>';
                    }
                    setPayosMessage('Hệ thống đã nhận đủ tiền qua payOS. Đang chuyển sang biên lai...', 'ok');
                    showToast('Đã nhận thanh toán qua payOS! Đang mở biên lai & vé điện tử...', 'success', 'Thanh toán thành công', 3500);
                    setTimeout(() => {
                        window.location.href = data.receipt_url || (baseUrl + '/bookings');
                    }, 1100);
                    return;
                }
                if (data.ok && (data.status === 'CANCELLED' || data.status === 'EXPIRED')) {
                    stopPayosTimers();
                    payosActiveTx = '';
                    if (payosBox) payosBox.dataset.activeTx = '';
                    setPayosMessage('Mã QR này đã hết hạn hoặc bị hủy. Nhấn nút bên dưới để tạo mã QR mới.', 'err');
                    updatePaymentUI();
                    return;
                }
                if (manual) {
                    setPayosMessage('Chưa ghi nhận giao dịch mới trên payOS. Nếu bạn vừa chuyển khoản, hãy thử lại sau 3–5 giây.', 'info');
                }
            } catch (_) {
                if (manual) setPayosMessage('Không thể kiểm tra ngay lúc này, hệ thống sẽ tự thử lại.', 'err');
            } finally {
                if (manual && btnCheckNow && !payosPaid) {
                    btnCheckNow.disabled = false;
                    btnCheckNow.textContent = '↻ Tôi đã chuyển khoản – Kiểm tra ngay';
                }
            }
        };

        const startPayosLiveTracking = () => {
            stopPayosTimers();
            if (!payosActiveTx || payosPaid) return;
            if (elCountdown) elCountdown.textContent = formatMmSs(payosRemainSec);
            payosTickTimer = setInterval(() => {
                if (payosRemainSec > 0) {
                    payosRemainSec -= 1;
                    if (elCountdown) elCountdown.textContent = formatMmSs(payosRemainSec);
                } else {
                    stopPayosTimers();
                    setPayosMessage('Mã QR đã hết hiệu lực. Vui lòng tạo mã QR mới.', 'err');
                }
            }, 1000);
            payosPollTimer = setInterval(() => pollPayosStatus(false), 3000);
        };

        const renderPayosBox = (d) => {
            payosActiveTx = d.tx_code || '';
            payosRemainSec = parseInt(d.remaining_seconds || '900', 10);
            if (payosBox) {
                payosBox.dataset.activeTx = payosActiveTx;
                payosBox.dataset.remainingSec = String(payosRemainSec);
                payosBox.classList.add('is-ready');
                payosBox.style.display = 'block';
            }
            if (elQrImg) {
                elQrImg.dataset.fallback = d.qr_fallback_url || '';
                elQrImg.src = d.qr_url || d.qr_fallback_url || '';
            }
            if (elBankName) elBankName.textContent = d.bank_name || 'MB Bank';
            if (elAccNo) elAccNo.textContent = d.account_number || '';
            if (elAccName) elAccName.textContent = d.account_name || '';
            if (elAmountText) elAmountText.textContent = d.amount_formatted || '';
            if (elDescText) elDescText.textContent = d.description || '';
            if (elCopyAcc) elCopyAcc.dataset.copyText = d.account_number || '';
            if (elCopyAmt) elCopyAmt.dataset.copyText = String(d.amount || '');
            if (elCopyDesc) elCopyDesc.dataset.copyText = d.description || '';
            if (elLiveStatus) {
                elLiveStatus.innerHTML = '<span class="payos-pulse"></span><span>Đang chờ chuyển khoản · Tự động kiểm tra mỗi 3 giây</span>';
            }
            setPayosMessage('', '');
            startPayosLiveTracking();
            updatePaymentUI();
            if (payosBox) payosBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };

        const createInlinePayosQr = async (forceNew = false) => {
            const bookingId = payosBox?.dataset.bookingId || paymentForm.querySelector('input[name="booking_id"]')?.value || '';
            if (!bookingId || !submitBtn) return;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Đang tạo mã QR payOS...';
            setPayosMessage('', '');
            try {
                const fd = new FormData();
                fd.append('csrf', csrfToken);
                fd.append('booking_id', bookingId);
                if (forceNew) fd.append('force_new', '1');
                const res = await fetch(`${baseUrl}/payments/payos-create`, {
                    method: 'POST',
                    body: fd,
                    headers: { Accept: 'application/json' },
                });
                const json = await res.json();
                if (!json.ok || !json.data) {
                    throw new Error(json.message || 'Không thể tạo mã QR payOS.');
                }
                renderPayosBox(json.data);
                showToast('Mã QR payOS đã sẵn sàng ngay bên dưới. Quét mã để thanh toán tự động!', 'success', 'Đã tạo mã QR payOS', 3600);
            } catch (err) {
                if (payosBox) payosBox.style.display = 'block';
                setPayosMessage('✕ ' + (err.message || 'Lỗi tạo mã QR payOS. Vui lòng thử lại.'), 'err');
                showToast(err.message || 'Không thể tạo mã QR payOS.', 'error', 'Lỗi tạo mã QR', 4500);
            } finally {
                submitBtn.disabled = false;
                updatePaymentUI();
            }
        };

        const updatePaymentUI = () => {
            paymentForm.querySelectorAll('.pay-option').forEach((opt) => {
                const radio = opt.querySelector('input[type="radio"]');
                opt.classList.toggle('is-selected', Boolean(radio && radio.checked));
            });
            const checked = paymentForm.querySelector('input[name="payment_method"]:checked');
            const val = checked ? checked.value : 'payos';
            if (payosBox) {
                payosBox.style.display = (val === 'payos' && payosActiveTx !== '') ? 'block' : 'none';
            }
            if (bankBox) bankBox.style.display = val === 'bank' ? 'block' : 'none';
            if (cashBox) cashBox.style.display = val === 'cash' ? 'block' : 'none';
            if (submitBtn) {
                const labelMap = {
                    payos: payosActiveTx !== '' ? '↻ Tạo lại mã QR payOS mới' : 'Tạo mã QR payOS tại đây',
                    bank: 'Xác nhận đã chuyển khoản',
                    cash: 'Xác nhận giữ chỗ thanh toán tại văn phòng',
                };
                submitBtn.textContent = labelMap[val] || 'Tiến hành thanh toán';
            }
        };

        paymentForm.addEventListener('submit', (ev) => {
            const checked = paymentForm.querySelector('input[name="payment_method"]:checked');
            if (checked && checked.value === 'payos') {
                ev.preventDefault();
                createInlinePayosQr(payosActiveTx !== '');
            }
        });

        if (btnCheckNow) btnCheckNow.addEventListener('click', () => pollPayosStatus(true));
        if (btnCancelQr) {
            btnCancelQr.addEventListener('click', async () => {
                if (!payosActiveTx) return;
                const ok = await showConfirmModal({
                    title: 'Hủy mã QR payOS hiện tại?',
                    message: 'Mã QR này sẽ ngừng hiệu lực. Bạn vẫn có thể tạo lại mã QR mới hoặc chọn phương thức thanh toán khác.',
                    confirmText: 'Hủy mã QR',
                    tone: 'warning',
                });
                if (!ok) return;
                btnCancelQr.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('csrf', csrfToken);
                    fd.append('tx', payosActiveTx);
                    const res = await fetch(`${baseUrl}/payments/payos-cancel-ajax`, { method: 'POST', body: fd });
                    const data = await res.json();
                    if (data.status === 'PAID' && data.receipt_url) {
                        window.location.href = data.receipt_url;
                        return;
                    }
                } catch (_) {}
                stopPayosTimers();
                payosActiveTx = '';
                if (payosBox) {
                    payosBox.dataset.activeTx = '';
                    payosBox.style.display = 'none';
                }
                btnCancelQr.disabled = false;
                updatePaymentUI();
                showToast('Đã hủy mã QR payOS. Bạn có thể tạo mã mới bất cứ lúc nào.', 'info', 'Đã hủy mã QR', 3400);
            });
        }

        paymentForm.querySelectorAll('input[name="payment_method"]').forEach((r) => r.addEventListener('change', updatePaymentUI));
        updatePaymentUI();
        if (payosActiveTx !== '') {
            startPayosLiveTracking();
        }
    }

    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const text = btn.dataset.copyText || '';
            if (navigator.clipboard && text) navigator.clipboard.writeText(text).catch(() => {});
            showToast(`Đã sao chép: ${text}`, 'info', 'Đã sao chép', 2400);
            const orig = btn.innerHTML;
            btn.textContent = '✓ Đã chép';
            setTimeout(() => { btn.innerHTML = orig; }, 1400);
        });
    });

    // Header scroll elevation + mobile menu drawer
    const siteHeader = document.getElementById('siteHeader');
    if (siteHeader) {
        const onScroll = () => {
            siteHeader.classList.toggle('is-scrolled', window.scrollY > 12);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    const navToggle = document.getElementById('navToggle');
    const navDrawer = document.getElementById('navDrawer');
    if (navToggle && navDrawer) {
        navToggle.addEventListener('click', () => {
            const open = navDrawer.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', (e) => {
            if (!navDrawer.classList.contains('is-open')) return;
            if (!navDrawer.contains(e.target) && !navToggle.contains(e.target)) {
                navDrawer.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Hiệu ứng thanh trượt chuyển mục mượt mà trên Header (hover + chuyển trang)
    const mainNavLinks = document.getElementById('mainNavLinks');
    const navSlider = document.getElementById('navSliderIndicator');
    const navWash = document.getElementById('navHoverWash');
    if (mainNavLinks && navSlider) {
        const navItems = Array.from(mainNavLinks.querySelectorAll(':scope > a'));
        const activeNav = mainNavLinks.querySelector(':scope > a.nav-active');
        const NAV_STORE_KEY = 'tika_nav_slider_prev';

        const measureItem = (el) => {
            const navRect = mainNavLinks.getBoundingClientRect();
            const r = el.getBoundingClientRect();
            const inset = Math.min(12, Math.max(6, Math.round(r.width * 0.1)));
            return {
                rawLeft: Math.round(r.left - navRect.left),
                rawWidth: Math.round(r.width),
                barLeft: Math.round(r.left - navRect.left + inset),
                barWidth: Math.max(20, Math.round(r.width - inset * 2)),
            };
        };

        const placeBar = (left, width, instant = false) => {
            if (instant) navSlider.style.transition = 'none';
            navSlider.style.transform = `translate3d(${left}px, 0, 0)`;
            navSlider.style.width = `${width}px`;
            navSlider.classList.add('is-visible');
            if (instant) {
                void navSlider.offsetWidth;
                navSlider.style.transition = '';
            }
        };

        const placeWash = (el, visible = true) => {
            if (!navWash) return;
            if (!visible || !el) {
                navWash.classList.remove('is-visible');
                return;
            }
            const m = measureItem(el);
            navWash.style.transform = `translate3d(${m.rawLeft}px, -50%, 0)`;
            navWash.style.width = `${m.rawWidth}px`;
            navWash.classList.add('is-visible');
        };

        const syncToActive = (allowCrossPageGlide = false) => {
            if (window.innerWidth <= 1180) {
                navSlider.classList.remove('is-visible');
                placeWash(null, false);
                return;
            }
            mainNavLinks.classList.add('has-slider');
            if (!activeNav) {
                navSlider.classList.remove('is-visible');
                return;
            }
            const target = measureItem(activeNav);
            if (allowCrossPageGlide) {
                try {
                    const raw = sessionStorage.getItem(NAV_STORE_KEY);
                    sessionStorage.removeItem(NAV_STORE_KEY);
                    if (raw) {
                        const prev = JSON.parse(raw);
                        if (prev && (Date.now() - (prev.ts || 0)) < 4500 && typeof prev.left === 'number' && prev.width > 0) {
                            placeBar(prev.left, prev.width, true);
                            requestAnimationFrame(() => {
                                placeBar(target.barLeft, target.barWidth, false);
                            });
                            return;
                        }
                    }
                } catch (_) {}
            }
            placeBar(target.barLeft, target.barWidth, !allowCrossPageGlide);
        };

        navItems.forEach((item) => {
            item.addEventListener('mouseenter', () => {
                if (window.innerWidth <= 1180) return;
                const m = measureItem(item);
                placeBar(m.barLeft, m.barWidth, false);
                placeWash(item, true);
            });
            item.addEventListener('focus', () => {
                if (window.innerWidth <= 1180) return;
                const m = measureItem(item);
                placeBar(m.barLeft, m.barWidth, false);
                placeWash(item, true);
            });
            item.addEventListener('click', () => {
                if (window.innerWidth <= 1180) return;
                const cur = activeNav ? measureItem(activeNav) : measureItem(item);
                const next = measureItem(item);
                placeBar(next.barLeft, next.barWidth, false);
                try {
                    sessionStorage.setItem(NAV_STORE_KEY, JSON.stringify({
                        left: cur.barLeft,
                        width: cur.barWidth,
                        ts: Date.now(),
                    }));
                } catch (_) {}
            });
        });

        mainNavLinks.addEventListener('mouseleave', () => {
            placeWash(null, false);
            if (window.innerWidth <= 1180) return;
            if (activeNav) {
                const m = measureItem(activeNav);
                placeBar(m.barLeft, m.barWidth, false);
            } else {
                navSlider.classList.remove('is-visible');
            }
        });

        syncToActive(true);
        window.addEventListener('resize', () => syncToActive(false));
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => syncToActive(false));
        }
    }

    // Thanh tìm kiếm nhanh trượt dưới Header + Lọc kết quả trực tiếp theo từ khóa
    const searchPanel = document.getElementById('headerSearchPanel');
    const searchInput = document.getElementById('headerSearchInput');
    const searchClose = document.getElementById('headerSearchClose');
    const searchResults = document.getElementById('headerSearchResults');
    const searchTriggers = Array.from(document.querySelectorAll('[data-search-trigger]'));
    if (searchPanel && searchTriggers.length) {
        const setSearchOpen = (open) => {
            if (open) {
                searchPanel.hidden = false;
                searchPanel.setAttribute('aria-hidden', 'false');
                requestAnimationFrame(() => searchPanel.classList.add('is-open'));
                setTimeout(() => searchInput?.focus(), 80);
            } else {
                searchPanel.classList.remove('is-open');
                searchPanel.setAttribute('aria-hidden', 'true');
                setTimeout(() => {
                    if (!searchPanel.classList.contains('is-open')) searchPanel.hidden = true;
                }, 200);
            }
            searchTriggers.forEach((btn) => {
                btn.classList.toggle('is-active', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        };

        searchTriggers.forEach((btn) => {
            btn.addEventListener('click', (ev) => {
                ev.stopPropagation();
                setSearchOpen(!searchPanel.classList.contains('is-open'));
            });
        });
        if (searchClose) searchClose.addEventListener('click', () => setSearchOpen(false));
        document.addEventListener('click', (ev) => {
            if (!searchPanel.classList.contains('is-open')) return;
            if (!searchPanel.contains(ev.target) && !searchTriggers.some((b) => b.contains(ev.target))) {
                setSearchOpen(false);
            }
        });
        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape' && searchPanel.classList.contains('is-open')) {
                setSearchOpen(false);
            }
        });

        // Lọc kết quả trực tiếp khi người dùng gõ từ khóa
        if (searchInput && searchResults) {
            const escHtml = (s) => String(s || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');

            const stripVi = (s) => String(s || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd');

            const highlightVi = (text, query) => {
                const raw = String(text || '');
                const tokens = stripVi(query).split(/[^a-z0-9]+/).filter((t) => t.length >= 2);
                if (!tokens.length) return escHtml(raw);
                // Tìm vị trí từng từ trên chuỗi đã bỏ dấu để highlight chuẩn cả tiếng Việt có dấu
                const chars = Array.from(raw);
                const marks = new Array(chars.length).fill(false);
                const normChars = chars.map((c) => stripVi(c));
                const joined = normChars.join('');
                // Map index từ joined -> index trong chars
                const idxMap = [];
                normChars.forEach((nc, ci) => {
                    for (let k = 0; k < nc.length; k++) idxMap.push(ci);
                });
                tokens.forEach((tok) => {
                    const rx = new RegExp(`(^|[^a-z0-9])(${tok.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'g');
                    let m;
                    while ((m = rx.exec(joined)) !== null) {
                        const start = m.index + m[1].length;
                        const end = start + m[2].length;
                        for (let p = start; p < end; p++) {
                            if (idxMap[p] !== undefined) marks[idxMap[p]] = true;
                        }
                    }
                });
                let out = '';
                let inMark = false;
                chars.forEach((ch, i) => {
                    if (marks[i] && !inMark) { out += '<mark>'; inMark = true; }
                    if (!marks[i] && inMark) { out += '</mark>'; inMark = false; }
                    out += escHtml(ch);
                });
                if (inMark) out += '</mark>';
                return out;
            };

            let searchTimer = null;
            let activeAbort = null;

            const runLiveSearch = async () => {
                const q = searchInput.value.trim();
                if (q.length < 2) {
                    searchResults.hidden = true;
                    searchResults.innerHTML = '';
                    return;
                }
                if (activeAbort) activeAbort.abort();
                activeAbort = new AbortController();

                searchResults.hidden = false;
                searchResults.innerHTML = '<div class="hs-status">Đang lọc tour phù hợp theo từ khóa...</div>';

                try {
                    const url = `${baseUrl}/api/search-tours?q=${encodeURIComponent(q)}`;
                    const res = await fetch(url, { signal: activeAbort.signal, headers: { Accept: 'application/json' } });
                    const data = await res.json();
                    if (!data.ok || !Array.isArray(data.items) || data.items.length === 0) {
                        searchResults.innerHTML = `<div class="hs-status">Không tìm thấy tour nào khớp với từ khóa <b>"${escHtml(q)}"</b>. Hãy thử tên điểm đến (Phú Quốc, Đà Lạt, Thái Lan...) hoặc số ngày (3 ngày, 4 ngày).</div>`;
                        return;
                    }
                    const rowsHtml = data.items.map((it) => `
                        <a class="hs-item" href="${escHtml(it.url)}">
                            <img class="hs-thumb" src="${escHtml(it.image)}" alt="">
                            <div class="hs-info">
                                <div class="hs-title">${highlightVi(it.name, q)}</div>
                                <div class="hs-meta">${highlightVi(it.destination, q)} · ${it.days} ngày · Khởi hành: ${escHtml(it.departure_location)}${it.category ? (' · ' + highlightVi(it.category, q)) : ''}</div>
                            </div>
                            <div class="hs-price">
                                <b>${escHtml(it.price_formatted)}</b>
                                <small>/ khách</small>
                            </div>
                        </a>
                    `).join('');
                    const moreUrl = `${baseUrl}/tours?q=${encodeURIComponent(q)}`;
                    searchResults.innerHTML = rowsHtml + `<a class="hs-footer-link" href="${escHtml(moreUrl)}">Xem tất cả ${data.total} tour khớp với "${escHtml(q)}" →</a>`;
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    searchResults.hidden = true;
                }
            };

            searchInput.addEventListener('input', () => {
                if (searchTimer) clearTimeout(searchTimer);
                searchTimer = setTimeout(runLiveSearch, 180);
            });
        }
    }

    // 7. Thư viện 5 ảnh kiểu Vietravel & Lightbox toàn màn hình
    const galleryEl = document.getElementById('tourGallery');
    const lightboxEl = document.getElementById('tourLightbox');
    if (galleryEl && lightboxEl) {
        const triggers = Array.from(galleryEl.querySelectorAll('[data-lightbox-open]'));
        const lbImg = document.getElementById('vtLbImg');
        const lbCaption = document.getElementById('vtLbCaption');
        const lbCounter = document.getElementById('vtLbCounter');
        const lbClose = document.getElementById('vtLbClose');
        const lbPrev = document.getElementById('vtLbPrev');
        const lbNext = document.getElementById('vtLbNext');
        const lbThumbs = Array.from(lightboxEl.querySelectorAll('.vt-lb-thumb'));

        const items = triggers.map((btn) => ({
            src: btn.dataset.src || '',
            caption: btn.dataset.caption || '',
        }));
        let activeIdx = 0;

        const renderLightbox = (idx) => {
            if (!items.length) return;
            activeIdx = (idx + items.length) % items.length;
            const cur = items[activeIdx];
            if (lbImg) {
                lbImg.src = cur.src;
                lbImg.alt = cur.caption;
            }
            if (lbCaption) lbCaption.textContent = cur.caption;
            if (lbCounter) lbCounter.textContent = `${activeIdx + 1} / ${items.length}`;
            lbThumbs.forEach((t, i) => t.classList.toggle('is-active', i === activeIdx));
        };

        const openLightbox = (idx) => {
            renderLightbox(idx);
            lightboxEl.hidden = false;
            lightboxEl.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(() => lightboxEl.classList.add('is-open'));
        };

        const closeLightbox = () => {
            lightboxEl.classList.remove('is-open');
            lightboxEl.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            setTimeout(() => { lightboxEl.hidden = true; }, 180);
        };

        triggers.forEach((btn) => {
            btn.addEventListener('click', () => openLightbox(parseInt(btn.dataset.lightboxOpen || '0', 10)));
        });
        lbThumbs.forEach((thumb) => {
            thumb.addEventListener('click', () => renderLightbox(parseInt(thumb.dataset.lbIdx || '0', 10)));
        });
        if (lbClose) lbClose.addEventListener('click', closeLightbox);
        if (lbPrev) lbPrev.addEventListener('click', () => renderLightbox(activeIdx - 1));
        if (lbNext) lbNext.addEventListener('click', () => renderLightbox(activeIdx + 1));
        lightboxEl.addEventListener('click', (e) => {
            if (e.target === lightboxEl || e.target.classList.contains('vt-lb-stage')) closeLightbox();
        });
        document.addEventListener('keydown', (e) => {
            if (!lightboxEl.classList.contains('is-open')) return;
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowLeft') renderLightbox(activeIdx - 1);
            if (e.key === 'ArrowRight') renderLightbox(activeIdx + 1);
        });
    }

    // Live thumbnail preview cho bộ 5 ảnh trong trang Quản trị tour (cả URL & Upload file)
    document.querySelectorAll('[data-gallery-url-input]').forEach((inp) => {
        inp.addEventListener('input', () => {
            const img = document.querySelector(`[data-preview-for="${inp.id}"]`);
            const val = inp.value.trim();
            if (img && (val.startsWith('http') || val.startsWith('/'))) {
                img.src = val;
            }
        });
    });

    document.querySelectorAll('[data-gallery-file-input]').forEach((fileInp) => {
        fileInp.addEventListener('change', () => {
            const targetId = fileInp.dataset.galleryFileInput;
            const img = document.querySelector(`[data-preview-for="${targetId}"]`);
            const labelSpan = fileInp.closest('.admin-upload-btn')?.querySelector('.admin-upload-label');
            const file = fileInp.files && fileInp.files[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                showToast('Vui lòng chọn tệp hình ảnh hợp lệ (JPG, PNG, WEBP, GIF).', 'error', 'Định dạng không hợp lệ');
                fileInp.value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                showToast('Dung lượng ảnh tối đa là 5MB.', 'error', 'Tệp quá lớn');
                fileInp.value = '';
                return;
            }

            if (img) {
                const objUrl = URL.createObjectURL(file);
                img.src = objUrl;
                img.onload = () => URL.revokeObjectURL(objUrl);
            }
            if (labelSpan) {
                const shortName = file.name.length > 16 ? file.name.slice(0, 13) + '…' : file.name;
                labelSpan.textContent = '✓ ' + shortName;
                fileInp.closest('.admin-upload-btn')?.classList.add('has-file');
            }
        });
    });

    // Trình soạn Lịch trình chi tiết theo từng ngày ngay trong form Tạo / Sửa Tour
    const itinEditor = document.getElementById('tourItineraryEditor');
    const itinList = document.getElementById('tourItineraryList');
    const btnAddItinDay = document.getElementById('btnAddItinDay');
    const btnSyncItinDays = document.getElementById('btnSyncItinDays');
    const tourDaysInput = document.getElementById('tourDaysInput');

    if (itinEditor && itinList) {
        const renumberItinCards = () => {
            const cards = Array.from(itinList.querySelectorAll('[data-itin-card]'));
            cards.forEach((card, idx) => {
                const dayNum = idx + 1;
                const badge = card.querySelector('[data-itin-badge]');
                const hidden = card.querySelector('[data-itin-day-input]');
                if (badge) badge.textContent = `Ngày ${dayNum}`;
                if (hidden) hidden.value = String(dayNum);
            });
        };

        const createItinCard = (dayNum, totalDays) => {
            const mealsDefault = dayNum === 1 ? 'Trưa, Tối' : (totalDays && dayNum === totalDays ? 'Sáng, Trưa' : 'Sáng, Trưa, Tối');
            const accDefault = totalDays && dayNum === totalDays ? 'Về lại điểm đón' : '';
            const card = document.createElement('div');
            card.className = 'admin-itin-card';
            card.setAttribute('data-itin-card', '');
            card.innerHTML =
                `<div class="admin-itin-card-head">`
                + `<span class="admin-itin-badge" data-itin-badge>Ngày ${dayNum}</span>`
                + `<input type="hidden" name="itinerary_days[]" value="${dayNum}" data-itin-day-input>`
                + `<button type="button" class="admin-itin-remove" data-itin-remove title="Xóa ngày này">× Xóa ngày</button>`
                + `</div>`
                + `<div class="admin-itin-grid">`
                + `<div class="admin-itin-title-col"><input name="itinerary_titles[]" value="" placeholder="Tiêu đề ngày (VD: Đón sân bay – Tham quan điểm nổi bật)"></div>`
                + `<div><input name="itinerary_meals[]" list="tikaMealOptions" value="${mealsDefault}" placeholder="Bữa ăn (VD: Sáng, Trưa, Tối)"></div>`
                + `<div><input name="itinerary_accommodations[]" value="${accDefault}" placeholder="Lưu trú (VD: Khách sạn 4* trung tâm)"></div>`
                + `<div class="admin-itin-desc-col"><textarea name="itinerary_descriptions[]" rows="2" placeholder="Mô tả chi tiết các hoạt động sáng, trưa, chiều, tối của ngày này..."></textarea></div>`
                + `</div>`;
            return card;
        };

        const isCardEmpty = (card) => {
            const title = (card.querySelector('input[name="itinerary_titles[]"]')?.value || '').trim();
            const desc = (card.querySelector('textarea[name="itinerary_descriptions[]"]')?.value || '').trim();
            return title === '' && desc === '';
        };

        const syncCardsToDays = (targetDays) => {
            const clamped = Math.max(1, Math.min(30, parseInt(targetDays || '1', 10) || 1));
            let cards = Array.from(itinList.querySelectorAll('[data-itin-card]'));
            while (cards.length < clamped) {
                const newCard = createItinCard(cards.length + 1, clamped);
                itinList.appendChild(newCard);
                cards.push(newCard);
            }
            while (cards.length > clamped) {
                const last = cards[cards.length - 1];
                if (!isCardEmpty(last)) break;
                last.remove();
                cards.pop();
            }
            renumberItinCards();
        };

        if (btnAddItinDay) {
            btnAddItinDay.addEventListener('click', () => {
                const count = itinList.querySelectorAll('[data-itin-card]').length;
                const card = createItinCard(count + 1, 0);
                itinList.appendChild(card);
                renumberItinCards();
                card.querySelector('input[name="itinerary_titles[]"]')?.focus();
            });
        }

        if (btnSyncItinDays && tourDaysInput) {
            btnSyncItinDays.addEventListener('click', () => {
                syncCardsToDays(tourDaysInput.value);
                showToast(`Đã đồng bộ khung lịch trình theo ${tourDaysInput.value} ngày.`, 'info', 'Lịch trình chi tiết', 2500);
            });
        }

        if (tourDaysInput) {
            tourDaysInput.addEventListener('change', () => {
                syncCardsToDays(tourDaysInput.value);
            });
        }

        itinList.addEventListener('click', (ev) => {
            const btn = ev.target.closest('[data-itin-remove]');
            if (!btn) return;
            const card = btn.closest('[data-itin-card]');
            if (card) {
                card.remove();
                renumberItinCards();
            }
        });
    }

    // Tự động cuộn mục đang hoạt động vào tầm nhìn trong thanh quản trị có cuộn riêng
    const adminSideNav = document.getElementById('adminSideNav');
    if (adminSideNav) {
        const activeLink = adminSideNav.querySelector('a.active');
        if (activeLink) {
            requestAnimationFrame(() => {
                activeLink.scrollIntoView({ block: 'nearest', behavior: 'instant' });
            });
        }
    }

    // Tab chuyển đổi báo cáo chuyên sâu & Tooltip tương tác trên biểu đồ doanh thu (/admin/reports)
    const reportTabsRoot = document.getElementById('reportDetailTabs');
    if (reportTabsRoot) {
        const tabs = Array.from(reportTabsRoot.querySelectorAll('[data-report-tab]'));
        const panes = Array.from(reportTabsRoot.querySelectorAll('[data-report-pane]'));
        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const target = tab.dataset.reportTab;
                tabs.forEach((t) => t.classList.toggle('is-active', t === tab));
                panes.forEach((p) => {
                    const show = p.dataset.reportPane === target;
                    p.classList.toggle('is-active', show);
                    p.hidden = !show;
                });
            });
        });
    }

    const comboStage = document.getElementById('reportComboStage');
    const comboTip = document.getElementById('reportComboTooltip');
    if (comboStage && comboTip) {
        comboStage.querySelectorAll('.report-bar-hit').forEach((el) => {
            const showTip = (ev) => {
                const rect = comboStage.getBoundingClientRect();
                const left = Math.max(96, Math.min(rect.width - 96, ev.clientX - rect.left));
                const top = Math.max(70, ev.clientY - rect.top - 10);
                comboTip.style.left = `${left}px`;
                comboTip.style.top = `${top}px`;
                comboTip.innerHTML =
                    `<strong>Tháng ${el.dataset.tipMonth || ''}</strong>`
                    + `<div>Doanh thu: <b>${el.dataset.tipRev || ''}</b></div>`
                    + `<div>Khối lượng: ${el.dataset.tipOrders || ''} · ${el.dataset.tipGuests || ''}</div>`
                    + `<div>Giảm khuyến mãi: ${el.dataset.tipDisc || ''}</div>`;
                comboTip.hidden = false;
            };
            el.addEventListener('mouseenter', showTip);
            el.addEventListener('mousemove', showTip);
            el.addEventListener('mouseleave', () => { comboTip.hidden = true; });
        });
    }
});
