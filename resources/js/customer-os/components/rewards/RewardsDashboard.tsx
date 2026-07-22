import { getRewards } from '../../api/rewards';
import { useAsync } from '../../hooks/useAsync';
import { LoadingState } from '../feedback/LoadingState';
import { ErrorState } from '../feedback/ErrorState';
import { ContentCard, SectionHeader, StatusBadge } from '../shared/ProductUI';
import { t } from '../../i18n';
import { RewardsSummary } from './RewardsSummary';
import { RewardsHistory } from './RewardsHistory';

export function RewardsDashboard() {
  const { data, error, retry } = useAsync(getRewards);
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  return <div className="cos-stack">
    <ContentCard>
      <div className="cos-rewards-policy"><SectionHeader title={t('rewards.balanceTitle')} /><StatusBadge tone={data.capabilities.policy.program ? 'success' : 'neutral'}>{data.capabilities.policy.program ? t('rewards.on') : t('rewards.off')}</StatusBadge></div>
      <RewardsSummary summary={data.summary} />
      <p className="cos-muted">{t('rewards.loyaltyDisclaimer')}</p>
    </ContentCard>
    <ContentCard>
      <SectionHeader title={t('rewards.redemptionAvailability')} />
      <div className="cos-rewards-unavailable" role="status"><strong>{t('rewards.redemptionUnavailable')}</strong><span>{t('rewards.redemptionUnavailableBody')}</span></div>
    </ContentCard>
    <ContentCard><SectionHeader title={t('rewards.history')} /><RewardsHistory data={data} /></ContentCard>
  </div>;
}
