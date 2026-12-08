(() => {
  const header = document.querySelector('.ansh-site-header');
  const toggle = document.querySelector('.ansh-header-mobile-toggle');
  if (!header || !toggle) return;

  const markActivePage = () => {
    const currentFile = (window.location.pathname.split('/').pop() || 'index.html').toLowerCase();
    const localLinks = [...header.querySelectorAll('.ansh-header-nav a[href]')].filter((link) => {
      const href = link.getAttribute('href') || '';
      return href && !href.startsWith('#') && !href.startsWith('tel:') && !href.startsWith('mailto:') && !/^https?:/i.test(href);
    });

    let propertyPageIsActive = false;
    localLinks.forEach((link) => {
      const hrefFile = (link.getAttribute('href') || '').split('/').pop().split('#')[0].toLowerCase();
      const isActive = hrefFile === currentFile || (currentFile === '' && hrefFile === 'index.html');
      link.classList.toggle('is-active', isActive);
      if (isActive) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
      if (isActive && link.closest('.ansh-header-dropdown')) propertyPageIsActive = true;
    });

    const propertiesDropdown = header.querySelector('.ansh-header-dropdown');
    const propertiesSummary = propertiesDropdown?.querySelector('summary');
    if (propertiesSummary) propertiesSummary.classList.toggle('is-active', propertyPageIsActive);
  };

  markActivePage();

  const updateScrollState = () => {
    header.classList.toggle('is-scrolled', window.scrollY > 32);
  };

  updateScrollState();
  window.addEventListener('scroll', updateScrollState, { passive: true });

  const closeMenu = () => {
    header.classList.remove('menu-open');
    toggle.setAttribute('aria-expanded', 'false');
  };

  toggle.addEventListener('click', () => {
    const isOpen = header.classList.toggle('menu-open');
    toggle.setAttribute('aria-expanded', String(isOpen));
  });

  document.addEventListener('click', (event) => {
    if (!header.contains(event.target)) closeMenu();
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenu();
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth > 768) closeMenu();
  });
})();
