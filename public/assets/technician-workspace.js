document.addEventListener('DOMContentLoaded', () => {
  const tabletToggle = document.querySelector('.tech-tablet-toggle');
  if (tabletToggle) {
    const applySidebarState = collapsed => {
      document.body.classList.toggle('tech-sidebar-collapsed', collapsed);
      tabletToggle.setAttribute('aria-expanded', String(!collapsed));
      tabletToggle.setAttribute('aria-label', collapsed ? 'Expandir menú lateral' : 'Contraer menú lateral');
    };
    applySidebarState(localStorage.getItem('tech-sidebar-collapsed') === '1');
    tabletToggle.addEventListener('click', () => {
      const collapsed = !document.body.classList.contains('tech-sidebar-collapsed');
      applySidebarState(collapsed);
      localStorage.setItem('tech-sidebar-collapsed', collapsed ? '1' : '0');
    });
  }
  const quickAction = document.querySelector('#atencion-rapida');
  if (quickAction && location.hash === '#atencion-rapida') {
    quickAction.open = true;
    quickAction.scrollIntoView({ block: 'start' });
  }
  const mobileNav = document.querySelector('.tech-mobile-nav');
  if (mobileNav) {
    const trigger = mobileNav.querySelector('summary');
    mobileNav.addEventListener('toggle', () => {
      trigger.setAttribute('aria-label', mobileNav.open ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');
    });
    document.addEventListener('pointerdown', event => {
      if (mobileNav.open && !mobileNav.contains(event.target)) mobileNav.open = false;
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && mobileNav.open) { mobileNav.open = false; trigger.focus(); }
    });
  }
  const requester = document.querySelector('#requester');
  const area = document.querySelector('#area');
  if (requester && area) {
    requester.addEventListener('change', () => {
      const suggestedArea = requester.selectedOptions[0]?.dataset.area;
      if (suggestedArea && [...area.options].some(option => option.value === suggestedArea)) {
        area.value = suggestedArea;
      }
    });
  }
  const activityFilter = document.querySelector('[data-activity-filter]');
  if (activityFilter) {
    const entries = [...document.querySelectorAll('[data-activity-list] > li')];
    const count = document.querySelector('[data-activity-count]');
    const empty = document.querySelector('[data-activity-empty]');
    const update = () => {
      const search = activityFilter.elements.search.value.trim().toLocaleLowerCase('es');
      const type = activityFilter.elements.type.value;
      let visible = 0;
      for (const entry of entries) {
        entry.hidden = !(entry.dataset.search.includes(search) && (!type || entry.dataset.type === type));
        if (!entry.hidden) visible++;
      }
      count.textContent = `${visible} movimientos encontrados`;
      empty.hidden = visible !== 0;
    };
    activityFilter.addEventListener('input', update);
    activityFilter.addEventListener('change', update);
  }
  const list = document.querySelector('.tech-rows');
  const detail = document.querySelector('.tech-detail');
  if (!list || !detail) return;
  const split = document.querySelector('.tech-split');
  const back = document.createElement('button');
  back.type = 'button';
  back.className = 'tech-mobile-back';
  back.innerHTML = '<svg class="tech-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 12H4m6 6-6-6 6-6"/></svg>Volver a la bandeja';
  back.addEventListener('click', () => {
    split.classList.remove('tech-show-detail');
    document.querySelector('#bandeja')?.scrollIntoView({ block: 'start' });
    list.querySelector('.tech-row.selected')?.focus();
  });
  detail.prepend(back);
  if (new URLSearchParams(location.search).has('selected')) split.classList.add('tech-show-detail');
  let controller;

  async function select(url, push = true) {
    if (controller) controller.abort();
    controller = new AbortController();
    detail.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(url, { credentials: 'same-origin', signal: controller.signal });
      if (!response.ok || !response.url.includes('/dashboard')) throw new Error('No se pudo cargar el detalle.');
      const documentResult = new DOMParser().parseFromString(await response.text(), 'text/html');
      const newDetail = documentResult.querySelector('.tech-detail');
      const newRows = documentResult.querySelector('.tech-rows');
      if (!newDetail || !newRows) throw new Error('No se pudo cargar el detalle.');
      detail.innerHTML = newDetail.innerHTML;
      detail.prepend(back);
      list.innerHTML = newRows.innerHTML;
      if (push) history.pushState(null, '', url);
      if (window.innerWidth < 1051) {
        split.classList.add('tech-show-detail');
        detail.scrollIntoView({ behavior: 'smooth', block: 'start' });
        back.focus({ preventScroll: true });
      }
    } catch (error) {
      if (error.name !== 'AbortError') {
        detail.innerHTML = '<p class="tech-empty" role="alert">No se pudo cargar el detalle. Inténtalo nuevamente.</p>';
      }
    } finally {
      detail.removeAttribute('aria-busy');
    }
  }

  list.addEventListener('click', (event) => {
    const link = event.target.closest('a.tech-row');
    if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    select(link.href);
  });
  window.addEventListener('popstate', () => {
    if (location.pathname === '/dashboard') {
      split.classList.toggle('tech-show-detail', new URLSearchParams(location.search).has('selected'));
      select(location.href, false);
    }
  });
});
