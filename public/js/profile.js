/* jttends — profil : aperçu de la photo avant envoi. L'envoi passe par api.js ([data-upload]). */
(() => {
  const input = document.getElementById('photo');
  const preview = document.getElementById('avatar-preview');
  if (!input || !preview) return;

  const MAX_BYTES = 5 * 1024 * 1024;

  input.addEventListener('change', () => {
    const file = input.files?.[0];
    if (!file) return;
    if (file.size > MAX_BYTES) {
      window.jtApi.toast('Image trop lourde (5 Mo au maximum).');
      input.value = '';
      return;
    }
    const avatar = preview.querySelector('.jt-avatar');
    if (!avatar) return;
    const img = document.createElement('img');
    img.alt = '';
    img.src = URL.createObjectURL(file);
    img.addEventListener('load', () => URL.revokeObjectURL(img.src), { once: true });
    avatar.replaceChildren(img);
  });
})();
