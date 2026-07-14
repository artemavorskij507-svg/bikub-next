import { FormEvent, useEffect, useState } from 'react';
import { ApiError, api, jsonBody } from '../api/client';
import { getSettings, updateSettings } from '../api/settings';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { PageHeader } from '../components/shared/PageHeader';
import { Surface } from '../components/shared/Surface';
import { useAsync } from '../hooks/useAsync';
import { setLocale, t } from '../i18n';

const csrf = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
const bytes = (key: string) => Uint8Array.from(atob(key.padEnd(key.length + (4 - key.length % 4) % 4, '=').replace(/-/g, '+').replace(/_/g, '/')), char => char.charCodeAt(0));

export function SettingsPage() {
  const { data, error, retry } = useAsync(getSettings);
  const [locale, setValue] = useState(''); const [busy, setBusy] = useState(false); const [message, setMessage] = useState(''); const [subscribed, setSubscribed] = useState(false);
  useEffect(() => { if (data) { setValue(data.locale); setSubscribed(Boolean(data.push?.subscribed)); } }, [data]);
  if (error) return <ErrorState retry={retry} />; if (!data) return <LoadingState />;
  async function submit(event: FormEvent) { event.preventDefault(); setBusy(true); setMessage(''); try { const saved = await updateSettings(locale); setLocale(saved.locale); setMessage(t('success.saved')); window.location.reload(); } catch (caught) { setMessage(caught instanceof ApiError ? caught.errors.locale?.[0] || caught.message : t('error.body')); } finally { setBusy(false); } }
  async function togglePush() { const push = data?.push; if (!push?.publicKey) return; setBusy(true); try { const registration = await navigator.serviceWorker.register('/customer-sw.js', { scope: '/' }); const existing = await registration.pushManager.getSubscription(); if (existing) { await api('/account/api/push-subscriptions', { method: 'DELETE', body: jsonBody({ endpoint: existing.endpoint }) }); await existing.unsubscribe(); setSubscribed(false); } else { await updateSettings(locale, { push_notifications: true }); if (await Notification.requestPermission() !== 'granted') throw new Error('permission_denied'); const subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(push.publicKey) }); await api('/account/api/push-subscriptions', { method: 'POST', body: jsonBody(subscription.toJSON()) }); setSubscribed(true); } } catch { setMessage(t('error.body')); } finally { setBusy(false); } }
  return <div className="cos-stack"><PageHeader title={t('settings.title')} /><Surface><form className="cos-form" onSubmit={submit}><label>{t('settings.locale')}<select value={locale} onChange={event => setValue(event.target.value)}>{Object.entries(data.locales).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label><button className="cos-primary" disabled={busy || locale === data.locale}>{busy ? t('form.sending') : t('settings.save')}</button>{message && <p role="status">{message}</p>}</form></Surface><Surface><h2>{t('settings.capability.push')}</h2><p>{data.push?.publicKey ? 'Permission is requested only after you choose to enable notifications.' : 'Push notifications are not configured for this account.'}</p><button className="cos-primary" disabled={busy || !data.push?.publicKey} onClick={togglePush}>{subscribed ? 'Unsubscribe' : 'Enable push notifications'}</button>{subscribed && <button disabled={busy} onClick={async () => { setBusy(true); try { await api('/account/api/push-subscriptions/test', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf() }, body: jsonBody({}) }); setMessage('Test notification queued.'); } catch { setMessage(t('error.body')); } finally { setBusy(false); } }}>Send test notification</button>}</Surface><Surface><h2>{t('unavailable.title')}</h2><ul className="cos-capability-list">{data.unavailable.map(item => <li key={item}><strong>{t((`settings.capability.${item}`) as any)}</strong><span>{t('settings.unsupported')}</span></li>)}</ul></Surface></div>;
}
