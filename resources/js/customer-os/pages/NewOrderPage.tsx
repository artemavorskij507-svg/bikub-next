import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, ServiceCard, StatusBadge } from '../components/shared/ProductUI';
import { t } from '../i18n';

const services = [
  { href:'/services/delivery', key:'service.groceries', mode:'service.catalog', icon:'▦', state:'success' },
  { href:'/services/delivery-bulky/request', key:'service.bulky', mode:'service.quote', icon:'▣', state:'warning' },
  { href:'/services/personal-task-errand/request', key:'service.errand', mode:'service.quote', icon:'✓', state:'warning' },
  { href:'/services/personal-task-errand/request', key:'service.retail', mode:'service.quote', icon:'⌂', state:'warning' },
  { href:'/services/moving-home/request', key:'service.moving', mode:'service.quote', icon:'↗', state:'warning' },
] as const;

export function NewOrderPage() {
  return <div className="cos-stack">
    <PageHeader eyebrow={t('service.truth')} title={t('nav.newOrder')} />
    <div className="cos-service-grid">{services.map(service => <ServiceCard key={service.key} icon={service.icon} title={t(service.key)} description={t(`${service.key}.description` as keyof typeof import('../i18n/en').default)} meta={<StatusBadge tone={service.state}>{t(service.mode)}</StatusBadge>} action={<ActionButton variant="primary" onClick={() => location.assign(service.href)}>{t('actions.open')} <span aria-hidden="true">→</span></ActionButton>} />)}</div>
  </div>;
}
