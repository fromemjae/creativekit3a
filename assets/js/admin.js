'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const shell   = document.getElementById('admin-shell');
  const menuBtn = document.getElementById('admin-menu-btn');
  const overlay = document.getElementById('admin-sidebar-overlay');
  if (!shell || !menuBtn) return;

  const DESKTOP = window.matchMedia('(min-width: 1025px)');

  const setOpen = (open) => {
    shell.classList.toggle('sidebar-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    sync();
  };

  const setCollapsed = (collapsed) => {
    shell.classList.toggle('sidebar-collapsed', collapsed);
    try { localStorage.setItem('ck_staff_side_collapsed', collapsed ? '1' : '0'); } catch (_) {}
    sync();
  };

  function sync() {
    const label = DESKTOP.matches
      ? (shell.classList.contains('sidebar-collapsed') ? 'Expand navigation' : 'Collapse navigation')
      : 'Open navigation';
    const expanded = DESKTOP.matches ? !shell.classList.contains('sidebar-collapsed') : shell.classList.contains('sidebar-open');
    menuBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    menuBtn.setAttribute('aria-label', label);
    menuBtn.title = label;
  }

  menuBtn.addEventListener('click', () => {
    if (DESKTOP.matches) setCollapsed(!shell.classList.contains('sidebar-collapsed'));
    else setOpen(!shell.classList.contains('sidebar-open'));
  });
  overlay?.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && shell.classList.contains('sidebar-open')) setOpen(false); });
  shell.querySelectorAll('.admin-nav-link').forEach((link) => link.addEventListener('click', () => { if (!DESKTOP.matches) setOpen(false); }));
  DESKTOP.addEventListener('change', () => { if (shell.classList.contains('sidebar-open')) setOpen(false); else sync(); });
  sync();
});
