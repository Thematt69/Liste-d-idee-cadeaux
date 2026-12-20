(() => {
  const dialog = document.getElementById('management-confirm');
  if (!dialog || typeof dialog.showModal !== 'function' || typeof HTMLFormElement.prototype.requestSubmit !== 'function') return;

  const title = document.getElementById('management-confirm-title');
  const description = document.getElementById('management-confirm-description');
  const cancel = dialog.querySelector('[data-confirm-cancel]');
  const accept = dialog.querySelector('[data-confirm-accept]');
  let trigger = null;

  document.querySelectorAll('.confirmation-group').forEach((group) => {
    const button = group.querySelector('.confirmation-js');
    const fallback = group.querySelector('.confirmation-fallback');
    if (!button || !fallback) return;
    button.addEventListener('click', (event) => {
      event.preventDefault();
      trigger = button;
      title.textContent = button.dataset.confirmTitle;
      description.textContent = button.dataset.confirmDescription;
      dialog.showModal();
      cancel.focus();
    });
    fallback.hidden = true;
    button.hidden = false;
  });

  cancel.addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => {
    if (trigger) trigger.focus();
  });
  accept.addEventListener('click', () => {
    const button = trigger;
    trigger = null;
    dialog.close();
    button.form.requestSubmit(button);
  });
})();
