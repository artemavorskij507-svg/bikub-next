import { PageHeader } from '../components/shared/PageHeader';
import { ContentCard, SectionHeader } from '../components/shared/ProductUI';
import { t } from '../i18n';

export function ReferralsPage() { return <div className="cos-stack"><PageHeader title={t('rewards.nav.referrals')} /><ContentCard><SectionHeader title={t('rewards.referralsUnavailable')} /><p className="cos-muted">{t('rewards.referralDisclaimer')}</p></ContentCard></div>; }
