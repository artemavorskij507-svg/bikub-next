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
      if (error) error.textContent = caught instanceof Error ? caught.message : 'Passkey sign-in failed.';
      button.disabled = false;
    }
  });
  void Passkeys.autofill();
}
