document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-task-policy-apply]');
  if (!button) return;
  const fieldset = button.closest('fieldset');
  const policy = fieldset?.querySelector('[data-task-policy-all]')?.value;
  if (!policy) return;
  fieldset.querySelectorAll('[data-task-policy]').forEach((select) => {
    select.value = policy;
  });
});
