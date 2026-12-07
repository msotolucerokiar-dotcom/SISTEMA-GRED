(() => {
  const openDisclosureForHash = () => {
    if (!window.location.hash) return;
    let id;
    try {
      id = decodeURIComponent(window.location.hash.slice(1));
    } catch {
      return;
    }
    const target = document.getElementById(id);
    if (!target) return;
    let disclosure = target.closest('details');
    while (disclosure) {
      disclosure.open = true;
      disclosure = disclosure.parentElement?.closest('details') ?? null;
    }
  };

  openDisclosureForHash();
  window.addEventListener('hashchange', openDisclosureForHash);
})();
