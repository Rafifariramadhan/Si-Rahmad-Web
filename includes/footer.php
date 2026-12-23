<?php
/**
 * Komponen Footer Reusable (Toast, Script Global, Penutup HTML).
 */
?>
    </div><!-- /.desktop-shell-container -->
</main>

<!-- Global Toast Container -->
<div id="globalToast" class="fixed bottom-20 left-4 right-4 z-50 transform translate-y-24 opacity-0 pointer-events-none transition-all duration-300 flex justify-center">
    <div class="px-4 py-2.5 rounded-full bg-[#1a2234] border border-white/10 text-white shadow-2xl flex items-center gap-2 text-xs font-semibold">
        <span id="globalToastIcon" class="material-symbols-outlined text-[18px] text-emerald-400">check_circle</span>
        <span id="globalToastMsg">Berhasil diproses.</span>
    </div>
</div>

<?php include __DIR__ . '/sidebar.php'; ?>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
<?php endif; ?>
</body>
</html>

