import { FormEvent, ReactNode, useState } from 'react';
import { usePasskeyRegister } from '@laravel/passkeys/react';
import { ApiError } from '../api/client';
import { confirmPassword, confirmTwoFactor, disableTwoFactor, enableTwoFactor, getQrCode, getRecoveryCodes, getSecurity, getTwoFactorSecret, regenerateRecoveryCodes, removePasskey, revokeOtherSessions, revokeSession, updatePassword } from '../api/security';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { Icon, IconName } from '../components/shared/Icon';
import { ActionButton, ContentCard, StatusBadge } from '../components/shared/ProductUI';
import { useAsync } from '../hooks/useAsync';
import { t } from '../i18n';
import { formatDate } from '../utilities/formatDate';

const empty = { current_password: '', password: '', password_confirmation: '' };

function SecuritySection({ icon, title, state, help, children }: { icon: IconName; title: string; state: ReactNode; help: string; children?: ReactNode }) {
  return <ContentCard className="cos-security-section"><div className="cos-security-section-head"><span className="cos-security-icon"><Icon name={icon}/></span><div><h2>{title}</h2><p>{help}</p></div>{state}</div>{children && <div className="cos-security-body">{children}</div>}</ContentCard>;
}

export function SecurityPage() {
  const { data, error, retry } = useAsync(getSecurity);
  const [values, setValues] = useState(empty);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [busy, setBusy] = useState(false);
  const [feedback, setFeedback] = useState('');
  const [visible, setVisible] = useState(false);
  const [reauth, setReauth] = useState('');
  const [reauthenticated, setReauthenticated] = useState(false);
  const [sessionPassword, setSessionPassword] = useState('');
  const [code, setCode] = useState('');
  const [qr, setQr] = useState('');
  const [manualSecret, setManualSecret] = useState('');
  const [codes, setCodes] = useState<string[]>([]);
  const [authError, setAuthError] = useState('');
  const [passkeyName, setPasskeyName] = useState('');
  const passkey = usePasskeyRegister({ onSuccess: () => { setPasskeyName(''); setFeedback(t('security.passkeyAdded')); retry(); } });
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;

  const field = (name: keyof typeof values, label: string, autocomplete: string) => <label>{label}<input type={visible ? 'text' : 'password'} value={values[name]} autoComplete={autocomplete} onChange={event => setValues({ ...values, [name]: event.target.value })}/>{errors[name]?.map(item => <span className="cos-field-error" key={item}>{item}</span>)}</label>;
  async function submit(event: FormEvent) { event.preventDefault(); setBusy(true); setErrors({}); setFeedback(''); try { await updatePassword(values.current_password, values.password, values.password_confirmation); setValues(empty); setFeedback(t('security.saved')); } catch (caught) { if (caught instanceof ApiError) setErrors(caught.errors); } finally { setBusy(false); } }
  async function secured(action: () => Promise<unknown>, success?: string) { setAuthError(''); setFeedback(''); try { if (!reauthenticated) { await confirmPassword(reauth); setReauthenticated(true); setReauth(''); } await action(); if (success) setFeedback(success); await retry(); } catch { setAuthError(t('security.authError')); } }
  async function startTwoFactor() { await secured(async () => { await enableTwoFactor(); const [image, secret] = await Promise.all([getQrCode(), getTwoFactorSecret()]); setQr(image.svg); setManualSecret(secret.secretKey); }); }
  async function finishTwoFactor() { await secured(async () => { await confirmTwoFactor(code); setCode(''); setQr(''); setManualSecret(''); setCodes(await getRecoveryCodes()); }, t('security.twoFactorConfirmed')); }

  const verified = <StatusBadge tone={data.emailVerified ? 'success' : 'warning'}>{data.emailVerified ? t('security.verified') : t('security.actionRequired')}</StatusBadge>;
  return <div className="cos-stack cos-security-center">
    <header className="cos-security-heading"><div><span className="cos-eyebrow">{t('security.centerEyebrow')}</span><h1>{t('security.title')}</h1><p>{t('security.intro')}</p></div><Icon name="shield"/></header>
    {(feedback || authError) && <p className={`cos-security-feedback ${authError ? 'is-error' : 'is-success'}`} role={authError ? 'alert' : 'status'}>{authError || feedback}</p>}
    <SecuritySection icon="user-check" title={t('security.verificationTitle')} state={verified} help={data.emailVerified ? t('security.emailVerified') : t('security.emailUnverified')} />
    <SecuritySection icon="lock" title={t('security.passwordTitle')} state={<StatusBadge tone="success">{t('security.available')}</StatusBadge>} help={t('security.requirements')}><details className="cos-security-disclosure"><summary>{t('security.changePassword')}</summary><form className="cos-form" onSubmit={submit}>{field('current_password', t('security.currentPassword'), 'current-password')}{field('password', t('security.newPassword'), 'new-password')}{field('password_confirmation', t('security.confirmPassword'), 'new-password')}<div className="cos-form-actions"><button type="button" className="cos-icon-button" onClick={() => setVisible(!visible)}><Icon name={visible ? 'eye-off' : 'eye'}/>{visible ? t('security.hide') : t('security.show')}</button><ActionButton variant="primary" busy={busy} disabled={busy}>{t('security.save')}</ActionButton></div></form></details></SecuritySection>
    <SecuritySection icon="key" title={t('security.twoFactorTitle')} state={<StatusBadge tone={data.twoFactor.confirmed ? 'success' : 'warning'}>{data.twoFactor.confirmed ? t('security.enabled') : t('security.disabled')}</StatusBadge>} help={data.twoFactor.confirmed ? t('security.twoFactorEnabled') : t('security.twoFactorDisabled')}><div className="cos-security-actions">{!data.twoFactor.enabled && <ActionButton disabled={!reauth && !reauthenticated} onClick={startTwoFactor}>{t('security.twoFactorSetup')}</ActionButton>}{data.twoFactor.confirmed && <><ActionButton onClick={() => secured(async () => setCodes(await getRecoveryCodes()))}>{t('security.showRecovery')}</ActionButton><ActionButton onClick={() => secured(async () => { await regenerateRecoveryCodes(); setCodes(await getRecoveryCodes()); })}>{t('security.regenerateRecovery')}</ActionButton><ActionButton variant="danger" onClick={() => secured(disableTwoFactor, t('security.twoFactorDisabledFeedback'))}>{t('security.disable2fa')}</ActionButton></>}</div>{qr && <div className="cos-two-factor-setup"><div aria-label={t('security.qrLabel')} dangerouslySetInnerHTML={{ __html: qr }}/><p><strong>{t('security.manualSecret')}</strong> <code>{manualSecret}</code></p><label>{t('security.code')}<input inputMode="numeric" autoComplete="one-time-code" value={code} onChange={e => setCode(e.target.value)}/></label><ActionButton disabled={!code} onClick={finishTwoFactor}>{t('security.confirm2fa')}</ActionButton></div>}{codes.length > 0 && <ul className="cos-recovery-codes" aria-label={t('security.recoveryCodes')}>{codes.map(item => <li key={item}><code>{item}</code></li>)}</ul>}</SecuritySection>
    <SecuritySection icon="passkey" title={t('security.passkeysTitle')} state={<StatusBadge tone={data.passkeys.length ? 'success' : 'neutral'}>{data.passkeys.length ? t('security.configured') : t('security.notConfigured')}</StatusBadge>} help={t('security.passkeysHelp')}><div className="cos-security-actions"><label className="cos-inline-field"><span>{t('security.passkeyName')}</span><input value={passkeyName} onChange={e => setPasskeyName(e.target.value)}/></label><ActionButton disabled={(!reauth && !reauthenticated) || !passkeyName || passkey.isLoading || !passkey.isSupported} onClick={() => secured(() => passkey.register(passkeyName))}>{t('security.addPasskey')}</ActionButton></div>{passkey.error && <p role="alert" className="cos-field-error">{passkey.error}</p>}{data.passkeys.map(item => <div className="cos-security-list-row" key={item.id}><div><strong>{item.name}</strong><small>{item.authenticator || t('security.passkey')}</small></div><ActionButton variant="danger" onClick={() => secured(() => removePasskey(item.id), t('security.passkeyRemoved'))}>{t('security.removePasskey')}</ActionButton></div>)}</SecuritySection>
    <SecuritySection icon="devices" title={t('security.sessionsTitle')} state={<StatusBadge tone="info">{data.sessions.length}</StatusBadge>} help={t('security.sessionsHelp')}><label className="cos-inline-field"><span>{t('security.currentPassword')}</span><input type="password" autoComplete="current-password" value={sessionPassword} onChange={event => setSessionPassword(event.target.value)}/></label>{data.sessions.map(item => <div className="cos-security-list-row" key={item.id}><div><strong>{item.device || t('security.browser')}</strong><small>{item.current ? t('security.currentSession') : formatDate(item.lastActiveAt)}</small></div><ActionButton variant="danger" disabled={item.current || !sessionPassword} onClick={async () => { try { await revokeSession(item.id, sessionPassword); setSessionPassword(''); setFeedback(t('security.sessionRevoked')); await retry(); } catch { setAuthError(t('security.authError')); } }}>{t('security.revoke')}</ActionButton></div>)}<ActionButton variant="danger" disabled={!sessionPassword} onClick={async () => { try { await revokeOtherSessions(sessionPassword); setSessionPassword(''); setFeedback(t('security.sessionsRevoked')); await retry(); } catch { setAuthError(t('security.authError')); } }}>{t('security.revokeOthers')}</ActionButton></SecuritySection>
    <SecuritySection icon="history" title={t('security.historyTitle')} state={<StatusBadge>{data.history.length}</StatusBadge>} help={t('security.historyHelp')}>{data.history.length === 0 ? <p className="cos-muted-copy">{t('security.historyEmpty')}</p> : <ol className="cos-security-history">{data.history.map((item, index) => <li key={`${item.type}-${index}`}><Icon name="clock"/><div><strong>{t((`security.event.${item.type}`) as keyof typeof import('../i18n/en').default)}</strong><small>{[item.device, formatDate(item.createdAt)].filter(Boolean).join(' · ')}</small></div></li>)}</ol>}</SecuritySection>
    <ContentCard className="cos-reauth-bar"><div><strong>{t('security.reauthTitle')}</strong><p>{t('security.reauthHelp')}</p></div><label className="cos-inline-field"><span>{t('security.currentPassword')}</span><input type="password" autoComplete="current-password" value={reauth} onChange={e => setReauth(e.target.value)}/></label></ContentCard>
  </div>;
}
