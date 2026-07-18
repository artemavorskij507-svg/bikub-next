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

export function LoyaltyPage() {
  const { data, error, retry } = useRewardsData();
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  if (!data.capabilities.loyalty) return <ContentCard><SectionHeader title={t('rewards.nav.loyalty')} /><p className="cos-muted">{t('rewards.loyaltyDisclaimer')}</p></ContentCard>;
  return (
    <div className="cos-stack">
      <PageHeader title={t('rewards.nav.loyalty')} />
      <ContentCard>
        <div className="cos-rewards-balance">
          <div><strong>{points(data.balance)}</strong><span>{t('rewards.points')}</span></div>
          <div><strong>{points(data.pending)}</strong><span>{t('rewards.pending')}</span></div>
          <div><strong>{points(data.lifetime.earned)}</strong><span>{t('rewards.lifetimeEarned')}</span></div>
        </div>
        <p className="cos-muted">{t('rewards.loyaltyDisclaimer')}</p>
      </ContentCard>
      {data.bonuses.length > 0 && (
        <ContentCard><SectionHeader title={t('rewards.bonuses')} />
          {data.bonuses.map((b) => <MetadataRow key={b.id} label={b.name} value={`${points(b.points)} · ${b.status}`} />)}
        </ContentCard>
      )}
      <ContentCard><SectionHeader title={t('rewards.history')} />
        {data.ledger.length ? data.ledger.map((e) => (
          <MetadataRow key={e.id} label={e.reason ?? e.type} value={`${e.delta > 0 ? '+' : ''}${points(e.delta)}${e.createdAt ? ' · ' + formatDate(e.createdAt, getLocale()) : ''}`} accent={e.delta > 0} />
        )) : <p className="cos-muted">{t('rewards.empty')}</p>}
      </ContentCard>
    </div>
  );
}
