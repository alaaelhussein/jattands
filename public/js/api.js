/* jttends — appels API (fetch + jeton CSRF), formulaires, dialogues et retours visuels. */
(() => {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

  /** Appel JSON. Lève une erreur { status, errors } si la réponse n'est pas 2xx. */
  const request = async (method, url, body) => {
    const options = {
      method,
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
    };
    if (body instanceof FormData) {
      options.body = body;
    } else if (body !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }
    const response = await fetch(url, options);
    let data = {};
    try {
      data = await response.json();
    } catch {
      data = {};
    }
    if (!response.ok) {
      const error = new Error(data.error || 'Une erreur est survenue. Réessaie dans un instant.');
      error.status = response.status;
      error.errors = data.errors || {};
      throw error;
    }
    return data;
  };

  /** Message court en bas de l'écran. */
  let toastTimer = null;
  const toast = (message) => {
    const el = document.getElementById('toast');
    if (!el || !message) return;
    el.textContent = message;
    el.hidden = false;
    el.classList.remove('is-out');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      el.classList.add('is-out');
      setTimeout(() => { el.hidden = true; }, 300);
    }, 3200);
  };

  /** Formulaire -> objet JSON. name[] = liste, name[clé] = objet, case seule = booléen. */
  const serialize = (form) => {
    const data = {};
    for (const el of form.elements) {
      if (!el.name || el.disabled || ['submit', 'button', 'file'].includes(el.type)) continue;
      if (el.type === 'radio' && !el.checked) continue;
      const match = el.name.match(/^([^[]+)\[([^\]]*)\]$/);
      if (el.type === 'checkbox') {
        if (match && match[2] === '') {
          data[match[1]] ??= [];
          if (el.checked) data[match[1]].push(el.value);
        } else {
          data[el.name] = el.checked;
        }
        continue;
      }
      if (match) {
        if (match[2] === '') (data[match[1]] ??= []).push(el.value);
        else (data[match[1]] ??= {})[match[2]] = el.value;
        continue;
      }
      data[el.name] = el.value;
    }
    return data;
  };

  const clearErrors = (form) => {
    form.querySelectorAll('.jt-field.has-error').forEach((f) => f.classList.remove('has-error'));
    form.querySelectorAll('[aria-invalid]').forEach((i) => i.removeAttribute('aria-invalid'));
    form.querySelectorAll('[data-error-for]').forEach((e) => { e.textContent = ''; e.hidden = true; });
    const general = form.querySelector('.form-error') || form.parentElement?.querySelector('.form-error');
    if (general) general.hidden = true;
  };

  /** Affiche les erreurs sous chaque champ (composant Field), sinon un message général. */
  const showErrors = (form, error) => {
    clearErrors(form);
    let placed = 0;
    for (const [field, message] of Object.entries(error.errors || {})) {
      if (!message) continue;
      const input = form.querySelector(`[name="${field}"], [name="${field}[]"], [name^="${field}["]`);
      const slot = form.querySelector(`[data-error-for="${field}"]`);
      const wrapper = input?.closest('.jt-field');
      if (wrapper) {
        wrapper.classList.add('has-error');
        const target = wrapper.querySelector('.jt-field__error');
        if (target) target.textContent = message;
        input.setAttribute('aria-invalid', 'true');
        if (placed === 0) input.focus();
        placed++;
      } else if (slot) {
        slot.textContent = message;
        slot.hidden = false;
        slot.style.display = 'flex';
        placed++;
      }
    }
    if (placed === 0) {
      const general = form.querySelector('.form-error') || form.parentElement?.querySelector('.form-error');
      if (general) {
        general.textContent = error.message;
        general.hidden = false;
      } else {
        toast(error.message);
      }
    }
  };

  const busy = (button, on) => {
    if (!button) return;
    if (on) button.setAttribute('aria-busy', 'true');
    else button.removeAttribute('aria-busy');
  };

  const afterSuccess = (data, form) => {
    if (data.redirect) {
      window.location.href = data.redirect;
      return;
    }
    const dialog = form?.closest('dialog');
    if (form?.hasAttribute('data-close-dialog') && dialog) {
      dialog.close();
      form.reset();
      toast(data.message);
      return;
    }
    toast(data.message);
    setTimeout(() => window.location.reload(), 700);
  };

  // Formulaires JSON : <form data-api="/api/..." data-method="POST">
  document.addEventListener('submit', async (event) => {
    const form = event.target;
    const url = form.dataset.api || form.dataset.upload;
    if (!url) return;
    event.preventDefault();
    const button = event.submitter || form.querySelector('[type="submit"]');
    busy(button, true);
    try {
      const body = form.dataset.upload ? new FormData(form) : serialize(form);
      const data = await request(form.dataset.upload ? 'POST' : (form.dataset.method || 'POST'), url, body);
      afterSuccess(data, form);
    } catch (error) {
      showErrors(form, error);
    } finally {
      busy(button, false);
    }
  });

  document.addEventListener('click', async (event) => {
    // Boutons d'action : <button data-api-action="/api/..." data-confirm="…" data-body='{"a":1}'>
    const action = event.target.closest('[data-api-action]');
    if (action) {
      event.preventDefault();
      if (action.dataset.confirm && !window.confirm(action.dataset.confirm)) return;
      let body = {};
      try {
        body = action.dataset.body ? JSON.parse(action.dataset.body) : {};
      } catch {
        body = {};
      }
      if (action.dataset.prompt) {
        const answer = window.prompt(action.dataset.prompt, '');
        if (answer === null) return;
        body[action.dataset.promptField || 'value'] = answer;
      }
      busy(action, true);
      try {
        afterSuccess(await request(action.dataset.method || 'POST', action.dataset.apiAction, body));
      } catch (error) {
        toast(error.message);
      } finally {
        busy(action, false);
      }
      return;
    }

    // Signalement : <button data-report-type="table_id" data-report-id="3">
    const report = event.target.closest('[data-report-type]');
    if (report) {
      const dialog = document.getElementById('report-dialog');
      const target = dialog?.querySelector('[data-report-target]');
      if (dialog && target) {
        target.name = report.dataset.reportType;
        target.value = report.dataset.reportId;
        dialog.showModal();
      }
      return;
    }

    const opener = event.target.closest('[data-open-dialog]');
    if (opener) {
      document.getElementById(opener.dataset.openDialog)?.showModal();
      return;
    }

    const closer = event.target.closest('[data-dialog-close]');
    if (closer) {
      closer.closest('dialog')?.close();
      return;
    }

    const back = event.target.closest('[data-back]');
    if (back && window.history.length > 1 && document.referrer.startsWith(window.location.origin)) {
      event.preventDefault();
      window.history.back();
    }
  });

  window.jtApi = { request, toast, showErrors, serialize };
})();
