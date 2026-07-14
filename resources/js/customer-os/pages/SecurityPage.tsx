import { FormEvent, useState } from 'react';
import { ApiError } from '../api/client';
import { getSecurity, updatePassword } from '../api/security';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { PageHeader } from '../components/shared/PageHeader';
import { Surface } from '../components/shared/Surface';
import { useAsync } from '../hooks/useAsync';
import { t } from '../i18n';
const empty = { current_password: '', password: '', password_confirmation: '' };
export function SecurityPage() {
  const { data, error, retry } = useAsync(getSecurity);
  const [values, setValues] = useState(empty); const [errors, setErrors] = useState<Record<string,string[]>>({});
  const [busy, setBusy] = useState(false); const [ok, setOk] = useState(false); const [visible, setVisible] = useState(false);
  if (error) return <ErrorState retry={retry} />; if (!data) return <LoadingState />;
  const field = (name: keyof typeof values, label: string, autocomplete: string) => <label>{label}<input type={visible ? 'text' : 'password'} value={values[name]} autoComplete={autocomplete} onChange={event => setValues({...values,[name]:event.target.value})}/>{errors[name]?.map(item => <span className="cos-field-error" key={item}>{item}</span>)}</label>;
  async function submit(event: FormEvent) { event.preventDefault(); setBusy(true); setErrors({}); setOk(false); try { await updatePassword(values.current_password, values.password, values.password_confirmation); setValues(empty); setOk(true); } catch (caught) { if (caught instanceof ApiError) setErrors(caught.errors); } finally { setBusy(false); } }
  return <div className="cos-stack"><PageHeader title={t('security.title')} /><Surface><p>{data.emailVerified ? t('security.emailVerified') : t('security.emailUnverified')}</p><form className="cos-form" onSubmit={submit}>{field('current_password',t('security.currentPassword'),'current-password')}{field('password',t('security.newPassword'),'new-password')}{field('password_confirmation',t('security.confirmPassword'),'new-password')}<p>{t('security.requirements')}</p><button type="button" onClick={() => setVisible(!visible)}>{visible ? t('security.hide') : t('security.show')}</button><button className="cos-primary" disabled={busy}>{busy ? t('security.saving') : t('security.save')}</button>{ok && <p role="status">{t('security.saved')}</p>}</form></Surface><Surface><h2>{t('unavailable.title')}</h2><ul><li>{t('security.twoFactor')}</li><li>{t('security.passkeys')}</li><li>{t('security.sessions')}</li><li>{t('security.loginHistory')}</li></ul></Surface></div>;
}
