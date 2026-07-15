import { getRewards } from '../api/rewards';
import { useAsync } from '../hooks/useAsync';
import { LoadingState } from '../components/feedback/LoadingState';
import { ErrorState } from '../components/feedback/ErrorState';
import { PageHeader } from '../components/shared/PageHeader';
import { CapabilityCard, ContentCard, HeroCard, SectionHeader, StatusBadge } from '../components/shared/ProductUI';
import { t } from '../i18n';

export function RewardsPage(){
  const {data,error,retry}=useAsync(getRewards);
  if(error)return <ErrorState retry={retry}/>; if(!data)return <LoadingState/>;
  return <div className="cos-stack"><PageHeader title={t('rewards.title')} />
    <HeroCard><div className="cos-hero-copy"><StatusBadge tone="neutral">{data.state === 'read_only' ? t('readonly.title') : t('rewards.inactiveTitle')}</StatusBadge><h2>{t('rewards.inactiveTitle')}</h2><p>{t('rewards.inactiveBody')}</p></div></HeroCard>
    <ContentCard><SectionHeader title={t('rewards.title')} /><div className="cos-capability-grid"><CapabilityCard icon="↗" title={t('rewards.referralsUnavailable')} description={t('rewards.inactiveBody')} /><CapabilityCard icon="◇" title={t('rewards.couponsUnavailable')} description={t('rewards.inactiveBody')} /><CapabilityCard icon="✦" title={t('rewards.benefitsUnavailable')} description={t('rewards.inactiveBody')} /><CapabilityCard icon="◎" title={t('rewards.loyaltyUnavailable')} description={t('rewards.inactiveBody')} /></div></ContentCard>
  </div>;
}
