(() => {
  const screens = [...document.querySelectorAll('[data-screen]')];
  const message = document.getElementById('message');
  const dialog = document.getElementById('confirmation');
  let dialogOrigin = null;

  function showMessage(text) {
    message.textContent = text;
    message.hidden = false;
  }

  function showScreen(focusHeading) {
    const requested = location.hash === '#contenu' ? 'accueil' : location.hash.slice(1) || 'accueil';
    const screen = screens.find(item => item.id === requested) || document.getElementById('erreur-404');
    screens.forEach(item => { item.hidden = item !== screen; });
    message.hidden = true;
    message.textContent = '';
    document.title = `${screen.querySelector('h1').textContent} · Éclat essentiel`;
    document.querySelectorAll('.navigation .nav-button').forEach(link => {
      if (link.getAttribute('href') === `#${screen.id}`) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
    if (focusHeading) screen.querySelector('h1').focus();
  }

  window.addEventListener('hashchange', () => {
    if (location.hash !== '#contenu') showScreen(true);
  });
  showScreen(false);

  document.querySelectorAll('[data-demo-form]').forEach(form => {
    form.addEventListener('submit', event => {
      event.preventDefault();
      showMessage(form.dataset.result);
    });
  });
  document.querySelectorAll('[data-notice]').forEach(button => {
    button.addEventListener('click', () => showMessage(button.dataset.notice));
  });
  document.getElementById('ex-erreur').addEventListener('input', event => {
    const input = event.currentTarget;
    input.setAttribute('aria-invalid', String(!input.validity.valid));
    document.getElementById('erreur-mail').hidden = input.validity.valid;
  });
  document.querySelectorAll('[data-confirm]').forEach(button => {
    button.addEventListener('click', () => {
      dialogOrigin = button;
      dialog.showModal();
    });
  });
  document.getElementById('annuler-confirmation').addEventListener('click', () => dialog.close());
  document.getElementById('confirmer').addEventListener('click', () => {
    dialog.close();
    showMessage('Action simulée : aucune donnée modifiée.');
  });
  dialog.addEventListener('close', () => {
    if (dialogOrigin && dialogOrigin.isConnected) dialogOrigin.focus();
  });
  const notification = document.getElementById('notification-exemple');
  const empty = document.getElementById('notifications-vides');
  document.getElementById('fermer-notification').addEventListener('click', () => {
    notification.hidden = true;
    empty.hidden = false;
    document.getElementById('restaurer-notification').focus();
  });
  document.getElementById('restaurer-notification').addEventListener('click', () => {
    empty.hidden = true;
    notification.hidden = false;
    document.getElementById('fermer-notification').focus();
  });
  document.getElementById('imprimer').addEventListener('click', () => window.print());
})();
