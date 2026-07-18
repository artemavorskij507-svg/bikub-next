import { FormEvent, useEffect, useState } from 'react';
import { ApiError, api, jsonBody } from '../api/client';
import { getSettings, updateSettings } from '../api/settings';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, ContentCard, SectionHeader } from '../components/shared/ProductUI';
import { useAsync } from '../hooks/useAsync';
import { useNotificationSound } from '../utilities/notificationSound';
import { setLocale, t } from '../i18n';

const bytes = (key: string) => Uint8Array.from(
  atob(key.padEnd(key.length + (4 - key.length % 4) % 4, '=').replace(/-/g, '+').replace(/_/g, '/')),
  char => char.charCodeAt(0),
);

const pushSupported = () => (
  'serviceWorker' in navigator
  && 'PushManager' in window
  && 'Notification' in window
);

export function SettingsPage() {
  const { data, error, retry } = useAsync(getSettings);
  const [locale, setValue] = useState('');
  const [prefs, setPrefs] = useState({ email: true, sms: false, push: false, marketing: false, sound: false });
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [subscribed, setSubscribed] = useState(false);
  const sound = useNotificationSound();

  useEffect(() => {
    if (data) {
      setValue(data.locale);
      setPrefs({ ...prefs, ...data.preferences });
      setSubscribed(Boolean(data.push?.subscribed && data.preferences.push));
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [data]);

  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;

  async function submit(event: FormEvent) {
    event.preventDefault();
    setBusy(true);
    setMessage('');
    try {
      const saved = await updateSettings(locale, {
        email_notifications: prefs.email,
        sms_notifications: prefs.sms,
        push_notifications: prefs.push,
        marketing_notifications: prefs.marketing,
        sound_notifications: prefs.sound,
      });
      setLocale(saved.locale);
      setPrefs({ ...prefs, ...saved.preferences });
      setMessage(t('success.saved'));
    } catch (caught) {
      setMessage(caught instanceof ApiError ? caught.errors.locale?.[0] || caught.message : t('error.body'));
    } finally {
      setBusy(false);
    }
  }

  async function togglePush() {
    const push = data?.push;
    if (!push?.available || !push?.publicKey || !pushSupported()) {
      setMessage(t('settings.pushUnavailable'));
      return;
    }

    setBusy(true);
    setMessage('');
    let browserSubscription: PushSubscription | null = null;
    let preferenceSaved = false;

    try {
      const registration = await navigator.serviceWorker.register('/account-sw.js', { scope: '/account/' });
      browserSubscription = await registration.pushManager.getSubscription();

      if (subscribed) {
        if (browserSubscription) await browserSubscription.unsubscribe();
        await api('/account/api/push-subscriptions', { method: 'DELETE', body: jsonBody({}) });
        const saved = await updateSettings(locale, { push_notifications: false });
        setPrefs(saved.preferences);
        setSubscribed(false);
        setMessage(t('success.saved'));
        return;
      }

      if (await Notification.requestPermission() !== 'granted') throw new Error('permission_denied');
      browserSubscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: bytes(push.publicKey),
      });
      await updateSettings(locale, { push_notifications: true });
      preferenceSaved = true;
      await api('/account/api/push-subscriptions', { method: 'POST', body: jsonBody(browserSubscription.toJSON()) });
      setPrefs(current => ({ ...current, push: true }));
      setSubscribed(true);
      setMessage(t('success.saved'));
    } catch {
      if (preferenceSaved) {
        await updateSettings(locale, { push_notifications: false }).catch(() => undefined);
      }
      if (browserSubscription && !subscribed) {
        await browserSubscription.unsubscribe().catch(() => undefined);
      }
      setMessage(t('error.body'));
    } finally {
      setBusy(false);
    }
  }

  const pushStatus = () => {
    if (!pushSupported()) return t('settings.pushUnsupported');
    if (!data.push?.available || !data.push?.publicKey) return t('settings.pushUnavailable');
    if (subscribed) return t('settings.pushActive');
    if ('Notification' in window && Notification.permission === 'denied') return t('settings.pushDenied');
    return t('settings.pushHelp');
  };

  const preference = (key: keyof typeof prefs, label: string, description: string) => (
    <label className="cos-toggle-row"><span><strong>{label}</strong><p>{description}</p></span><input type="checkbox" checked={prefs[key]} onChange={event => setPrefs({ ...prefs, [key]: event.target.checked })} /></label>
  );

  return <div className="cos-stack"><PageHeader title={t('settings.title')} />
    <form className="cos-stack" onSubmit={submit}><ContentCard><SectionHeader title={t('settings.locale')} /><label className="cos-form">{t('settings.locale')}<select value={locale} onChange={event => setValue(event.target.value)}>{Object.entries(data.locales).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label></ContentCard>
    <ContentCard><SectionHeader title={t('settings.communication')} />{preference('email', t('settings.capability.email'), t('settings.preferenceHelp'))}{preference('sms', t('settings.capability.sms'), t('settings.preferenceHelp'))}{preference('marketing', t('settings.capability.marketing'), t('settings.marketingHelp'))}</ContentCard>
    <ContentCard><SectionHeader title={t('settings.capability.sound')} description={t('settings.soundHelp')} /><div className="cos-form-actions"><label className="cos-toggle-row"><span><strong>{t('settings.soundEnabled')}</strong><p>{t('settings.soundEnabledHelp')}</p></span><input type="checkbox" checked={prefs.sound} onChange={event => { const next = event.target.checked; setPrefs({ ...prefs, sound: next }); if (next) void sound.enable(); else sound.disable(); }} /></label><ActionButton variant="ghost" type="button" disabled={busy} onClick={() => void sound.test()}>{t('settings.soundTest')}</ActionButton>{sound.blockedNotice && <p role="status" className="cos-alert">{t('settings.soundBlocked')}</p>}</div></ContentCard>
    <ContentCard><SectionHeader title={t('settings.capability.push')} description={pushStatus()} /><div className="cos-form-actions"><ActionButton variant={subscribed ? 'secondary' : 'primary'} disabled={busy || !data.push?.available || !data.push?.publicKey || !pushSupported()} onClick={togglePush} type="button">{subscribed ? t('settings.pushDisable') : t('settings.pushEnable')}</ActionButton>{subscribed && <ActionButton variant="ghost" type="button" disabled={busy} onClick={async () => { setBusy(true); try { await api('/account/api/push-subscriptions/test', { method: 'POST', body: jsonBody({}) }); setMessage(t('settings.pushTestQueued')); } catch { setMessage(t('error.body')); } finally { setBusy(false); } }}>{t('settings.pushTest')}</ActionButton>}</div></ContentCard>
    {data.unavailable.length > 0 && <ContentCard><SectionHeader title={t('unavailable.title')} /><ul className="cos-capability-list">{data.unavailable.map(item => <li key={item}><strong>{t((`settings.capability.${item}`) as keyof typeof import('../i18n/en').default)}</strong><span>{t('settings.unsupported')}</span></li>)}</ul></ContentCard>}
    <div className="cos-form-actions"><ActionButton type="submit" variant="primary" busy={busy} disabled={busy}>{busy ? t('form.sending') : t('settings.save')}</ActionButton>{message && <p role="status" className="cos-alert">{message}</p>}</div></form>
  </div>;
}
