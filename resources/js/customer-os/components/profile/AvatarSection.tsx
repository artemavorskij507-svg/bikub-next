import { useEffect, useState } from 'react';
import { ApiError } from '../../api/client';
import { uploadAvatar } from '../../api/profile';
import { ActionButton, ContentCard, SectionHeader } from '../shared/ProductUI';
import { t } from '../../i18n';

type Props = { avatarUrl: string | null; onUploaded: () => Promise<void> };
const allowed = ['image/jpeg', 'image/png', 'image/webp'];
const maxBytes = 2 * 1024 * 1024;

export function AvatarSection({ avatarUrl, onUploaded }: Props) {
  const [file, setFile] = useState<File | null>(null);
  const [preview, setPreview] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');

  useEffect(() => () => { if (preview) URL.revokeObjectURL(preview); }, [preview]);

  async function select(candidate: File | undefined) {
    setMessage('');
    if (!candidate) return;
    if (!allowed.includes(candidate.type)) { setFile(null); setPreview(null); setMessage(t('profile.avatarInvalidType')); return; }
    if (candidate.size > maxBytes) { setFile(null); setPreview(null); setMessage(t('profile.avatarTooLarge')); return; }
    const objectUrl = URL.createObjectURL(candidate);
    const image = new Image();
    image.onload = () => {
      if (image.width < 64 || image.height < 64) { URL.revokeObjectURL(objectUrl); setMessage(t('profile.avatarTooSmallDimensions')); return; }
      if (image.width > 4096 || image.height > 4096) { URL.revokeObjectURL(objectUrl); setMessage(t('profile.avatarTooLargeDimensions')); return; }
      setPreview(current => { if (current) URL.revokeObjectURL(current); return objectUrl; });
      setFile(candidate);
    };
    image.onerror = () => { URL.revokeObjectURL(objectUrl); setMessage(t('profile.avatarInvalidType')); };
    image.src = objectUrl;
  }

  async function submit() {
    if (!file) return;
    setBusy(true); setMessage('');
    try { await uploadAvatar(file); await onUploaded(); setFile(null); setMessage(t('profile.avatarSuccess')); }
    catch (caught) { setMessage(caught instanceof ApiError ? caught.errors.avatar?.[0] || t('profile.avatarFailed') : t('profile.avatarFailed')); }
    finally { setBusy(false); }
  }

  const visible = preview || avatarUrl;
  return <ContentCard><SectionHeader title={t('profile.avatarTitle')} description={`${t('profile.avatarFormats')} ${t('profile.avatarMaxSize')}`} />
    {visible && <img className="cos-avatar-preview" src={visible} alt={t('profile.avatarPreview')} />}
    <div className="cos-form-actions"><label className="cos-form">{t('profile.avatarChoose')}<input type="file" accept="image/jpeg,image/png,image/webp" disabled={busy} onChange={event => void select(event.target.files?.[0])} /></label>
      {file && <p>{file.name} · {(file.size / 1024 / 1024).toFixed(2)} MB</p>}
      <ActionButton type="button" variant="secondary" busy={busy} disabled={!file || busy} onClick={() => void submit()}>{busy ? t('profile.avatarUploading') : avatarUrl ? t('profile.avatarChange') : t('profile.avatarUpload')}</ActionButton>
    </div>{message && <p role="status" className="cos-alert">{message}</p>}
  </ContentCard>;
}
