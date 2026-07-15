import { useMemo, useState } from 'react';
import { getDocuments } from '../api/documents';
import { getFinance, getPaymentMethods } from '../api/finance';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { GlowField } from '../components/shared/GlowField';
import { PageHeader } from '../components/shared/PageHeader';
import { CompactListRow, ContentCard, SectionHeader, StatusBadge } from '../components/shared/ProductUI';
import { useAsync } from '../hooks/useAsync';
import { getLocale, t } from '../i18n';
import { formatDate } from '../utilities/formatDate';
import { formatMoney } from '../utilities/formatMoney';
import { statusLabel } from '../utilities/status';

type Tab = 'overview' | 'payments' | 'documents' | 'methods';
const tabs: Tab[] = ['overview', 'payments', 'documents', 'methods'];

export function MoneyDocumentsPage() {
  const finance = useAsync(getFinance);
  const documents = useAsync(getDocuments);
  const methods = useAsync(getPaymentMethods);
  const requestedView = new URLSearchParams(location.search).get('view');
  const [tab, setTabState] = useState<Tab>(tabs.includes(requestedView as Tab) ? requestedView as Tab : 'overview');
  const [query, setQuery] = useState('');
  const normalized = query.trim().toLocaleLowerCase();
  const filteredPayments = useMemo(() => finance.data?.payments.filter(item => `${item.number} ${item.orderNumber ?? ''}`.toLocaleLowerCase().includes(normalized)) ?? [], [finance.data, normalized]);
  const filteredDocuments = useMemo(() => documents.data?.filter(item => `${item.number} ${item.type} ${item.orderNumber ?? ''}`.toLocaleLowerCase().includes(normalized)) ?? [], [documents.data, normalized]);
  const retry = () => { finance.retry(); documents.retry(); methods.retry(); };
  const setTab = (next: Tab) => {
    const url = new URL(window.location.href);
    url.searchParams.set('view', next);
    window.history.replaceState({}, '', url);
    setTabState(next);
  };

  if (finance.error || documents.error || methods.error) return <ErrorState retry={retry} />;
  if (!finance.data || !documents.data || !methods.data) return <LoadingState />;
  const methodRows = Object.entries(methods.data.providers) as [keyof typeof methods.data.providers, (typeof methods.data.providers)[keyof typeof methods.data.providers]][];

  return <div className="cos-stack cos-money-hub">
    <PageHeader eyebrow={t('money.eyebrow')} title={t('money.title')}><p>{t('money.description')}</p></PageHeader>
    <nav className="cos-money-tabs" aria-label={t('money.title')}>{tabs.map(item => <button key={item} aria-current={tab === item ? 'page' : undefined} onClick={() => setTab(item)}>{t(`money.tabs.${item}` as any)}</button>)}</nav>
    {(tab === 'payments' || tab === 'documents') && <GlowField type="search" label={t('money.search')} value={query} onChange={event => setQuery(event.target.value)} state={normalized ? 'success' : 'idle'} />}

    {tab === 'overview' && <ContentCard className="cos-money-overview"><SectionHeader title={t('money.overviewTasks')} description={t('money.overviewHelp')} />{finance.data.payments.slice(0, 2).map(payment => <CompactListRow key={payment.id} title={payment.number} description={t('money.payments')} meta={`${formatDate(payment.createdAt, getLocale())} · ${formatMoney(payment.amount, payment.currency || 'NOK', getLocale())}`} badge={<StatusBadge tone={payment.status === 'captured' || payment.status === 'paid' ? 'success' : 'neutral'}>{statusLabel(payment.status)}</StatusBadge>} />)}{finance.data.recentDocuments.slice(0, 2).map(document => <CompactListRow key={document.id} title={document.number} description={t('money.documents')} meta={`${formatDate(document.issuedAt, getLocale())} · ${formatMoney(document.total, document.currency || 'NOK', getLocale())}`} badge={<StatusBadge tone={document.status === 'paid' ? 'success' : 'neutral'}>{statusLabel(document.status)}</StatusBadge>} />)}<CompactListRow title={t('money.methods')} description={t('money.methodsTask')} meta={methodRows.filter(([, item]) => item.productionReady).length} /></ContentCard>}

    {tab === 'payments' && <ContentCard><SectionHeader title={t('finance.paymentHistory')} />{filteredPayments.length ? filteredPayments.map(payment => <CompactListRow key={payment.id} title={payment.number} description={payment.orderNumber ? `${t('order.number')} ${payment.orderNumber}` : t('finance.paymentRecord')} meta={`${formatDate(payment.createdAt, getLocale())} · ${formatMoney(payment.amount, payment.currency || 'NOK', getLocale())}`} badge={<StatusBadge tone={payment.status === 'captured' || payment.status === 'paid' ? 'success' : 'neutral'}>{statusLabel(payment.status)}</StatusBadge>} />) : <p className="cos-muted-copy">{t('finance.emptyPaymentsBody')}</p>}</ContentCard>}

    {tab === 'documents' && <ContentCard><SectionHeader title={t('documents.title')} />{filteredDocuments.length ? filteredDocuments.map(document => <CompactListRow key={document.id} title={document.number} description={`${document.type}${document.orderNumber ? ` · ${t('order.number')} ${document.orderNumber}` : ''}`} meta={`${formatDate(document.issuedAt, getLocale())} · ${formatMoney(document.total, document.currency || 'NOK', getLocale())}`} badge={<StatusBadge tone={document.status === 'paid' ? 'success' : 'neutral'}>{statusLabel(document.status)}</StatusBadge>} />) : <div className="cos-document-empty-compact"><strong>{t('documents.emptyTitle')}</strong><span>{t('documents.emptyBody')}</span></div>}</ContentCard>}

    {tab === 'methods' && <ContentCard><SectionHeader title={t('money.blockerMatrix')} description={t('money.blockerHelp')} /><div className="cos-payment-readiness-table" role="table" aria-label={t('money.blockerMatrix')}><div role="row" className="is-header"><span role="columnheader">{t('money.method')}</span><span role="columnheader">{t('money.configPresent')}</span><span role="columnheader">{t('money.accountReady')}</span><span role="columnheader">{t('money.sandboxReady')}</span><span role="columnheader">{t('money.productionReady')}</span><span role="columnheader">{t('money.missing')}</span></div>{methodRows.map(([key, method]) => <div role="row" key={key}><strong role="cell">{t(`money.method.${key}` as any)}</strong>{(['configPresent','accountReady','sandboxReady','productionReady'] as const).map(field => <span role="cell" key={field}><StatusBadge tone={method[field] ? 'success' : 'neutral'}>{t(method[field] ? 'yes' : 'no')}</StatusBadge></span>)}<span role="cell" className="cos-method-missing">{method.missingExactItems.length ? method.missingExactItems.join(', ') : t('money.noneMissing')}</span></div>)}</div><p className="cos-muted-copy">{t('payments.noLinkingTruth')}</p></ContentCard>}
  </div>;
}
