import type { OrderSummary } from '../../types/order';
import { navigate } from '../../app/routes';
import { formatDate } from '../../utilities/formatDate';
import { formatMoney } from '../../utilities/formatMoney';
import { scenarioLabel } from '../../utilities/scenario';
import { statusLabel } from '../../utilities/status';
import { t } from '../../i18n';
import { PaymentBadge } from '../shared/ProductUI';
import { OrderStatusBadge } from './OrderStatusBadge';

const serviceIcon = (scenario?: string | null) => scenario?.includes('moving') ? '↗' : scenario?.includes('grocery') ? '▦' : scenario?.includes('bulky') ? '▣' : scenario?.includes('errand') ? '✓' : '◇';

export function OrderCard({ order }: { order: OrderSummary }) {
  return <button className="cos-order-card" onClick={() => navigate(`/account/orders/${order.id}`)} aria-label={`${scenarioLabel(order.scenarioKey, order.scenario)} ${order.number}`}>
    <span className="cos-list-icon" aria-hidden="true">{serviceIcon(order.scenarioKey)}</span>
    <span className="cos-list-copy">
      <span className="cos-order-number">{order.number}</span>
      <strong>{scenarioLabel(order.scenarioKey, order.scenario)}</strong>
      <span>{formatDate(order.createdAt)}</span>
    </span>
    <span className="cos-order-state"><OrderStatusBadge status={order.status} /></span>
    <PaymentBadge settled={order.paymentStatus === 'paid'}>{t('order.payment')}: {statusLabel(order.paymentStatus)}</PaymentBadge>
    <span className="cos-order-amount">{order.total ? formatMoney(order.total, order.currency || 'NOK') : '—'}</span>
    <span className="cos-chevron" aria-hidden="true">›</span>
  </button>;
}
