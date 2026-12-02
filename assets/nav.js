/* Persistent desktop sidebar state and mobile off-canvas navigation. */
(() => {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.nav-toggle');
    const sidebar = document.querySelector('.sidebar');
    const shell = document.querySelector('.app-shell');
    const main = document.querySelector('.main-content');
    if (!toggle || !sidebar || !shell || !main) return;

    const storageKey = 'uzimaSidebarState';
    const mobileQuery = window.matchMedia('(max-width: 850px)');
    const glyph = toggle.querySelector('.toggle-glyph');
    let collapsed = false;

    try { collapsed = localStorage.getItem(storageKey) === 'collapsed'; }
    catch (error) { /* Continue without persistence if storage is unavailable. */ }

    const setDesktopState = (isCollapsed) => {
      collapsed = isCollapsed;
      shell.classList.toggle('is-collapsed', isCollapsed);
      sidebar.classList.toggle('collapsed', isCollapsed);
      main.classList.toggle('collapsed', isCollapsed);
      sidebar.classList.remove('mobile-open');
      shell.classList.remove('mobile-menu-open');
      toggle.setAttribute('aria-expanded', String(!isCollapsed));
      toggle.setAttribute('aria-label', isCollapsed ? 'Expand navigation' : 'Collapse navigation');
      toggle.title = isCollapsed ? 'Expand navigation' : 'Collapse navigation';
      if (glyph) glyph.textContent = isCollapsed ? '»' : '☰';
    };

    const setMobileState = (isOpen) => {
      sidebar.classList.toggle('mobile-open', isOpen);
      shell.classList.toggle('mobile-menu-open', isOpen);
      toggle.setAttribute('aria-expanded', String(isOpen));
      toggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
      toggle.title = isOpen ? 'Close navigation' : 'Open navigation';
      if (glyph) glyph.textContent = isOpen ? '×' : '☰';
    };

    const applyViewportState = () => {
      if (mobileQuery.matches) {
        // Mobile always starts closed; the saved desktop preference is retained.
        setMobileState(false);
        sidebar.classList.remove('collapsed');
        main.classList.remove('collapsed');
        shell.classList.remove('is-collapsed');
      } else {
        setDesktopState(collapsed);
      }
    };

    toggle.addEventListener('click', () => {
      if (mobileQuery.matches) {
        setMobileState(!sidebar.classList.contains('mobile-open'));
      } else {
        setDesktopState(!shell.classList.contains('is-collapsed'));
        try { localStorage.setItem(storageKey, collapsed ? 'collapsed' : 'expanded'); }
        catch (error) { /* State still applies for the current page. */ }
      }
    });

    document.addEventListener('click', (event) => {
      if (mobileQuery.matches && sidebar.classList.contains('mobile-open') &&
          !sidebar.contains(event.target) && !toggle.contains(event.target)) {
        setMobileState(false);
      }
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && mobileQuery.matches) setMobileState(false);
    });

    if (typeof mobileQuery.addEventListener === 'function') mobileQuery.addEventListener('change', applyViewportState);
    else mobileQuery.addListener(applyViewportState);
    applyViewportState();
  });
})();
