(() => {
  'use strict';
  const root = document.getElementById('pushPreferences');
  if (!root) return;
  const status = document.getElementById('pushDeviceStatus');
  const enable = document.getElementById('pushEnable');
  const disable = document.getElementById('pushDisable');
  let registration, config, enabled = false;
  const show = (text, error = false) => {
    status.textContent = text;
    status.className = `alert ${error ? 'alert-warning' : 'alert-info'}`;
  };
  async function api(action, subscription) {
    const response = await fetch(`${root.dataset.api}device`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': root.dataset.csrf },
      body: JSON.stringify({ action, subscription }),
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'Falha ao atualizar notificações.');
    return data;
  }
  const buttons = () => {
    enable.disabled = enabled || Notification.permission === 'denied';
    disable.disabled = !enabled;
  };
  function publicKey(value) {
    const binary = atob(value.replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(binary, char => char.charCodeAt(0));
  }
  async function initialize() {
    if (!window.isSecureContext) { show('Para ativar, use HTTPS ou acesse pelo localhost no computador.', true); return; }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
      show('Este navegador não oferece Web Push neste modo. No iPhone/iPad, abra o Manager pelo ícone adicionado à tela inicial.', true); return;
    }
    try {
      const response = await fetch(`${root.dataset.api}config`, { headers: { Accept: 'application/json' } });
      config = await response.json();
      if (!response.ok) throw new Error(config.message);
      registration = await navigator.serviceWorker.register(root.dataset.worker);
      // Wait for this registration, without depending on a future page navigation.
      if (!registration.active) await new Promise((resolve, reject) => {
        const worker = registration.installing || registration.waiting;
        if (!worker) { reject(new Error('Recarregue a página para concluir a ativação.')); return; }
        const timeout = setTimeout(() => reject(new Error('Recarregue a página para concluir a ativação.')), 15000);
        const changed = () => {
          if (worker.state === 'activated' || worker.state === 'redundant') {
            clearTimeout(timeout); worker.removeEventListener('statechange', changed);
            if (worker.state === 'activated') resolve();
            else reject(new Error('Não foi possível ativar o recebimento.'));
          }
        };
        worker.addEventListener('statechange', changed);
        changed();
      });
      const subscription = await registration.pushManager.getSubscription();
      if (subscription) enabled = (await api('status', subscription.toJSON())).enabled;
      show(Notification.permission === 'denied' ? 'Permissão bloqueada. Libere as notificações nas configurações do navegador.' : enabled ? 'Notificações ativadas para este tenant neste aparelho.' : 'Notificações desativadas para este tenant neste aparelho.');
      buttons();
    } catch (error) { show(error.message || 'Não foi possível verificar as notificações.', true); }
  }
  enable.addEventListener('click', async () => {
    enable.disabled = disable.disabled = true;
    let subscription;
    try {
      // The permission request must happen directly in the user gesture, especially on iOS.
      const permission = await Notification.requestPermission();
      if (permission !== 'granted') throw new Error('Permissão não concedida. Você pode alterar isso nas configurações do navegador.');
      subscription = await registration.pushManager.getSubscription();
      if (subscription && subscription.options.applicationServerKey) {
        const current = new Uint8Array(subscription.options.applicationServerKey);
        const expected = publicKey(config.publicKey);
        if (current.length !== expected.length || current.some((value, index) => value !== expected[index])) {
          await subscription.unsubscribe(); subscription = null;
        }
      }
      subscription ||= await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: publicKey(config.publicKey) });
      const result = await api('subscribe', subscription.toJSON());
      enabled = true; show(result.message);
    } catch (error) { show(error.message, true); }
    finally { buttons(); }
  });
  disable.addEventListener('click', async () => {
    enable.disabled = disable.disabled = true;
    try {
      const subscription = await registration.pushManager.getSubscription();
      if (subscription) {
        // Revoke on the server first so an interrupted browser request cannot keep receiving sends.
        await api('unsubscribe', subscription.toJSON());
        enabled = false;
        await subscription.unsubscribe();
      }
      enabled = false; show('Notificações desativadas neste aparelho.');
    } catch (error) { show(error.message, true); }
    finally { buttons(); }
  });
  initialize();
})();
