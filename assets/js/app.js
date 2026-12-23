// Global UI interactions for SiRahmat Portal
window.SiRahmat = (function () {
  function showToast(message, type = 'success') {
    const toast = document.getElementById('globalToast');
    const toastMsg = document.getElementById('globalToastMsg');
    const toastIcon = document.getElementById('globalToastIcon');
    if (!toast || !toastMsg) return;

    toastMsg.textContent = message;
    if (toastIcon) {
      if (type === 'error') {
        toastIcon.textContent = 'error';
        toastIcon.className = 'material-symbols-outlined text-[18px] text-rose-400';
      } else if (type === 'warning') {
        toastIcon.textContent = 'warning';
        toastIcon.className = 'material-symbols-outlined text-[18px] text-amber-400';
      } else {
        toastIcon.textContent = 'check_circle';
        toastIcon.className = 'material-symbols-outlined text-[18px] text-emerald-400';
      }
    }

    toast.classList.remove('translate-y-24', 'opacity-0', 'pointer-events-none');
    toast.classList.add('translate-y-0', 'opacity-100');

    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => {
      toast.classList.add('translate-y-24', 'opacity-0', 'pointer-events-none');
      toast.classList.remove('translate-y-0', 'opacity-100');
    }, 3200);
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('hidden', 'opacity-0', 'pointer-events-none');
    el.classList.add('flex', 'opacity-100', 'pointer-events-auto');
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('hidden', 'opacity-0', 'pointer-events-none');
    el.classList.remove('flex', 'opacity-100', 'pointer-events-auto');
  }

  function toggleDropdown(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.toggle('hidden');
  }

  // Live countdown timers for elements with data-countdown-target (ISO datetime)
  function initCountdowns() {
    const els = document.querySelectorAll('[data-countdown-target]');
    if (!els.length) return;

    function updateAll() {
      const now = Date.now();
      els.forEach((el) => {
        const targetStr = el.getAttribute('data-countdown-target');
        if (!targetStr) return;
        const target = new Date(targetStr.replace(' ', 'T')).getTime();
        const diff = target - now;
        if (isNaN(target)) return;

        if (diff <= 0) {
          const lateMins = Math.floor(Math.abs(diff) / 60000);
          const lateHours = Math.floor(lateMins / 60);
          const remMins = lateMins % 60;
          el.textContent = lateHours > 0
            ? `Terlambat ${lateHours} Jam ${remMins} Menit`
            : `Terlambat ${remMins} Menit`;
          el.classList.add('text-rose-400');
          return;
        }
        const totalMins = Math.floor(diff / 60000);
        const days = Math.floor(totalMins / 1440);
        const hours = Math.floor((totalMins % 1440) / 60);
        const mins = totalMins % 60;
        if (days > 0) {
          el.textContent = `${days} Hari ${String(hours).padStart(2, '0')} Jam ${String(mins).padStart(2, '0')} Menit`;
        } else {
          el.textContent = `${String(hours).padStart(2, '0')} Jam ${String(mins).padStart(2, '0')} Menit`;
        }
      });
    }

    updateAll();
    setInterval(updateAll, 30000);
  }

  document.addEventListener('DOMContentLoaded', () => {
    initCountdowns();

    // Close dropdowns when clicking outside
    document.addEventListener('click', (e) => {
      const profileWrap = document.getElementById('accountDropdownWrap');
      const profileMenu = document.getElementById('accountDropdownMenu');
      if (profileWrap && profileMenu && !profileWrap.contains(e.target)) {
        profileMenu.classList.add('hidden');
      }
    });
  });

  return { showToast, openModal, closeModal, toggleDropdown };
})();

