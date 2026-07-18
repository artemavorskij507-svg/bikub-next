import { useRef, useState } from 'react';
import { getDiscountCards, createDiscountCard, deleteDiscountCard, type DiscountCard } from '../api/discountCards';
import { useAsync } from '../hooks/useAsync';
import { LoadingState } from '../components/feedback/LoadingState';
import { ErrorState } from '../components/feedback/ErrorState';
import { PageHeader } from '../components/shared/PageHeader';
import { ContentCard, SectionHeader, ActionButton } from '../components/shared/ProductUI';
import { t } from '../i18n';
import { formatDate } from '../utilities/formatDate';
import { getLocale } from '../i18n';

export function DiscountCardsPage() {
  const { data, error, retry } = useAsync(getDiscountCards);
  const [busy, setBusy] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);
  const [store, setStore] = useState('');
  const [label, setLabel] = useState('');
  const [number, setNumber] = useState('');
  const [file, setFile] = useState<File | null>(null);
  const fileRef = useRef<HTMLInputElement>(null);

  const cards: DiscountCard[] = data?.cards ?? [];

  const submit = async () => {
    setFormError(null);
    if (!store.trim()) {
      setFormError(t('discountCards.storeRequired'));
      return;
    }
    const fd = new FormData();
    fd.append('store_name', store.trim());
    if (label.trim()) fd.append('card_label', label.trim());
    if (number.trim()) fd.append('card_number', number.trim());
    if (file) fd.append('image', file);
    setBusy(true);
    try {
      await createDiscountCard(fd);
      setStore('');
      setLabel('');
      setNumber('');
      setFile(null);
      if (fileRef.current) fileRef.current.value = '';
      retry();
    } catch {
      setFormError(t('discountCards.uploadFailed'));
    } finally {
      setBusy(false);
    }
  };

  const remove = async (id: number) => {
    await deleteDiscountCard(id);
    retry();
  };

  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;

  return (
    <div className="cos-stack">
      <PageHeader title={t('discountCards.title')} />
      <ContentCard>
        <p className="cos-muted">{t('discountCards.intro')}</p>
        <div className="cos-field">
          <label>{t('discountCards.store')}</label>
          <input value={store} onChange={(e) => setStore(e.target.value)} placeholder="Rema 1000, Coop, KIWI..." maxLength={120} />
        </div>
        <div className="cos-field">
          <label>{t('discountCards.label')}</label>
          <input value={label} onChange={(e) => setLabel(e.target.value)} maxLength={120} />
        </div>
        <div className="cos-field">
          <label>{t('discountCards.number')}</label>
          <input value={number} onChange={(e) => setNumber(e.target.value)} maxLength={120} />
        </div>
        <div className="cos-field">
          <label>{t('discountCards.image')}</label>
          <input ref={fileRef} type="file" accept="image/jpeg,image/png,image/webp" onChange={(e) => setFile(e.target.files?.[0] ?? null)} />
        </div>
        {formError && <p className="cos-field-error">{formError}</p>}
        <ActionButton variant="primary" busy={busy} onClick={submit}>{t('discountCards.add')}</ActionButton>
      </ContentCard>
      <ContentCard>
        <SectionHeader title={t('discountCards.saved')} />
        {cards.length ? (
          <div className="cos-discount-grid">
            {cards.map((c) => (
              <article key={c.id} className="cos-discount-card">
                {c.hasImage && c.imageUrl ? <img src={c.imageUrl} alt={c.storeName} className="cos-discount-img" /> : <div className="cos-discount-img cos-discount-img-empty">{c.storeName.slice(0, 2)}</div>}
                <div className="cos-discount-body">
                  <strong>{c.storeName}</strong>
                  {c.cardLabel && <span>{c.cardLabel}</span>}
                  {c.cardNumber && <code>{c.cardNumber}</code>}
                  {c.createdAt && <small>{formatDate(c.createdAt, getLocale())}</small>}
                </div>
                <button className="cos-toast-dismiss" aria-label={t('discountCards.remove')} onClick={() => remove(c.id)}>×</button>
              </article>
            ))}
          </div>
        ) : (
          <p className="cos-muted">{t('discountCards.empty')}</p>
        )}
      </ContentCard>
    </div>
  );
}
