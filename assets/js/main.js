/* =====================================================================
   VOLTSHOP - JavaScript trang cửa hàng (không dùng thư viện ngoài Bootstrap)
   ===================================================================== */
(function () {
    'use strict';
    var APP = window.APP || { base: '/', csrf: '' };
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var money = function (n) { return Number(n).toLocaleString('vi-VN') + 'đ'; };

    /* ---------- Gọi API nội bộ (kèm CSRF) ---------- */
    function api(path, data) {
        var fd = new FormData();
        Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
        fd.append('_token', APP.csrf);
        return fetch(APP.base + path, {
            method: 'POST', body: fd, credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': APP.csrf }
        }).then(function (r) {
            return r.json().catch(function () { return { ok: false, message: 'Có lỗi xảy ra, vui lòng thử lại.' }; });
        });
    }

    /* ---------- Thông báo nhỏ (toast) ---------- */
    function toast(message, type) {
        var area = $('#toastArea');
        if (!area || !window.bootstrap) return;
        var el = document.createElement('div');
        el.className = 'toast align-items-center border-0 toast-' + (type || 'success');
        el.setAttribute('role', 'status');
        el.innerHTML = '<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button></div>';
        el.querySelector('.toast-body').textContent = message;
        area.appendChild(el);
        var t = new bootstrap.Toast(el, { delay: 3200 });
        el.addEventListener('hidden.bs.toast', function () { el.remove(); });
        t.show();
    }
    window.voltToast = toast;
    $$('[data-flash]').forEach(function (el) { new bootstrap.Toast(el, { delay: 4500 }).show(); });

    /* ---------- Hộp thoại xác nhận (thay cho confirm()) ---------- */
    var confirmModalEl = $('#confirmModal');
    function askConfirm(text, onOk) {
        if (!confirmModalEl || !window.bootstrap) { onOk(); return; }
        $('[data-confirm-text]', confirmModalEl).textContent = text;
        var modal = bootstrap.Modal.getOrCreateInstance(confirmModalEl);
        var okBtn = $('[data-confirm-ok]', confirmModalEl);
        var handler = function () { okBtn.removeEventListener('click', handler); modal.hide(); onOk(); };
        okBtn.addEventListener('click', handler);
        confirmModalEl.addEventListener('hidden.bs.modal', function () { okBtn.removeEventListener('click', handler); }, { once: true });
        modal.show();
    }
    window.voltConfirm = askConfirm;
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.matches('[data-confirm]') && !form.dataset.confirmed) {
            e.preventDefault();
            askConfirm(form.getAttribute('data-confirm'), function () { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); });
        }
    });

    /* ---------- Menu Danh mục trên header ---------- */
    var megaBtn = $('[data-mega-toggle]');
    var mega = $('#megaMenu');
    if (megaBtn && mega) {
        var closeMega = function () { mega.hidden = true; megaBtn.setAttribute('aria-expanded', 'false'); };
        megaBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = mega.hidden;
            mega.hidden = !open;
            megaBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) { if (!mega.contains(e.target)) closeMega(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMega(); });
    }

    /* ---------- Gợi ý tìm kiếm ---------- */
    $$('[data-search]').forEach(function (form) {
        var input = form.querySelector('input[name=q]');
        var box = form.querySelector('[data-suggest]');
        var timer, lastQ = '', active = -1;
        function render(res, q) {
            if (!res.items || !res.items.length) {
                box.innerHTML = '<div class="suggest-empty">Không tìm thấy sản phẩm phù hợp với “' + escapeHtml(q) + '”.</div>';
            } else {
                box.innerHTML = '<div class="suggest-head">Sản phẩm gợi ý</div>' + res.items.map(function (p) {
                    return '<a href="' + p.url + '"><img src="' + p.image + '" alt=""><span><strong>' + escapeHtml(p.name) + '</strong>' +
                        '<span class="price">' + money(p.price) + (p.original > p.price ? '<s>' + money(p.original) + '</s>' : '') + '</span></span></a>';
                }).join('') + '<a class="suggest-all" href="' + APP.base + 'products.php?q=' + encodeURIComponent(q) + '">Xem tất cả kết quả cho “' + escapeHtml(q) + '”</a>';
            }
            box.hidden = false;
            active = -1;
        }
        input.addEventListener('input', function () {
            var q = input.value.trim();
            clearTimeout(timer);
            if (q.length < 2) { box.hidden = true; return; }
            timer = setTimeout(function () {
                if (q === lastQ) { box.hidden = false; return; }
                lastQ = q;
                fetch(APP.base + 'api/search.php?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); }).then(function (res) { if (input.value.trim() === q) render(res, q); });
            }, 220);
        });
        input.addEventListener('keydown', function (e) {
            var links = $$('a', box);
            if (box.hidden || !links.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
                links.forEach(function (l, i) { l.classList.toggle('is-active', i === active); });
            } else if (e.key === 'Enter' && active >= 0) {
                e.preventDefault(); links[active].click();
            } else if (e.key === 'Escape') { box.hidden = true; }
        });
        document.addEventListener('click', function (e) { if (!form.contains(e.target)) box.hidden = true; });
    });
    function escapeHtml(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    /* ---------- Banner trượt ---------- */
    $$('[data-slider]').forEach(function (slider) {
        var track = $('.hero-track', slider);
        var slides = $$('.hero-slide', slider);
        var tabs = $$('[data-go]', slider);
        var i = 0, timer, n = slides.length, startX = null;
        if (n < 2) return;
        function go(k) {
            i = (k + n) % n;
            track.style.transform = 'translateX(' + (-100 * i) + '%)';
            tabs.forEach(function (t, j) { t.classList.toggle('is-active', j === i); t.setAttribute('aria-selected', j === i ? 'true' : 'false'); });
            var tab = tabs[i];
            if (tab && tab.parentNode.scrollWidth > tab.parentNode.clientWidth) tab.parentNode.scrollTo({ left: tab.offsetLeft - 40, behavior: 'smooth' });
        }
        function play() { stop(); if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(function () { go(i + 1); }, 5000); }
        function stop() { clearInterval(timer); }
        tabs.forEach(function (t) { t.addEventListener('click', function () { go(+t.dataset.go); play(); }); });
        var prev = $('[data-prev]', slider), next = $('[data-next]', slider);
        prev && prev.addEventListener('click', function () { go(i - 1); play(); });
        next && next.addEventListener('click', function () { go(i + 1); play(); });
        slider.addEventListener('mouseenter', stop);
        slider.addEventListener('mouseleave', play);
        slider.addEventListener('focusin', stop);
        track.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; stop(); }, { passive: true });
        track.addEventListener('touchend', function (e) {
            if (startX === null) return;
            var dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 40) go(i + (dx < 0 ? 1 : -1));
            startX = null; play();
        });
        play();
    });

    /* ---------- Dải sản phẩm cuộn ngang ---------- */
    $$('.rail-wrap').forEach(function (wrap) {
        var rail = $('[data-rail]', wrap);
        var prev = $('[data-rail-prev]', wrap), next = $('[data-rail-next]', wrap);
        if (!rail || !prev || !next) return;
        function update() {
            prev.disabled = rail.scrollLeft <= 4;
            next.disabled = rail.scrollLeft + rail.clientWidth >= rail.scrollWidth - 4;
        }
        prev.addEventListener('click', function () { rail.scrollBy({ left: -rail.clientWidth * .8 }); });
        next.addEventListener('click', function () { rail.scrollBy({ left: rail.clientWidth * .8 }); });
        rail.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });

    /* ---------- Đồng hồ đếm ngược ---------- */
    var counters = $$('[data-countdown]');
    if (counters.length) {
        var tick = function () {
            var now = Math.floor(Date.now() / 1000);
            counters.forEach(function (el) {
                var left = Math.max(0, parseInt(el.dataset.countdown, 10) - now - (window.APP_TIME_OFFSET || 0));
                var h = Math.floor(left / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
                var pad = function (v) { return (v < 10 ? '0' : '') + v; };
                el.querySelector('[data-h]').textContent = pad(h);
                el.querySelector('[data-m]').textContent = pad(m);
                el.querySelector('[data-s]').textContent = pad(s);
                if (left === 0 && !el.dataset.reloaded && el.hasAttribute('data-reload')) { el.dataset.reloaded = 1; setTimeout(function () { location.reload(); }, 1500); }
            });
        };
        tick();
        setInterval(tick, 1000);
    }

    /* ---------- Sao chép mã giảm giá ---------- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-copy]');
        if (!btn) return;
        var code = btn.getAttribute('data-copy');
        var done = function () {
            btn.classList.add('is-copied');
            toast('Đã sao chép mã ' + code + '. Dán mã ở bước giỏ hàng nhé!', 'success');
            setTimeout(function () { btn.classList.remove('is-copied'); }, 1800);
        };
        if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(code).then(done, done);
        else {
            var ta = document.createElement('textarea'); ta.value = code; document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); } catch (err) { /* bỏ qua */ }
            ta.remove(); done();
        }
    });

    /* ---------- Yêu thích ---------- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-wish');
        if (!btn) return;
        e.preventDefault();
        if (!APP.loggedIn) { location.href = APP.base + 'login.php?redirect=' + encodeURIComponent(location.pathname + location.search); return; }
        btn.disabled = true;
        api('api/wishlist.php', { product_id: btn.dataset.id }).then(function (res) {
            btn.disabled = false;
            if (!res.ok) { toast(res.message, 'danger'); return; }
            $$('.js-wish[data-id="' + btn.dataset.id + '"]').forEach(function (b) {
                b.classList.toggle('is-on', res.added);
                b.setAttribute('aria-pressed', res.added ? 'true' : 'false');
                var icon = b.querySelector('i');
                icon.className = 'bi bi-heart' + (res.added ? '-fill' : '');
                var label = b.querySelector('[data-wish-label]');
                if (label) label.textContent = res.added ? 'Đã thích' : 'Yêu thích';
            });
            toast(res.message, 'success');
            if (!res.added && btn.closest('[data-remove-on-unwish]')) btn.closest('.pcard').remove();
        });
    });

    /* ---------- So sánh ---------- */
    function compareAction(data, btn) {
        return api('api/compare.php', data).then(function (res) {
            if (!res.ok) { toast(res.message, 'warning'); return res; }
            var bar = $('[data-compare-bar]');
            if (bar) { bar.innerHTML = res.html; bar.hidden = res.ids.length === 0; }
            $$('.js-compare').forEach(function (b) {
                var on = res.ids.indexOf(parseInt(b.dataset.id, 10)) !== -1;
                b.classList.toggle('is-on', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            if (res.message) toast(res.message, 'success');
            return res;
        });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-compare');
        if (btn) { e.preventDefault(); compareAction({ action: 'toggle', product_id: btn.dataset.id }, btn); return; }
        var rm = e.target.closest('.js-compare-remove');
        if (rm) {
            e.preventDefault();
            compareAction({ action: 'remove', product_id: rm.dataset.id }).then(function () { if (document.body.classList.contains('page-compare')) location.reload(); });
            return;
        }
        if (e.target.closest('.js-compare-clear')) {
            compareAction({ action: 'clear' }).then(function () { if (document.body.classList.contains('page-compare')) location.reload(); });
        }
    });

    /* ---------- Thêm vào giỏ (AJAX) ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches('.js-add-cart')) return;
        var submitter = e.submitter;
        if (submitter && submitter.name === 'buy_now') return; // Mua ngay: gửi form bình thường để chuyển trang
        e.preventDefault();
        var data = {};
        new FormData(form).forEach(function (v, k) { data[k] = v; });
        data.action = 'add';
        if (!data.variant_id) { toast('Vui lòng chọn phiên bản và màu sắc.', 'warning'); return; }
        api('cart-action.php', data).then(function (res) {
            if (!res.ok) { toast(res.message, 'danger'); return; }
            setCartCount(res.count);
            toast(res.message, 'success');
        });
    });
    function setCartCount(n) {
        $$('[data-cart-count]').forEach(function (b) {
            b.textContent = n; b.hidden = !n;
            b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump');
        });
    }

    /* ---------- Ô số lượng ---------- */
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-qty]');
        if (!b) return;
        var input = b.parentNode.querySelector('input');
        var max = parseInt(input.max || '99', 10), min = parseInt(input.min || '1', 10);
        var v = Math.min(max, Math.max(min, (parseInt(input.value, 10) || 1) + parseInt(b.dataset.qty, 10)));
        if (String(v) !== input.value) { input.value = v; input.dispatchEvent(new Event('change', { bubbles: true })); }
    });
    $$('form[data-autosubmit]').forEach(function (f) {
        var t;
        f.addEventListener('change', function () { clearTimeout(t); t = setTimeout(function () { f.submit(); }, 350); });
    });

    /* ---------- Hiện / ẩn mật khẩu, điền tài khoản dùng thử ---------- */
    document.addEventListener('click', function (e) {
        var t = e.target.closest('.password-toggle');
        if (t) {
            var input = t.parentNode.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            t.innerHTML = '<i class="bi bi-eye' + (show ? '-slash' : '') + '"></i>';
            t.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        }
        var d = e.target.closest('[data-demo-email]');
        if (d) {
            $('#email').value = d.dataset.demoEmail;
            $('#password').value = d.dataset.demoPass;
            $('#email').closest('form').requestSubmit();
        }
    });

    /* ---------- Lên đầu trang ---------- */
    var toTop = $('[data-to-top]');
    if (toTop) {
        window.addEventListener('scroll', function () { toTop.hidden = window.scrollY < 700; }, { passive: true });
        toTop.addEventListener('click', function () { window.scrollTo({ top: 0 }); });
    }

    /* ---------- Bộ lọc trên mobile ---------- */
    var filters = $('[data-filters]');
    if (filters) {
        var backdrop;
        var close = function () { filters.classList.remove('is-open'); backdrop && backdrop.remove(); backdrop = null; };
        $$('[data-filters-open]').forEach(function (b) {
            b.addEventListener('click', function () {
                filters.classList.add('is-open');
                backdrop = document.createElement('div'); backdrop.className = 'filters-backdrop';
                backdrop.addEventListener('click', close);
                document.body.appendChild(backdrop);
            });
        });
        $$('[data-filters-close]').forEach(function (b) { b.addEventListener('click', close); });
        // chọn hãng / tiêu chí -> tự gửi form trên desktop
        filters.addEventListener('change', function (e) {
            if (window.innerWidth >= 992 && e.target.matches('input[type=checkbox], input[type=radio]')) filters.querySelector('form').submit();
        });
    }

    /* ================= TRANG CHI TIẾT SẢN PHẨM ================= */
    var pd = $('[data-product]');
    if (pd) {
        var variants = JSON.parse($('#variantData').textContent);
        var versions = [], colors = [];
        variants.forEach(function (v) {
            if (versions.indexOf(v.version) === -1) versions.push(v.version);
        });
        var state = { version: null, color: null };
        var first = variants.filter(function (v) { return v.stock > 0; })[0] || variants[0];
        state.version = first.version; state.color = first.color;
        var input = $('[name=variant_id]', pd);

        function current() {
            return variants.filter(function (v) { return v.version === state.version && v.color === state.color; })[0]
                || variants.filter(function (v) { return v.version === state.version; })[0];
        }
        function renderColors() {
            var wrap = $('[data-colors]', pd);
            if (!wrap) return;
            var list = variants.filter(function (v) { return v.version === state.version; });
            if (!list.some(function (v) { return v.color === state.color; })) {
                var avail = list.filter(function (v) { return v.stock > 0; })[0] || list[0];
                state.color = avail.color;
            }
            wrap.innerHTML = list.map(function (v) {
                return '<button type="button" class="opt opt-color' + (v.color === state.color ? ' is-active' : '') + (v.stock > 0 ? '' : ' is-disabled') +
                    '" data-color="' + escapeHtml(v.color) + '" aria-pressed="' + (v.color === state.color) + '">' +
                    '<i class="swatch" style="background:' + (v.hex || '#ccc') + '"></i><span><strong>' + escapeHtml(v.color || 'Mặc định') + '</strong><small>' + money(v.price) + '</small></span></button>';
            }).join('');
        }
        function update() {
            $$('[data-version]', pd).forEach(function (b) {
                var on = b.dataset.version === state.version;
                b.classList.toggle('is-active', on); b.setAttribute('aria-pressed', on);
            });
            renderColors();
            var v = current();
            input.value = v.id;
            $$('[data-price-now]').forEach(function (el) { el.textContent = money(v.price); });
            $$('[data-price-was]').forEach(function (el) { el.textContent = v.original > v.price ? money(v.original) : ''; el.hidden = !(v.original > v.price); });
            $$('[data-price-pct]').forEach(function (el) { el.textContent = '-' + v.percent + '%'; el.hidden = !v.percent; });
            var note = $('[data-stock]', pd);
            var qty = $('[name=qty]', pd);
            if (qty) { qty.max = Math.max(1, Math.min(10, v.stock)); if (+qty.value > +qty.max) qty.value = qty.max; }
            if (note) {
                note.className = 'stock-note' + (v.stock <= 0 ? ' is-out' : (v.stock <= 5 ? ' is-low' : ''));
                note.innerHTML = v.stock <= 0 ? '<i class="bi bi-x-circle"></i>Phiên bản này tạm hết hàng'
                    : (v.stock <= 5 ? '<i class="bi bi-exclamation-circle"></i>Chỉ còn ' + v.stock + ' sản phẩm' : '<i class="bi bi-check-circle-fill"></i>Còn hàng, giao nhanh 2 giờ');
            }
            $$('[data-buy]').forEach(function (b) { b.disabled = v.stock <= 0; });
            if (window.updateInstallment) window.updateInstallment(v.price);
        }
        pd.addEventListener('click', function (e) {
            var vb = e.target.closest('[data-version]');
            if (vb) { state.version = vb.dataset.version; update(); return; }
            var cb = e.target.closest('[data-color]');
            if (cb) { state.color = cb.dataset.color; update(); }
        });
        update();

        // thư viện ảnh
        var mainImg = $('[data-gallery-main]');
        var thumbs = $$('[data-thumb]');
        var gi = 0;
        function show(k) {
            gi = (k + thumbs.length) % thumbs.length;
            mainImg.src = thumbs[gi].dataset.thumb;
            thumbs.forEach(function (t, j) { t.classList.toggle('is-active', j === gi); });
        }
        thumbs.forEach(function (t, j) { t.addEventListener('click', function () { show(j); }); });
        var gp = $('[data-gallery-prev]'), gn = $('[data-gallery-next]');
        gp && gp.addEventListener('click', function () { show(gi - 1); });
        gn && gn.addEventListener('click', function () { show(gi + 1); });

        // xem thêm mô tả
        var more = $('[data-more]');
        more && more.addEventListener('click', function () {
            var box = more.closest('.pd-desc');
            var open = box.classList.toggle('is-open');
            more.innerHTML = open ? 'Thu gọn <i class="bi bi-chevron-up"></i>' : 'Xem thêm <i class="bi bi-chevron-down"></i>';
        });
        var specMore = $('[data-spec-more]');
        specMore && specMore.addEventListener('click', function () {
            var box = specMore.closest('.spec-short, .spec-full');
            box.classList.toggle('spec-short');
            box.classList.toggle('spec-full');
            specMore.textContent = box.classList.contains('spec-full') ? 'Thu gọn' : 'Xem cấu hình chi tiết';
        });
    }

    /* ---------- Tính trả góp ---------- */
    var inst = $('[data-installment]');
    if (inst) {
        var price = parseInt(inst.dataset.price, 10);
        var calc = function () {
            var pre = parseInt(($('[name=inst_pre]:checked', inst) || {}).value || 30, 10);
            var months = parseInt(($('[name=inst_months]:checked', inst) || {}).value || 6, 10);
            var prepaid = Math.round(price * pre / 100 / 1000) * 1000;
            var loan = price - prepaid;
            var monthly = Math.ceil(loan / months / 1000) * 1000;
            $('[data-inst-price]', inst).textContent = money(price);
            $('[data-inst-pre]', inst).textContent = money(prepaid);
            $('[data-inst-loan]', inst).textContent = money(loan);
            $('[data-inst-monthly]', inst).textContent = money(monthly);
            $('[data-inst-total]', inst).textContent = money(prepaid + monthly * months);
        };
        window.updateInstallment = function (p) { price = p; calc(); };
        inst.addEventListener('change', calc);
        calc();
    }

    /* ---------- Gợi ý mã ở giỏ hàng ---------- */
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-fill-coupon]');
        if (!b) return;
        var input = $('#couponCode');
        if (input) { input.value = b.dataset.fillCoupon; input.form.submit(); }
    });

    /* ---------- Chọn hình thức nhận hàng ở trang thanh toán ---------- */
    var checkout = $('[data-checkout]');
    if (checkout) {
        var sync = function () {
            var store = $('[name=delivery_method]:checked', checkout).value === 'store';
            $('[data-ship-fields]', checkout).hidden = store;
            $('[data-store-fields]', checkout).hidden = !store;
            var addr = $('#address', checkout);
            if (addr) addr.required = !store;
            var fee = store ? 0 : parseInt(checkout.dataset.fee, 10);
            var total = parseInt(checkout.dataset.base, 10) + fee;
            $('[data-ship-fee]').textContent = fee ? money(fee) : 'Miễn phí';
            $('[data-grand-total]').textContent = money(total);
        };
        checkout.addEventListener('change', function (e) { if (e.target.name === 'delivery_method') sync(); });
        sync();
    }

    /* ---------- Xem trước ảnh đại diện ---------- */
    var avatarInput = $('[data-avatar-input]');
    if (avatarInput) {
        avatarInput.addEventListener('change', function () {
            var f = avatarInput.files[0];
            if (!f) return;
            var img = $('[data-avatar-preview]');
            var url = URL.createObjectURL(f);
            if (img.tagName === 'IMG') img.src = url;
            else { var n = document.createElement('img'); n.src = url; n.className = 'avatar'; n.width = n.height = 72; n.style.width = n.style.height = '72px'; n.setAttribute('data-avatar-preview', ''); img.replaceWith(n); }
        });
    }
})();
