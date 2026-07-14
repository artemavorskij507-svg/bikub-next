import { FormEvent, useEffect, useState } from 'react';
import { ApiError } from '../api/client';
import { getSettings, updateSettings } from '../api/settings';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { PageHeader } from '../components/shared/PageHeader';
import { Surface } from '../components/shared/Surface';
import { useAsync } from '../hooks/useAsync';
import { setLocale, t } from '../i18n';

export function SettingsPage() {
  const { data, error, retry } = useAsync(getSettings);
  const [locale, setValue] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  useEffect(() => { if (data) setValue(data.locale); }, [data]);
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  async function submit(event: FormEvent) {
    event.preventDefault(); setBusy(true); setMessage('');
    try { const saved = await updateSettings(locale); setLocale(saved.locale); setMessage(t('success.saved')); window.location.reload(); }
    catch (caught) { setMessage(caught instanceof ApiError ? caught.errors.locale?.[0] || caught.message : t('error.body')); }
    finally { setBusy(false); }
  }
  return <div className="cos-stack"><PageHeader title={t('settings.title')} /><Surface><form className="cos-form" onSubmit={submit}><label>{t('settings.locale')}<select value={locale} onChange={event => setValue(event.target.value)}>{Object.entries(data.locales).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label><button className="cos-primary" disabled={busy || locale === data.locale}>{busy ? t('form.sending') : t('settings.save')}</button>{message && <p role="status">{message}</p>}</form></Surface><Surface><h2>{t('unavailable.title')}</h2><ul className="cos-capability-list">{data.unavailable.map(item => <li key={item}><strong>{t((`settings.capability.${item}`) as any)}</strong><span>{t('settings.unsupported')}</span></li>)}</ul></Surface></div>;
}
