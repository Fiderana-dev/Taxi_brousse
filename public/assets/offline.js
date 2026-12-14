(() => {
  'use strict';

  const key = 'transnosy_pending_form';
  let banner = null;

  function ensureBanner() {
    if (banner) return banner;
    banner = document.createElement('div');
    banner.setAttribute('role', 'alert');
    banner.className = 'offline-banner';
    banner.hidden = true;
    document.querySelector('main')?.prepend(banner);
    return banner;
  }

  function showOffline() {
    const notice = ensureBanner();
    notice.hidden = false;
    notice.innerHTML = '<strong>Connexion interrompue.</strong> Vos saisies sont conservées. Réessayez quand la connexion revient.';
  }

  function hideOffline() {
    if (banner) banner.hidden = true;
  }

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') return;

    if (!navigator.onLine) {
      event.preventDefault();
      const data = {};
      new FormData(form).forEach((value, name) => { data[name] = String(value); });
      sessionStorage.setItem(key, JSON.stringify({ action: form.action, data }));
      showOffline();
    }
  });

  window.addEventListener('offline', showOffline);
  window.addEventListener('online', () => {
    hideOffline();
    const raw = sessionStorage.getItem(key);
    if (!raw) return;

    const pending = JSON.parse(raw);
    sessionStorage.removeItem(key);
    const form = document.createElement('form');
    form.method = 'post';
    form.action = pending.action;
    Object.entries(pending.data).forEach(([name, value]) => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = name;
      input.value = value;
      form.appendChild(input);
    });
    document.body.appendChild(form);
    form.submit();
  });

  if (!navigator.onLine) showOffline();
})();
