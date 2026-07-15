import { getSupportTickets } from '../api/support';
import { navigate, paths } from '../app/routes';
import { EmptyState } from '../components/feedback/EmptyState';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, CompactListRow, ContentCard, StatusBadge } from '../components/shared/ProductUI';
import { useAsync } from '../hooks/useAsync';
import { t } from '../i18n';
import { formatDate } from '../utilities/formatDate';
import { statusLabel } from '../utilities/status';

export function SupportPage() {
  const { data, error, retry } = useAsync(getSupportTickets);
  if (error) return <ErrorState retry={retry} />;
  if (!data) return <LoadingState />;
  return <div className="cos-stack">
    <PageHeader title={t('support.title')}><ActionButton variant="primary" onClick={() => navigate(paths.supportNew)}>{t('support.new')}</ActionButton></PageHeader>
    <ContentCard>{data.length ? data.map(ticket => <CompactListRow key={ticket.id} icon="?" title={ticket.subject} description={ticket.number} meta={formatDate(ticket.updatedAt)} badge={<StatusBadge tone={ticket.status === 'resolved' || ticket.status === 'closed' ? 'success' : 'info'}>{statusLabel(ticket.status)}</StatusBadge>} onClick={() => navigate(`/account/support/${ticket.id}`)} />) : <EmptyState title={t('support.noTickets')} action={<button className="cos-link" onClick={() => navigate(paths.supportNew)}>{t('support.new')}</button>} />}</ContentCard>
  </div>;
}
