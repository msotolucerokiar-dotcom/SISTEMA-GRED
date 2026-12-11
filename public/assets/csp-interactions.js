(() => {
  'use strict';

  document.addEventListener('change', (event) => {
    const target = event.target;
    if (!(target instanceof HTMLSelectElement)) return;

    if (target.matches('[data-submit-on-change]')) {
      target.form?.requestSubmit();
      return;
    }

    if (target.matches('[data-sync-area]')) {
      const areaId = target.selectedOptions[0]?.dataset.area;
      const areaSelect = document.getElementById('csi-area');
      if (areaId && areaId !== '0' && areaSelect && [...areaSelect.options].some((option) => option.value === areaId)) {
        areaSelect.value = areaId;
      }
    }
  });

  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;

    const reportRangeButton = target.closest('[data-open-report-period]');
    if (reportRangeButton) {
      const period = document.getElementById('report-period');
      const from = document.getElementById('report-from');
      if (period instanceof HTMLDetailsElement) period.open = true;
      if (from instanceof HTMLElement) from.focus();
      return;
    }

    const userRowButton = target.closest('[data-user-row]');
    if (userRowButton instanceof HTMLButtonElement) {
      const row = document.getElementById(userRowButton.dataset.userRow ?? '');
      if (!row) return;
      const expanded = userRowButton.getAttribute('aria-expanded') === 'true';
      row.hidden = expanded;
      userRowButton.setAttribute('aria-expanded', expanded ? 'false' : 'true');
    }
  });

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const confirmation = form.dataset.confirm;
    if (confirmation && !window.confirm(confirmation)) event.preventDefault();
  });
})();
