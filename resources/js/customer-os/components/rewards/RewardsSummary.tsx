import type { RewardsSummary as Summary } from '../../api/rewards';
import { getLocale, t } from '../../i18n';
import { formatDate } from '../../utilities/formatDate';

export function formatRewardPoints(value: number): string {
  return new Intl.NumberFormat(getLocale(), { maximumFractionDigits: 0 }).format(value);
}

export function RewardsSummary({ summary }: { summary: Summary }) {
  const entries: Array<[string, number]> = [
    [t('rewards.availablePoints'), summary.availablePoints],
    [t('rewards.pendingEarningPoints'), summary.pendingEarningPoints],
    [t('rewards.reservedRedemptionPoints'), summary.reservedRedemptionPoints],
    [t('rewards.expiringPoints'), summary.expiringPoints],
  ];
  return <>
    <div className="cos-rewards-summary">
      {entries.map(([label, value]) => <div className="cos-rewards-metric" key={label}><strong>{formatRewardPoints(value)}</strong><span>{label}</span></div>)}
    </div>
    {summary.nextExpiryAt && <p className="cos-rewards-note">{t('rewards.nextExpiry')}: {formatDate(summary.nextExpiryAt, getLocale())}</p>}
    {summary.debtPoints > 0 && <div className="cos-rewards-debt"><strong>{formatRewardPoints(summary.debtPoints)} {t('rewards.points')}</strong><span>{t('rewards.debtTruth')}</span></div>}
  </>;
}
