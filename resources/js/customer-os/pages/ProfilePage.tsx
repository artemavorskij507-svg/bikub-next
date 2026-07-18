import { useEffect, useState } from 'react';
import { confirmPhoneVerification, getProfile, requestPhoneVerification, updateProfile } from '../api/profile';
import { AvatarSection } from '../components/profile/AvatarSection';
import { ApiError } from '../api/client';
import { navigate, paths } from '../app/routes';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, CapabilityCard, ContentCard, IdentityCard, MetadataRow, SectionHeader, StatusBadge } from '../components/shared/ProductUI';
import { useAsync } from '../hooks/useAsync';
import { t } from '../i18n';
import { formatDate } from '../utilities/formatDate';

const countryCodes = [
  { code: '+47', flag: '🇳🇴', name: 'Norge' },
  { code: '+46', flag: '🇸🇪', name: 'Sverige' },
  { code: '+45', flag: '🇩🇰', name: 'Danmark' },
  { code: '+358', flag: '🇫🇮', name: 'Suomi' },
  { code: '+44', flag: '🇬🇧', name: 'United Kingdom' },
  { code: '+49', flag: '🇩🇪', name: 'Deutschland' },
  { code: '+48', flag: '🇵🇱', name: 'Polska' },
  { code: '+380', flag: '🇺🇦', name: 'Україна' },
  { code: '+370', flag: '🇱🇹', name: 'Lietuva' },
  { code: '+1', flag: '🇺🇸', name: 'USA / Canada' },
] as const;

const apiMessage = (caught: unknown, field?: string) => caught instanceof ApiError
  ? (field ? caught.errors[field]?.[0] : undefined) || caught.message
  : t('error.body');

function splitInternationalPhone(phone: string | null) {
  if (!phone?.startsWith('+')) return { callingCode: '+47', national: phone ?? '' };
  const match = [...countryCodes].sort((a, b) => b.code.length - a.code.length).find(country => phone.startsWith(country.code));
  if (match) return { callingCode: match.code, national: phone.slice(match.code.length) };
  const custom = phone.match(/^(\+[1-9]\d{0,2})(.*)$/);
  return { callingCode: custom?.[1] ?? '+47', national: custom?.[2] ?? phone.slice(1) };
}

export function ProfilePage() {
  const { data, error, retry } = useAsync(getProfile);
  const [name, setName] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [callingCode, setCallingCode] = useState('+47');
  const [customCallingCode, setCustomCallingCode] = useState('');
  const [nationalPhone, setNationalPhone] = useState('');
  const [phoneInitialized, setPhoneInitialized] = useState(false);
  const [code, setCode] = useState('');
  const [pendingPhone, setPendingPhone] = useState<string | null>(null);
  const [cooldown, setCooldown] = useState(0);
  const [avatarVersion, setAvatarVersion] = useState(0);

  useEffect(() => {
    if (!data || phoneInitialized) return;
    const saved = splitInternationalPhone(data.phone);
    const common = countryCodes.some(country => country.code === saved.callingCode);
    setCallingCode(common ? saved.callingCode : 'custom');
    setCustomCallingCode(common ? '' : saved.callingCode);
    setNationalPhone(saved.national);
    setPhoneInitialized(true);
  }, [data, phoneInitialized]);

  useEffect(() => {
    if (cooldown <= 0) return;
    const timer = window.setInterval(() => setCooldown(value => Math.max(0, value - 1)), 1000);
    return () => window.clearInterval(timer);
  }, [cooldown > 0]);

  const loadThemePalette = () => {
    const selector = 'script[data-bkb-palette-loader="account"]';
    const existing = document.querySelector<HTMLScriptElement>(selector);
    if (existing) return existing;

    const script = document.createElement('script');
    script.dataset.bkbPaletteLoader = 'account';
    script.src = `/js/theme-palette.js?v=${Date.now()}`;
    script.defer = true;
    document.head.appendChild(script);
    return script;
  };

  useEffect(() => {
    loadThemePalette();
  }, []);

  useEffect(() => {
    const palette = document.querySelector<HTMLElement>('.customer-os-palette');
    const slot = document.getElementById('customer-os-palette-slot');
    if (!palette || !slot) return;

    slot.appendChild(palette);
    palette.hidden = false;

    return () => {
      document.body.appendChild(palette);
      palette.hidden = true;
    };
  }, [data]);

  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;

  const selectedCallingCode = callingCode === 'custom' ? customCallingCode : callingCode;
  const completePhone = `${selectedCallingCode}${nationalPhone.replace(/\D/g, '')}`;
  const value = name || data.name;
  const submit = async (event: React.FormEvent) => {
    event.preventDefault(); setBusy(true); setMessage('');
    try { await updateProfile(value); setName(''); setMessage(t('success.saved')); await retry(); }
    catch (caught) { setMessage(apiMessage(caught, 'name')); }
    finally { setBusy(false); }
  };
  const requestCode = async () => {
    setBusy(true); setMessage('');
    try {
      const result = await requestPhoneVerification(completePhone);
      const saved = splitInternationalPhone(result.phone);
      setNationalPhone(saved.national); setPendingPhone(result.phone); setCooldown(result.resendAfter);
      setMessage(t('profile.phoneCodeSent')); await retry();
    } catch (caught) { setMessage(apiMessage(caught, 'phone')); }
    finally { setBusy(false); }
  };
  const confirmCode = async () => {
    setBusy(true); setMessage('');
    try { await confirmPhoneVerification(code); setCode(''); setPendingPhone(null); setMessage(t('profile.phoneVerified')); await retry(); }
    catch (caught) { setMessage(apiMessage(caught, 'code')); }
    finally { setBusy(false); }
  };

  const awaitingCode = Boolean(pendingPhone) || Boolean(data.phone && !data.phoneVerified);
  const validCallingCode = /^\+[1-9]\d{0,2}$/.test(selectedCallingCode);
  return <div className="cos-stack">
    <PageHeader title={t('profile.title')} />
    <div id="customer-os-palette-slot" className="cos-palette-slot" />
    <IdentityCard initial={data.initial} avatarUrl={data.avatarUrl ? `${data.avatarUrl}?v=${avatarVersion}` : null} name={data.name} email={data.email} details={<div className="cos-identity-badges"><StatusBadge tone={data.emailVerified ? 'success' : 'warning'}>{data.emailVerified ? t('profile.verified') : t('security.emailUnverified')}</StatusBadge><StatusBadge tone={data.phoneVerified ? 'success' : awaitingCode ? 'warning' : 'neutral'}>{data.phoneVerified ? t('profile.phoneVerified') : t('profile.phoneUnverified')}</StatusBadge></div>} />
    <AvatarSection avatarUrl={data.avatarUrl ? data.avatarUrl + '?v=' + avatarVersion : null} onUploaded={async () => { setAvatarVersion(Date.now()); await retry(); }} />
    <div className="cos-grid cos-profile-grid">
      <ContentCard><SectionHeader title={t('profile.displayName')} /><form className="cos-form" onSubmit={submit}><label>{t('profile.displayName')}<input value={value} maxLength={120} onChange={event => setName(event.target.value)} /></label><dl className="cos-details"><MetadataRow label={t('profile.emailReadOnly')} value={data.email} /><MetadataRow label={t('settings.locale')} value={data.locale.toUpperCase()} /><MetadataRow label={t('profile.memberSince')} value={data.memberSince ? formatDate(data.memberSince) : '—'} /></dl><ActionButton variant="secondary" busy={busy} disabled={busy}>{t('profile.save')}</ActionButton></form></ContentCard>
      <ContentCard className="cos-phone-flow"><SectionHeader title={t('profile.phone')} description={data.phoneVerified ? t('profile.phoneVerified') : t('profile.phoneHelp')} /><ol className="cos-step-list"><li className={awaitingCode ? 'is-complete' : 'is-active'}><span>1</span><div><div className="cos-phone-fields"><label>{t('profile.phoneCountry')}<select value={callingCode} onChange={event => setCallingCode(event.target.value)}>{countryCodes.map(country => <option key={country.code} value={country.code}>{country.flag} {country.name} ({country.code})</option>)}<option value="custom">{t('profile.phoneOtherCountry')}</option></select></label>{callingCode === 'custom' && <label>{t('profile.phoneCallingCode')}<input inputMode="tel" value={customCallingCode} placeholder="+351" onChange={event => setCustomCallingCode(`+${event.target.value.replace(/\D/g, '').slice(0, 3)}`)} /></label>}<label className="cos-phone-national">{t('profile.phoneNational')}<input type="tel" inputMode="tel" autoComplete="tel-national" value={nationalPhone} placeholder="412 34 567" onChange={event => setNationalPhone(event.target.value)} /></label></div><ActionButton variant="secondary" busy={busy} disabled={busy || cooldown > 0 || !validCallingCode || !nationalPhone.replace(/\D/g, '')} onClick={requestCode}>{cooldown > 0 ? `${t('profile.phoneRequest')} (${cooldown}s)` : t('profile.phoneRequest')}</ActionButton></div></li><li className={awaitingCode ? 'is-active' : ''}><span>2</span><div><label>{t('profile.phoneCode')}<input inputMode="numeric" autoComplete="one-time-code" maxLength={6} disabled={!awaitingCode} value={code} onChange={event => setCode(event.target.value.replace(/\D/g, ''))} /></label><ActionButton variant="secondary" busy={busy} disabled={busy || !awaitingCode || code.length !== 6} onClick={confirmCode}>{t('profile.phoneConfirm')}</ActionButton></div></li></ol>{message && <p role="status" className="cos-alert">{message}</p>}</ContentCard>
    </div>
    <ContentCard className="cos-shortcuts"><SectionHeader title={t('profile.shortcuts')} /><div className="cos-capability-grid"><CapabilityCard icon="⚙" title={t('settings.title')} description={t('settings.locale')} action={<ActionButton variant="ghost" onClick={() => navigate(paths.settings)}>{t('actions.open')}</ActionButton>} /><CapabilityCard icon="⌾" title={t('security.title')} description={t('security.emailVerified')} action={<ActionButton variant="ghost" onClick={() => navigate(paths.security)}>{t('actions.open')}</ActionButton>} /><CapabilityCard icon="•" title={t('notifications.title')} description={t('notifications.emptyBody')} action={<ActionButton variant="ghost" onClick={() => navigate(paths.notifications)}>{t('actions.open')}</ActionButton>} /><CapabilityCard icon="?" title={t('support.title')} description={t('dashboard.supportEmptyBody')} action={<ActionButton variant="ghost" onClick={() => navigate(paths.support)}>{t('actions.open')}</ActionButton>} /></div></ContentCard>
  </div>;
}
