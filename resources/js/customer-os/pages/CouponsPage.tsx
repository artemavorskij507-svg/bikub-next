import { getRewards, type RewardsData } from '../api/rewards';
import { useAsync } from '../hooks/useAsync';
import { LoadingState } from '../components/feedback/LoadingState';
import { ErrorState } from '../components/feedback/ErrorState';
import { PageHeader } from '../components/shared/PageHeader';
import { ContentCard, SectionHeader, StatusBadge, MetadataRow } from '../components/shared/ProductUI';
import { t, tr, getLocale } from '../i18n';
import { formatDate } from '../utilities/formatDate';

function useRewardsData() {
  const { data, error, retry } = useAsync(getRewards);
  return { data, error, retry };
}

function points(n: number): string {
  return new Intl.NumberFormat(getLocale(), { maximumFractionDigits: 0 }).format(n);
}

export function CouponsPage() {
  const { data, error, retry } = useRewardsData();
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  if (!data.capabilities.coupons) return <ContentCard><SectionHeader title={t('rewards.nav.coupons')} /><p className="cos-muted">{t('rewards.couponDisclaimer')}</p></ContentCard>;
  return (
    <div className="cos-stack">
      <PageHeader title={t('rewards.nav.coupons')} />
      <ContentCard><SectionHeader title={t('rewards.nav.coupons')} />
        {data.coupons.length ? data.coupons.map((c) => (
          <MetadataRow key={c.id} label={c.title} value={`${c.store ?? ''} · ${c.status}${c.expiresAt ? ' · ' + formatDate(c.expiresAt, getLocale()) : ''}`} accent={c.status === 'active'} />
        )) : <p className="cos-muted">{t('rewards.empty')}</p>}
      </ContentCard>
    </div>
  );
}
