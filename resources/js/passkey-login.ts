import { Passkeys } from '@laravel/passkeys';

const button = document.querySelector<HTMLButtonElement>('[data-passkey-login]');
const error = document.querySelector<HTMLElement>('[data-passkey-error]');
if (button) {
  button.hidden = !Passkeys.isSupported();
  button.addEventListener('click', async () => {
    button.disabled = true;
    if (error) error.textContent = '';
    try {
      const response = await Passkeys.verify();
      window.location.href = response.redirect || '/account';
    } catch (caught) {
      // The current Laravel Passkeys controller may complete authentication with
      // an HTML redirect. Its frontend helper then rejects while parsing JSON.
      // Confirm the session before surfacing an error so a real sign-in still
      // reaches Customer OS; genuine failed assertions remain visible.
      const authenticated = await fetch('/account/api/bootstrap', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      }).then((response) => response.ok).catch(() => false);

      if (authenticated) {
        window.location.href = '/account';
        return;
      }

      if (error) error.textContent = caught instanceof Error ? caught.message : 'Passkey sign-in failed.';
      button.disabled = false;
    }
  });
  void Passkeys.autofill();
}
