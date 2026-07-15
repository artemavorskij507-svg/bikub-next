import { acceptProof, disputeProof, getOrder, getTracking } from '../api/orders';
import type { Tracking } from '../types/order';
import { navigate, paths } from '../app/routes';
import { EmptyState } from '../components/feedback/EmptyState';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { OrderStatusBadge } from '../components/orders/OrderStatusBadge';
import { OrderTimeline } from '../components/orders/OrderTimeline';
import { Icon } from '../components/shared/Icon';
import { ActionButton, CompactListRow, ContentCard, MetadataRow, PaymentBadge, SectionHeader, StatusBadge } from '../components/shared/ProductUI';
import { useAsync } from '../hooks/useAsync';
import { useOwnedOrderUpdates } from '../hooks/useOwnedOrderUpdates';
import { t } from '../i18n';
import { formatDate } from '../utilities/formatDate';
import { formatMoney } from '../utilities/formatMoney';
import { scenarioLabel } from '../utilities/scenario';
import { statusLabel } from '../utilities/status';

export function OrderDetailPage({ orderId }: { orderId: string }) {
  const { data, error, retry } = useAsync(() => getOrder(orderId), [orderId]);
  const live = useOwnedOrderUpdates(orderId, data?.version, retry);
  const tracking = useAsync(() => data?.tracking?.endpoint ? getTracking(orderId) : Promise.resolve({ available: false, state: 'not_live' } as Tracking), [orderId, data?.tracking?.endpoint]);
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;

  const confirmProof = async () => {
    if (data.proof && window.confirm(t('order.proofAcceptConfirm'))) {
      await acceptProof(data.proof.id);
      retry();
    }
  };
  const dispute = async () => {
    if (!data.proof) return;
    const reason = window.prompt(t('order.proofDisputePrompt'));
    if (reason?.trim()) {
      await disputeProof(data.proof.id, reason.trim());
      retry();
    }
  };

  const trekNext = data.timeline.find(step => step.state === 'pending');
  const trekCustomerAction = data.proof?.canAccept || data.proof?.canDispute
    ? t('order.trek.reviewProof')
    : data.actions.manualQuoteAccept || data.actions.manualQuoteDecline
      ? t('order.trek.reviewQuote')
      : t('order.trek.noAction');
  const trekEvidence = data.proof?.submittedAt
    ? `${t('order.proofConfirmation')}: ${formatDate(data.proof.submittedAt)}`
    : data.completedAt
      ? formatDate(data.completedAt)
      : data.documents.length
        ? t('order.trek.documentsEvidence')
        : t('order.trek.noEvidence');

  return <div className="cos-stack cos-order-workspace">
    <button className="cos-back" onClick={() => navigate(paths.orders)}><Icon name="arrow-left" />{t('order.back')}</button>
    <header className="cos-order-heading">
      <div><span className="cos-eyebrow">{data.number} · {live.transport}</span><h1>{scenarioLabel(data.scenarioKey, data.scenario)}</h1></div>
      <OrderStatusBadge status={data.status} />
    </header>

    <section className="cos-order-summary" aria-labelledby="order-summary-title">
      <div><span className="cos-eyebrow" id="order-summary-title">{t('order.summary')}</span><h2>{statusLabel(data.status)}</h2><p>{t('order.summaryHelp')}</p></div>
      <div className="cos-order-summary-facts"><PaymentBadge settled={data.paymentStatus === 'paid'}>{t('order.payment')}: {statusLabel(data.paymentStatus)}</PaymentBadge>{data.total && <strong>{formatMoney(data.total, data.currency || 'NOK')}</strong>}<span>{formatDate(data.scheduledAt || data.createdAt)}</span></div>
    </section>

    <ContentCard className="cos-order-trek"><SectionHeader title={t('order.trek.title')} description={t('order.trek.help')} /><div className="cos-trek-grid"><section><span>{t('order.trek.happening')}</span><strong>{statusLabel(data.status)}</strong></section><section><span>{t('order.trek.next')}</span><strong>{trekNext ? statusLabel(trekNext.key) : t('order.trek.noNext')}</strong></section><section><span>{t('order.trek.customerMustDo')}</span><strong>{trekCustomerAction}</strong></section><section><span>{t('order.trek.completedEvidence')}</span><strong>{trekEvidence}</strong></section></div></ContentCard>

    <ContentCard className="cos-order-lifecycle"><SectionHeader title={t('order.lifecycle')} description={t('order.lifecycleHelp')} /><OrderTimeline status={data.status} /></ContentCard>

    <div className="cos-order-sections">
      <ContentCard><SectionHeader title={t('order.details')} /><dl className="cos-details"><MetadataRow label={t('order.number')} value={data.number} /><MetadataRow label={t('order.created')} value={formatDate(data.createdAt)} />{data.scheduledAt && <MetadataRow label={t('order.scheduled')} value={formatDate(data.scheduledAt)} />}</dl>{data.notes && <details className="cos-disclosure"><summary>{t('order.notes')}</summary><p>{data.notes}</p></details>}</ContentCard>

      <ContentCard><SectionHeader title={t('order.items')} />{data.items.length ? <ol className="cos-intake-list">{data.items.map((item, index) => <li key={`${item.title}-${index}`}><span>{index + 1}</span><div><strong>{item.title}</strong>{item.quantity ? <small>{t('order.quantity')}: {item.quantity}</small> : null}</div></li>)}</ol> : <EmptyState title={t('order.itemsEmptyTitle')} body={t('order.itemsEmptyBody')} />}</ContentCard>

      <ContentCard><SectionHeader title={t('order.tracking')} description={t('order.trackingHelp')} />{tracking.data?.available ? <div className="cos-inline-state is-success"><Icon name="location"/><div><strong>{t('order.trackingFresh')}</strong>{tracking.data.captured_at && <small>{formatDate(tracking.data.captured_at)}</small>}</div></div> : <div className="cos-inline-state"><Icon name="location"/><div><strong>{t('order.trackingNotAvailable')}</strong><small>{t('order.trackingUnavailable')}</small></div></div>}</ContentCard>

      <ContentCard><SectionHeader title={t('order.quotePayment')} />{data.quote ? <div className="cos-inline-state"><Icon name="receipt"/><div><strong>{formatMoney(data.quote.total, data.quote.currency || 'NOK')}</strong><small>{statusLabel(data.quote.status)}</small></div></div> : <p className="cos-muted-copy">{t('order.quoteEmpty')}</p>}<dl className="cos-details"><MetadataRow label={t('order.payment')} value={statusLabel(data.paymentStatus)} />{data.total && <MetadataRow label={t('order.amount')} value={formatMoney(data.total, data.currency || 'NOK')} accent />}</dl></ContentCard>

      <ContentCard className="cos-order-proof"><SectionHeader title={t('order.proofConfirmation')} description={t('order.proofHelp')} />{data.proof ? <div className="cos-stack-compact"><StatusBadge tone={data.proof.status === 'accepted' ? 'success' : 'warning'}>{statusLabel(data.proof.status)}</StatusBadge>{data.proof.submittedAt && <span className="cos-list-meta">{formatDate(data.proof.submittedAt)}</span>}<div className="cos-form-actions">{data.proof.canAccept && <ActionButton disabled={!navigator.onLine} onClick={confirmProof}>{t('order.proofAccept')}</ActionButton>}{data.proof.canDispute && <ActionButton variant="secondary" disabled={!navigator.onLine} onClick={dispute}>{t('order.proofDispute')}</ActionButton>}</div>{!navigator.onLine && <p className="cos-field-error" role="status">{t('order.offlineAction')}</p>}</div> : <div className="cos-inline-state"><Icon name="check"/><div><strong>{t('order.proofEmptyTitle')}</strong><small>{t('order.proofEmptyBody')}</small></div></div>}</ContentCard>

      <ContentCard><SectionHeader title={t('order.documents')} />{data.documents.length ? data.documents.map(document => <CompactListRow key={document.id} icon={<Icon name="document"/>} title={document.number} description={statusLabel(document.status)} meta={document.total ? formatMoney(document.total, document.currency || 'NOK') : formatDate(document.issuedAt)} />) : <p className="cos-muted-copy">{t('order.documentsEmpty')}</p>}</ContentCard>

      <ContentCard><SectionHeader title={t('order.support')} action={<ActionButton variant="secondary" onClick={() => navigate(paths.supportNew)}>{t('support.new')}</ActionButton>} />{data.supportTickets.length ? data.supportTickets.map(ticket => <CompactListRow key={ticket.id} icon={<Icon name="support"/>} title={ticket.subject} description={ticket.number} meta={formatDate(ticket.updatedAt)} onClick={() => navigate(`/account/support/${ticket.id}`)} />) : <p className="cos-muted-copy">{t('order.supportEmpty')}</p>}</ContentCard>
    </div>
  </div>;
}
