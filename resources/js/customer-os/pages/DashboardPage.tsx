import { getDashboard } from '../api/dashboard';
import { navigate, paths } from '../app/routes';
import { useOwnedOrderUpdates } from '../hooks/useOwnedOrderUpdates';
import { EmptyState } from '../components/feedback/EmptyState';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { OrderCard } from '../components/orders/OrderCard';
import { OrderStatusBadge } from '../components/orders/OrderStatusBadge';
import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, CompactListRow, ContentCard, HeroCard, PaymentBadge, SectionHeader } from '../components/shared/ProductUI';
import { useAsync } from '../hooks/useAsync';
import { t } from '../i18n';
import { formatDate } from '../utilities/formatDate';
import { scenarioLabel } from '../utilities/scenario';
import { statusLabel } from '../utilities/status';

export function DashboardPage() {
  const { data, error, retry } = useAsync(getDashboard);
  const orderIds = data ? [...new Set([data.activeOrder?.id, ...data.recentOrders.map(order => order.id)].filter((id): id is number => typeof id === 'number').map(String))] : [];
  useOwnedOrderUpdates(orderIds, undefined, retry);
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  const active = data.activeOrder;
  return <div className="cos-stack">
    <PageHeader title={t('dashboard.title')}><ActionButton variant="primary" onClick={() => navigate(paths.newOrder)}>{t('nav.newOrder')}</ActionButton></PageHeader>
    {active ? <HeroCard className="cos-order-hero">
      <div className="cos-hero-copy">
        <span className="cos-eyebrow">{t('dashboard.current')}</span>
        <h2>{scenarioLabel(active.scenarioKey, active.scenario)}</h2>
        <div className="cos-hero-meta"><strong>{active.number}</strong><OrderStatusBadge status={active.status} /><PaymentBadge settled={active.paymentStatus === 'paid'}>{statusLabel(active.paymentStatus)}</PaymentBadge><span>{formatDate(active.createdAt)}</span></div>
        <div className="cos-progress" aria-label={statusLabel(active.status)}><span style={{ width: active.status === 'completed' ? '100%' : active.status === 'in_progress' ? '72%' : active.status === 'accepted' ? '46%' : '22%' }} /></div>
        <ActionButton onClick={() => navigate(`/account/orders/${active.id}`)}>{t('dashboard.open')} <span aria-hidden="true">→</span></ActionButton>
      </div>
    </HeroCard> : <HeroCard tone="action"><div className="cos-hero-copy"><span className="cos-eyebrow">BiKuBe</span><h2>{t('dashboard.ready')}</h2><p>{t('dashboard.readyBody')}</p><ActionButton variant="primary" onClick={() => navigate(paths.newOrder)}>{t('service.select')}</ActionButton></div></HeroCard>}
    <div className="cos-module-grid">
      <button onClick={() => navigate(paths.finance)}><strong>{t('nav.finance')}</strong><span>{t('dashboard.financeBody')}</span></button>
      <button onClick={() => navigate(paths.documents)}><strong>{t('nav.documents')}</strong><span>{t('dashboard.documentsBody')}</span></button>
      <button onClick={() => navigate(paths.paymentMethods)}><strong>{t('nav.paymentMethods')}</strong><span>{t('dashboard.paymentMethodsBody')}</span></button>
      <button onClick={() => navigate(paths.notifications)}><strong>{t('nav.notifications')}</strong><span>{t('dashboard.notificationsBody')}</span></button>
      <button onClick={() => navigate(paths.rewards)}><strong>{t('nav.rewards')}</strong><span>{t('dashboard.rewardsBody')}</span></button>
      <button onClick={() => navigate(paths.settings)}><strong>{t('nav.settings')}</strong><span>{t('dashboard.settingsBody')}</span></button>
      <button onClick={() => navigate(paths.security)}><strong>{t('nav.security')}</strong><span>{t('dashboard.securityBody')}</span></button>
    </div>
    <div className="cos-grid">
      <ContentCard><SectionHeader title={t('dashboard.orders')} action={<button className="cos-link" onClick={() => navigate(paths.orders)}>{t('all')} →</button>} />{data.recentOrders.length ? data.recentOrders.slice(0, 4).map(order => <OrderCard key={order.id} order={order} />) : <EmptyState title={t('dashboard.ordersEmptyTitle')} body={t('dashboard.ordersEmptyBody')} />}</ContentCard>
      <div className="cos-stack cos-dashboard-rail">
        <ContentCard><SectionHeader title={t('dashboard.support')} action={<button className="cos-link" onClick={() => navigate(paths.support)}>{t('nav.support')} →</button>} />{data.supportAttention.length ? data.supportAttention.map(ticket => <CompactListRow key={ticket.id} icon="?" title={ticket.subject} description={ticket.number} meta={formatDate(ticket.updatedAt)} onClick={() => navigate(`/account/support/${ticket.id}`)} />) : <EmptyState title={t('dashboard.supportEmptyTitle')} body={t('dashboard.supportEmptyBody')} />}</ContentCard>
        {data.documents.length > 0 && <ContentCard><SectionHeader title={t('dashboard.documents')} action={<button className="cos-link" onClick={() => navigate(paths.billing)}>{t('all')} →</button>} />{data.documents.slice(0, 3).map(document => <CompactListRow key={document.id} icon="▤" title={document.number} description={statusLabel(document.status)} meta={formatDate(document.issuedAt)} />)}</ContentCard>}
      </div>
    </div>
  </div>;
}
