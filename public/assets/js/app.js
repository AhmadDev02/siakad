document.addEventListener('DOMContentLoaded', () => {
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Light / Dark Theme Toggle (persisted in localStorage, synchronized across tabs)
  const applyThemeUI = (theme) => {
    const isDark = theme === 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      const label = btn.querySelector('[data-theme-label]');
      const sunIcon = btn.querySelector('[data-icon-sun]');
      const moonIcon = btn.querySelector('[data-icon-moon]');
      if (label) {
        label.textContent = isDark ? 'Terang' : 'Gelap';
      }
      if (sunIcon) {
        sunIcon.style.display = isDark ? 'block' : 'none';
      }
      if (moonIcon) {
        moonIcon.style.display = isDark ? 'none' : 'block';
      }
    });
  };

  const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
  applyThemeUI(currentTheme);

  document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      localStorage.setItem('siakad_theme', next);
      applyThemeUI(next);
    });
  });

  // Scroll reveal for landing sections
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
      { threshold: 0.08 }
    );
    reveals.forEach((el) => observer.observe(el));
  }

  // Interactive Hero Showcase Tabs
  const showcaseTabs = document.querySelectorAll('[data-showcase-tab]');
  const showcaseSlides = document.querySelectorAll('[data-showcase-slide]');
  if (showcaseTabs.length && showcaseSlides.length) {
    showcaseTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const target = tab.getAttribute('data-showcase-tab');
        showcaseTabs.forEach((t) => {
          const active = t === tab;
          t.classList.toggle('is-active', active);
          t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        showcaseSlides.forEach((slide) => {
          slide.classList.toggle('is-active', slide.getAttribute('data-showcase-slide') === target);
        });
      });
    });
  }

  // Pause / Play control for continuous ticker motion (accessibility)
  const tickerTrack = document.querySelector('[data-ticker-track]');
  const tickerToggle = document.querySelector('[data-ticker-toggle]');
  if (tickerTrack && tickerToggle) {
    tickerToggle.addEventListener('click', () => {
      const paused = tickerTrack.classList.toggle('is-paused');
      tickerToggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
      tickerToggle.textContent = paused ? 'Putar' : 'Jeda';
    });
  }

  // Mobile sidebar drawer for dashboard & /admin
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

  // Mobile public navigation menu toggle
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

  // Dialog open/close with Escape support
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

  // Audit log JSON detail modal population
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

  // Zoom mode switcher (API vs Manual URL)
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

  // Confirm destructive deletions before submitting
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
