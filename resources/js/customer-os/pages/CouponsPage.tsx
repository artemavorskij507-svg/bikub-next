import { PageHeader } from '../components/shared/PageHeader';
import { ContentCard, SectionHeader } from '../components/shared/ProductUI';
import { t } from '../i18n';

export function CouponsPage() { return <div className="cos-stack"><PageHeader title={t('rewards.nav.coupons')} /><ContentCard><SectionHeader title={t('rewards.couponsUnavailable')} /><p className="cos-muted">{t('rewards.couponDisclaimer')}</p></ContentCard></div>; }
