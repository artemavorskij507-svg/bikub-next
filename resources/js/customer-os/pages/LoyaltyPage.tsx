import { PageHeader } from '../components/shared/PageHeader';
import { RewardsDashboard } from '../components/rewards/RewardsDashboard';
import { t } from '../i18n';

export function LoyaltyPage() {
  return <div className="cos-stack"><PageHeader title={t('rewards.nav.loyalty')} /><RewardsDashboard /></div>;
}
