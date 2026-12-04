(() => {
  const cases = document.querySelectorAll('[data-batch-case]');
  for (const group of cases) {
    const selection = group.querySelector('[data-batch-selection]');
    if (!selection) continue;
    const sync = () => {
      for (const control of group.querySelectorAll('select, input:not([type="checkbox"])')) {
        control.disabled = !selection.checked;
      }
    };
    selection.addEventListener('change', sync);
    sync();
  }
})();
