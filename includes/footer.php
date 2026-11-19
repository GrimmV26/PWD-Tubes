<?php
/** Penutup halaman: elemen toast sakuga + pesan flash sukses. */
$__toasts = $__toasts ?? [];
$layout   = $layout ?? 'app';
?>
<?php if ($layout !== 'game'): ?>
</main>
<?php endif; ?>
<sakuga-toast id="toast" class="toast-pos"></sakuga-toast>
<script>window.__FLASH = <?= json_encode($__toasts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
</body>
</html>
