document.addEventListener('DOMContentLoaded', () => {
  const searchButton = document.querySelector('.search-button');
  const search = document.getElementById('site-search');
  const menuButton = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.main-nav');
  const headerInner = document.querySelector('.header-inner');

  // Phone menu: a full panel under the header bar; the page behind it does not scroll.
  function setMenu(open) {
    if (!menuButton || !nav) return;
    if (open && headerInner) document.documentElement.style.setProperty('--ht-nav-top', Math.round(headerInner.getBoundingClientRect().bottom) + 'px');
    nav.classList.toggle('is-open', open);
    document.body.classList.toggle('ht-nav-open', open);
    menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
    menuButton.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    if (open && search && search.classList.contains('is-open')) { search.classList.remove('is-open'); searchButton.setAttribute('aria-expanded', 'false'); }
  }

  if (searchButton && search) {
    searchButton.addEventListener('click', () => {
      const open = search.classList.toggle('is-open');
      searchButton.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        const input = search.querySelector('input');
        if (input) setTimeout(() => input.focus(), 100);
      }
    });
  }

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (search && search.classList.contains('is-open')) { search.classList.remove('is-open'); searchButton.setAttribute('aria-expanded', 'false'); searchButton.focus(); }
    if (nav && nav.classList.contains('is-open')) { setMenu(false); menuButton.focus(); }
  });

  if (menuButton && nav) {
    menuButton.addEventListener('click', () => setMenu(!nav.classList.contains('is-open')));
    nav.addEventListener('click', (event) => { if (event.target.closest('a')) setMenu(false); });
    window.addEventListener('resize', () => { if (window.innerWidth > 1050 && nav.classList.contains('is-open')) setMenu(false); });
  }

  // On phones the contents list starts closed so the article comes first.
  if (window.matchMedia('(max-width: 980px)').matches) {
    document.querySelectorAll('.ht-toc').forEach((el) => el.removeAttribute('open'));
  }
});
