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

export function ReferralsPage() {
  const { data, error, retry } = useRewardsData();
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  if (!data.capabilities.referrals || !data.referral) return <ContentCard><SectionHeader title={t('rewards.nav.referrals')} /><p className="cos-muted">{t('rewards.referralDisclaimer')}</p></ContentCard>;
  const r = data.referral;
  return (
    <div className="cos-stack">
      <PageHeader title={t('rewards.nav.referrals')} />
      <ContentCard>
        <SectionHeader title={t('rewards.yourCode')} />
        <code className="cos-code">{r.code}</code>
        <p className="cos-muted">{t('rewards.shareLink')}</p>
        <code className="cos-code">{r.link}</code>
        <p className="cos-muted">{t('rewards.referralDisclaimer')}</p>
      </ContentCard>
      <ContentCard><SectionHeader title={t('rewards.referees')} />
        {r.referees.length ? r.referees.map((rf) => <MetadataRow key={rf.id} label={t('rewards.referee')} value={`${rf.status}${rf.createdAt ? ' · ' + formatDate(rf.createdAt, getLocale()) : ''}`} />) : <p className="cos-muted">{t('rewards.empty')}</p>}
      </ContentCard>
    </div>
  );
}
