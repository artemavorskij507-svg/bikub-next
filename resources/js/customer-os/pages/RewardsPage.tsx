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

export function RewardsPage() {
  const { data, error, retry } = useRewardsData();
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  const c = data.capabilities;
  const cards: Array<[string, string, boolean]> = [
    ['/account/rewards/loyalty', 'rewards.nav.loyalty', c.loyalty],
    ['/account/rewards/referrals', 'rewards.nav.referrals', c.referrals],
    ['/account/rewards/coupons', 'rewards.nav.coupons', c.coupons],
    ['/account/rewards/benefits', 'rewards.nav.benefits', c.benefits],
  ];
  return (
    <div className="cos-stack">
      <PageHeader title={t('rewards.title')} />
      <ContentCard>
        <SectionHeader title={t('rewards.balanceTitle')} />
        <div className="cos-rewards-balance">
          <div><strong>{points(data.balance)}</strong><span>{t('rewards.points')}</span></div>
          <div><strong>{points(data.pending)}</strong><span>{t('rewards.pending')}</span></div>
          <div><strong>{points(data.lifetime.earned)}</strong><span>{t('rewards.lifetimeEarned')}</span></div>
        </div>
        <p className="cos-muted">{t('rewards.loyaltyDisclaimer')}</p>
      </ContentCard>
      <ContentCard>
        <SectionHeader title={t('rewards.sections')} />
        <div className="cos-capability-grid">
          {cards.map(([route, key, on]) => (
            <a key={route} className="cos-reward-link" href={route} onClick={(e) => { e.preventDefault(); history.pushState({}, '', route); dispatchEvent(new PopStateEvent('popstate')); }}>
              <span className="cos-reward-link-title">{tr(key)}</span>
              {on ? <StatusBadge tone="success">{t('rewards.on')}</StatusBadge> : <StatusBadge tone="neutral">{t('rewards.off')}</StatusBadge>}
            </a>
          ))}
        </div>
      </ContentCard>
    </div>
  );
}
