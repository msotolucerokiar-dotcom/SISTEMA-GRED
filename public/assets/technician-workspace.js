document.addEventListener('DOMContentLoaded', () => {
  const list = document.querySelector('.tech-rows');
  const detail = document.querySelector('.tech-detail');
  if (!list || !detail) return;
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
      list.innerHTML = newRows.innerHTML;
      if (push) history.pushState(null, '', url);
      if (window.innerWidth < 1051) detail.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
    if (location.pathname === '/dashboard') select(location.href, false);
  });
});
