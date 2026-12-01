/* jttends — chat de table par interrogation toutes les 10 s (pas de WebSocket sur hébergement mutualisé). */
(() => {
  const chat = document.getElementById('chat');
  if (!chat) return;

  const POLL_MS = 10000;
  const tableId = chat.dataset.tableId;
  const form = document.getElementById('chat-form');
  const input = document.getElementById('chat-input');
  const errorBox = document.getElementById('chat-error');
  let lastId = Number(chat.dataset.lastId || 0);
  let timer = null;
  let loading = false;

  const scrollToEnd = () => {
    chat.parentElement.scrollTop = chat.parentElement.scrollHeight;
  };

  /** Construit un composant ChatMessage. Le texte passe par textContent : jamais de HTML brut. */
  const render = (message) => {
    const item = document.createElement('div');
    item.className = message.is_me ? 'jt-msg jt-msg--me' : 'jt-msg';
    item.dataset.id = message.id;

    const who = document.createElement('span');
    who.className = 'jt-msg__who';
    who.textContent = (message.is_me ? 'Toi' : message.first_name) + (message.is_host ? ' · hôte' : '');

    const body = document.createElement('div');
    body.className = 'jt-msg__body';
    body.textContent = message.content;

    const time = document.createElement('span');
    time.className = 'jt-msg__time';
    time.textContent = message.time;
    if (!message.is_me) {
      const report = document.createElement('button');
      report.type = 'button';
      report.className = 'link-button';
      report.dataset.reportType = 'message_id';
      report.dataset.reportId = message.id;
      report.textContent = 'Signaler';
      time.append(' · ', report);
    }

    item.append(who, body, time);
    return item;
  };

  const poll = async () => {
    if (loading) return;
    loading = true;
    try {
      const data = await window.jtApi.request('GET', `/api/tables/${tableId}/messages?after=${lastId}`);
      if (data.messages.length > 0) {
        chat.querySelector('.chat-empty')?.remove();
        for (const message of data.messages) {
          if (chat.querySelector(`[data-id="${message.id}"]`)) continue;
          chat.appendChild(render(message));
          lastId = Math.max(lastId, message.id);
        }
        scrollToEnd();
      }
      if (!data.open && form) {
        form.remove();
        stop();
      }
    } catch (error) {
      if (error.status === 403 || error.status === 401) stop();
    } finally {
      loading = false;
    }
  };

  const start = () => {
    stop();
    timer = setInterval(poll, POLL_MS);
  };

  function stop() {
    if (timer) clearInterval(timer);
    timer = null;
  }

  // Pas d'appels inutiles quand l'onglet est caché.
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      stop();
    } else {
      poll();
      start();
    }
  });

  if (form) {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const content = input.value.trim();
      if (!content) return;
      const button = form.querySelector('[type="submit"]');
      button.setAttribute('aria-busy', 'true');
      errorBox.hidden = true;
      try {
        await window.jtApi.request('POST', `/api/tables/${tableId}/messages`, { content });
        input.value = '';
        await poll();
      } catch (error) {
        errorBox.textContent = error.message;
        errorBox.hidden = false;
      } finally {
        button.removeAttribute('aria-busy');
        input.focus();
      }
    });

    // Entrée envoie, Maj + Entrée passe à la ligne.
    input.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        form.requestSubmit();
      }
    });
  }

  scrollToEnd();
  start();
})();
