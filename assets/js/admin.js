/* =====================================================================
   VOLTSHOP - JavaScript trang quản trị
   ===================================================================== */
(function () {
    'use strict';

    // Trình soạn thảo TinyMCE cho các ô có class .js-editor
    if (window.tinymce && document.querySelector('textarea.js-editor')) {
        tinymce.init({
            selector: 'textarea.js-editor',
            license_key: 'gpl',
            language: 'vi',
            language_url: APP.base + 'assets/vendor/tinymce/langs/vi.js',
            height: 460,
            menubar: false,
            promotion: false,
            branding: false,
            plugins: 'advlist autolink lists link image table code fullscreen wordcount searchreplace preview',
            toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table blockquote | removeformat | preview code fullscreen',
            block_formats: 'Đoạn văn=p; Tiêu đề 2=h2; Tiêu đề 3=h3; Trích dẫn=blockquote',
            content_style: "body { font-family: 'Be Vietnam Pro', system-ui, sans-serif; font-size: 16px; line-height: 1.7; color: #141b2d; } img { max-width: 100%; height: auto; } blockquote { border-left: 3px solid #1844f5; margin-left: 0; padding-left: 1rem; color: #5b6964; }",
            relative_urls: false,
            convert_urls: false,
            // Upload ảnh chèn trong bài viết lên server
            images_upload_handler: function (blobInfo) {
                var fd = new FormData();
                fd.append('file', blobInfo.blob(), blobInfo.filename());
                return fetch(APP.base + 'admin/upload-editor.php', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-Token': APP.csrf, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (!res.location) throw new Error(res.message || 'Upload ảnh thất bại');
                    return res.location;
                });
            }
        });
    }

    // Vùng kéo thả ảnh
    document.querySelectorAll('.drop-zone').forEach(function (zone) {
        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function () { zone.classList.add('dragover'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function () { zone.classList.remove('dragover'); });
        });
        var input = zone.querySelector('input[type=file]');
        var label = zone.querySelector('[data-count]');
        if (input && label) {
            input.addEventListener('change', function () {
                label.textContent = input.files.length ? 'Đã chọn ' + input.files.length + ' ảnh' : label.getAttribute('data-count');
            });
        }
    });


    // Xem trước ảnh trước khi tải lên
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        var box = document.querySelector(input.getAttribute('data-preview'));
        if (!box) return;
        input.addEventListener('change', function () {
            box.innerHTML = '';
            Array.prototype.slice.call(input.files).forEach(function (f) {
                if (!/^image\//.test(f.type)) return;
                var img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.alt = f.name;
                box.appendChild(img);
            });
        });
    });

    // Danh sách dòng động (biến thể, thông số, sản phẩm flash sale)
    var rowSeq = 1000;
    document.addEventListener('click', function (e) {
        var add = e.target.closest('[data-add-row]');
        if (add) {
            var name = add.getAttribute('data-add-row');
            var tpl = document.querySelector('template[data-template="' + name + '"]');
            var list = document.querySelector('[data-repeater="' + name + '"]');
            if (tpl && list) {
                list.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, String(rowSeq++)));
                var first = list.lastElementChild.querySelector('input:not([type=hidden]), select');
                if (first) first.focus();
            }
            return;
        }
        var rm = e.target.closest('[data-remove-row]');
        if (rm) {
            var row = rm.closest('[data-row]');
            var parent = row.parentNode;
            if (parent.querySelectorAll('[data-row]').length > 1) row.remove();
            else row.querySelectorAll('input:not([type=hidden]):not([type=color])').forEach(function (i) { i.value = ''; });
        }
    });

    // Bật/tắt nhanh (công tắc trạng thái) -> tự gửi form
    document.querySelectorAll('form.js-toggle input[type=checkbox]').forEach(function (cb) {
        cb.addEventListener('change', function () { cb.form.submit(); });
    });

    // Đánh dấu ảnh chính trong form sản phẩm
    document.querySelectorAll('input[name=primary_image]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.image-tile').forEach(function (t) { t.classList.remove('is-primary'); });
            radio.closest('.image-tile').classList.add('is-primary');
        });
    });
})();
