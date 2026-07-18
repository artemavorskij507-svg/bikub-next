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

export function BenefitsPage() {
  const { data, error, retry } = useRewardsData();
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  const b = data.benefits;
  if (!data.capabilities.benefits || !b) return <ContentCard><SectionHeader title={t('rewards.nav.benefits')} /><p className="cos-muted">{t('rewards.loyaltyDisclaimer')}</p></ContentCard>;
  return (
    <div className="cos-stack">
      <PageHeader title={t('rewards.nav.benefits')} />
      <ContentCard>
        <SectionHeader title={t('rewards.catalog')} />
        {b.catalog.length ? b.catalog.map((item) => (
          <MetadataRow key={item.key} label={item.name} value={`${points(item.pointsCost)} ${t('rewards.points')}${b.activated ? '' : ' · ' + t('rewards.notActivated')}`} />
        )) : <p className="cos-muted">{t('rewards.empty')}</p>}
        {!b.activated && <p className="cos-muted">{t('rewards.activationPending')}</p>}
      </ContentCard>
    </div>
  );
}
