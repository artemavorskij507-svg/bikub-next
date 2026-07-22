import { PageHeader } from '../components/shared/PageHeader';
import { ContentCard, SectionHeader } from '../components/shared/ProductUI';
import { t } from '../i18n';

export function BenefitsPage() { return <div className="cos-stack"><PageHeader title={t('rewards.nav.benefits')} /><ContentCard><SectionHeader title={t('rewards.benefitsUnavailable')} /><div className="cos-rewards-unavailable" role="status"><strong>{t('rewards.redemptionUnavailable')}</strong><span>{t('rewards.redemptionUnavailableBody')}</span></div></ContentCard></div>; }
