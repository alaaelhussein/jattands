/* jttends — formulaire de table et décisions de l'hôte (composants ApplicationCard et SeatMeter). */
(() => {
  // ---------- Formulaire de publication ----------
  const form = document.getElementById('table-form');
  if (form) {
    const languagesField = document.getElementById('languages-field');
    const total = form.querySelector('#total_seats');
    const open = form.querySelector('#open_seats');

    const syncIntention = () => {
      const checked = form.querySelector('input[name="intention"]:checked');
      if (languagesField) languagesField.hidden = checked?.value !== 'language_exchange';
    };

    // Les places ouvertes ne dépassent jamais la taille de la table moins l'hôte (revérifié côté serveur).
    const syncSeats = () => {
      if (!total || !open) return;
      const max = Math.min(5, Number(total.value) - 1);
      for (const option of open.options) option.disabled = Number(option.value) > max;
      if (Number(open.value) > max) open.value = String(max);
    };

    form.addEventListener('change', (event) => {
      if (event.target.name === 'intention') syncIntention();
      if (event.target === total) syncSeats();
    });
    syncIntention();
    syncSeats();
  }

  // ---------- Accepter / refuser une candidature ----------
  const setState = (card, state) => card.setAttribute('data-state', state);

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-app-action]');
    if (!button) return;
    const card = button.closest('.jt-app');
    const id = card?.dataset.appId;
    if (!id) return;
    const action = button.dataset.appAction;

    button.setAttribute('aria-busy', 'true');
    try {
      const data = await window.jtApi.request('POST', `/api/applications/${id}/${action}`);
      if (action === 'accept') {
        setState(card, 'accepted');
        const seats = card.dataset.seats ? document.querySelector(card.dataset.seats) : null;
        if (seats && window.jttends) window.jttends.takeSeat(seats);
        if (data.table_status === 'full') {
          // Table complète : le serveur a décliné les autres candidatures en attente.
          document.querySelectorAll('.jt-app:not([data-state])').forEach((other) => setState(other, 'refused'));
          window.jtApi.toast('Ta table est complète. Les autres candidatures ont reçu un message neutre.');
        } else {
          window.jtApi.toast(data.message);
        }
      } else {
        setState(card, 'refused');
        window.jtApi.toast(data.message);
      }
    } catch (error) {
      window.jtApi.toast(error.message);
    } finally {
      button.removeAttribute('aria-busy');
    }
  });
})();
