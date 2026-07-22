import type { RewardsData } from '../../api/rewards';
import { getLocale, t } from '../../i18n';
import { formatDate } from '../../utilities/formatDate';
import { formatRewardPoints } from './RewardsSummary';

function when(value: string | null): string { return value ? formatDate(value, getLocale()) : ''; }
function order(value: string | null): string { return value ? `${t('rewards.order')} ${value}` : t('rewards.orderUnavailable'); }

export function RewardsHistory({ data }: { data: RewardsData }) {
  if (!data.earningHistory.length && !data.redemptionHistory.length && !data.reversalHistory.length) return <p className="cos-muted">{t('rewards.empty')}</p>;
  return <div className="cos-rewards-history">
    {data.earningHistory.map((entry) => <article className="cos-rewards-event" key={`earning-${entry.id}`}>
      <div><strong>{order(entry.orderNumber)}</strong><span>{t('rewards.earning')} · {entry.state}</span></div>
      <div><strong>+{formatRewardPoints(entry.pointsAwarded)}</strong><time>{when(entry.createdAt)}</time></div>
    </article>)}
    {data.redemptionHistory.map((entry) => <article className="cos-rewards-event" key={`redemption-${entry.id}`}>
      <div><strong>{order(entry.orderNumber)}</strong><span>{t('rewards.redemption')} · {entry.status} · {entry.allocations.length} {t('rewards.allocations')}</span></div>
      <div><strong>−{formatRewardPoints(entry.allocatedPoints)}</strong><time>{when(entry.createdAt)}</time></div>
    </article>)}
    {data.reversalHistory.map((entry) => <article className="cos-rewards-event" key={`reversal-${entry.id}`}>
      <div><strong>{order(entry.orderNumber)}</strong><span>{t('rewards.reversal')} · {entry.scope}</span></div>
      <div><strong>−{formatRewardPoints(entry.pointsReversed)}</strong><time>{when(entry.createdAt)}</time></div>
    </article>)}
  </div>;
}
