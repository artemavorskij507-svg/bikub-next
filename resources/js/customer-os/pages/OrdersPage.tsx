import { useEffect, useState } from 'react';
import { getOrders } from '../api/orders';
import { navigate, paths } from '../app/routes';
import { EmptyState } from '../components/feedback/EmptyState';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { OrderCard } from '../components/orders/OrderCard';
import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, ContentCard, SegmentedControl } from '../components/shared/ProductUI';
import { GlowField } from '../components/shared/GlowField';
import { useAsync } from '../hooks/useAsync';
import { t } from '../i18n';
import { scenarioLabel } from '../utilities/scenario';
import { isActiveStatus } from '../utilities/status';

type Filter = 'active'|'all'|'history';
export function OrdersPage() {
  const { data, error, retry } = useAsync(getOrders);
  const [query, setQuery] = useState('');
  const [filter, setFilter] = useState<Filter>('active');
  useEffect(() => { const handler = (event: KeyboardEvent) => { if (event.key === '/' && !(event.target instanceof HTMLInputElement)) { event.preventDefault(); document.querySelector<HTMLInputElement>('.cos-search input')?.focus(); } }; addEventListener('keydown', handler); return () => removeEventListener('keydown', handler); }, []);
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  const normalized = query.trim().toLocaleLowerCase();
  const shown = data.filter(order => (filter === 'all' || (filter === 'active') === isActiveStatus(order.status)) && `${order.number} ${scenarioLabel(order.scenarioKey, order.scenario)}`.toLocaleLowerCase().includes(normalized));
  const emptyTitle = normalized ? t('orders.searchEmptyTitle') : filter === 'active' ? t('orders.none') : t('orders.none');
  const emptyBody = normalized ? t('orders.searchEmptyBody') : t('dashboard.ordersEmptyBody');
  return <div className="cos-stack">
    <PageHeader title={t('orders.title')}><ActionButton variant="primary" onClick={() => navigate(paths.newOrder)}>{t('nav.newOrder')}</ActionButton></PageHeader>
    <div className="cos-toolbar"><GlowField type="search" label={t('search')} value={query} onChange={event => setQuery(event.target.value)} state={normalized ? 'success' : 'idle'} /><SegmentedControl value={filter} label={t('orders.title')} onChange={setFilter} options={[{value:'active',label:t('active')},{value:'all',label:t('all')},{value:'history',label:t('history')}]} /></div>
    <ContentCard className="cos-orders-list">{shown.length ? shown.map(order => <OrderCard key={order.id} order={order} />) : <EmptyState title={emptyTitle} body={emptyBody} />}</ContentCard>
  </div>;
}
