document.addEventListener('DOMContentLoaded', () => {
  // Scroll reveal for landing sections; skipped immediately under reduced-motion.
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const reveals = document.querySelectorAll('.reveal');

  if (prefersReduced || !('IntersectionObserver' in window)) {
    reveals.forEach((el) => el.classList.add('is-visible'));
  } else {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1 }
    );
    reveals.forEach((el) => observer.observe(el));
  }

  // Mobile drawer toggle for public navbar and admin/app sidebar.
  const sidebar = document.querySelector('[data-sidebar]');
  const sidebarBtn = document.querySelector('[data-sidebar-toggle]');
  const sidebarClose = document.querySelector('[data-sidebar-close]');

  if (sidebar && sidebarBtn) {
    const setDrawer = (open) => {
      sidebar.classList.toggle('is-open', open);
      sidebarBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!open) {
        sidebarBtn.focus();
      }
    };

    sidebarBtn.addEventListener('click', () => {
      setDrawer(!sidebar.classList.contains('is-open'));
    });

    if (sidebarClose) {
      sidebarClose.addEventListener('click', () => setDrawer(false));
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
        setDrawer(false);
      }
    });
  }

  // Mobile public navigation menu toggle.
  const pubToggle = document.querySelector('[data-public-menu-toggle]');
  const pubDrawer = document.getElementById('public-mobile-menu');
  if (pubToggle && pubDrawer) {
    pubToggle.addEventListener('click', () => {
      const hidden = pubDrawer.hasAttribute('hidden');
      if (hidden) {
        pubDrawer.removeAttribute('hidden');
        pubToggle.setAttribute('aria-expanded', 'true');
      } else {
        pubDrawer.setAttribute('hidden', '');
        pubToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Dialog open/close with native Escape support.
  document.querySelectorAll('[data-open-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-open-dialog');
      const dlg = targetId ? document.getElementById(targetId) : null;
      if (dlg && typeof dlg.showModal === 'function') {
        dlg.showModal();
      }
    });
  });

  document.querySelectorAll('[data-close-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const dlg = btn.closest('dialog');
      if (dlg) {
        dlg.close();
      }
    });
  });

  // Audit log JSON detail modal population.
  const logDialog = document.getElementById('log-detail-dialog');
  const logBefore = document.getElementById('log-before-json');
  const logAfter = document.getElementById('log-after-json');
  const logTitle = document.getElementById('log-detail-title');

  if (logDialog && logBefore && logAfter && logTitle) {
    document.querySelectorAll('[data-log-detail]').forEach((btn) => {
      btn.addEventListener('click', () => {
        logTitle.textContent = btn.getAttribute('data-log-desc') || 'Detail Perubahan';
        logBefore.textContent = formatJsonSafe(btn.getAttribute('data-log-before'));
        logAfter.textContent = formatJsonSafe(btn.getAttribute('data-log-after'));
        logDialog.showModal();
      });
    });
  }

  // Zoom mode switcher (API vs Manual URL).
  const zoomModeSelect = document.getElementById('creation_mode');
  const manualUrlWrap = document.getElementById('manual-url-wrap');
  const manualUrlInput = document.getElementById('join_url');
  if (zoomModeSelect && manualUrlWrap && manualUrlInput) {
    const syncMode = () => {
      const isManual = zoomModeSelect.value === 'manual';
      manualUrlWrap.hidden = !isManual;
      manualUrlInput.required = isManual;
    };
    zoomModeSelect.addEventListener('change', syncMode);
    syncMode();
  }

  // Confirm destructive deletions clearly before submitting.
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  function formatJsonSafe(raw) {
    if (!raw || raw === 'null') {
      return '(Tidak ada data)';
    }
    try {
      return JSON.stringify(JSON.parse(raw), null, 2);
    } catch {
      return raw;
    }
  }
});
