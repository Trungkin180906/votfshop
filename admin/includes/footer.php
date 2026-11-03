    </main>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body p-4 text-center">
                <div class="fs-1 text-danger mb-2"><i class="bi bi-exclamation-circle"></i></div>
                <p class="mb-0" data-confirm-text>Bạn chắc chắn?</p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Không</button>
                <button type="button" class="btn btn-danger" data-confirm-ok>Đồng ý</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="toastArea" aria-live="polite">
    <?php foreach (get_flashes() as $f): ?>
        <div class="toast align-items-center text-bg-<?= e($f['type']) ?> border-0" role="status" data-flash>
            <div class="d-flex">
                <div class="toast-body"><?= e($f['message']) ?></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>window.APP = { base: <?= json_encode(BASE_URL) ?>, csrf: <?= json_encode(csrf_token()) ?> };</script>
<script src="<?= asset('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<?php if (!empty($useEditor)): ?>
    <script src="<?= asset('vendor/tinymce/tinymce.min.js') ?>"></script>
<?php endif; ?>
<?php if (!empty($useChart)): ?>
    <script src="<?= asset('vendor/chartjs/chart.umd.min.js') ?>"></script>
<?php endif; ?>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/admin.js') ?>"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
