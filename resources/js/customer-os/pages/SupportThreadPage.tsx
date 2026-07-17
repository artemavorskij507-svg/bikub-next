import { useCallback, useEffect, useRef, useState } from 'react';
import { getSupportTicket, replyToSupportTicket, type SupportTicketDetail } from '../api/support';
import { navigate, paths } from '../app/routes';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, ContentCard, StatusBadge } from '../components/shared/ProductUI';
import { t } from '../i18n';
import { formatDate } from '../utilities/formatDate';
import { statusLabel } from '../utilities/status';
import { useNotificationSound } from '../utilities/notificationSound';
import { useNotifications } from '../app/NotificationProvider';

const SUPPORT_REPLY_EVENT = 'SupportReplyCreated.v1';
const FALLBACK_POLL_MS = 15000;

type ConnectionState = 'live' | 'reconnecting' | 'offline';

export function SupportThreadPage({ ticketId }: { ticketId: string }) {
  const [ticket, setTicket] = useState<SupportTicketDetail | null>(null);
  const [error, setError] = useState(false);
  const [body, setBody] = useState('');
  const [sending, setSending] = useState(false);
  const [sendError, setSendError] = useState('');
  const [notice, setNotice] = useState('');
  const [connection, setConnection] = useState<ConnectionState>('live');
  const latestMessageId = useRef<number | null>(null);
  const threadEnd = useRef<HTMLDivElement | null>(null);
  const atBottom = useRef(true);
  const sound = useNotificationSound();
  const { markNotificationRead } = useNotifications();
  const ticketIdNum = Number(ticketId);

  const refresh = useCallback(async () => {
    try {
      const next = await getSupportTicket(ticketId);
      const latest = next.messages.length ? next.messages[next.messages.length - 1] : undefined;
      latestMessageId.current = latest?.id ?? 0;
      setTicket(next);
      setError(false);
    } catch {
      setError(true);
    }
  }, [ticketId]);

  // Initial load + guarded fallback polling (realtime is authoritative; see below).
  useEffect(() => {
    setTicket(null);
    latestMessageId.current = null;
    void refresh();
    const poll = () => {
      if (document.visibilityState === 'visible' && connection !== 'offline') void refresh();
    };
    const timer = window.setInterval(poll, FALLBACK_POLL_MS);
    document.addEventListener('visibilitychange', poll);
    return () => {
      window.clearInterval(timer);
      document.removeEventListener('visibilitychange', poll);
    };
  }, [refresh, connection]);

  // Realtime: subscribe to the customer's private channel for this ticket's replies.
  useEffect(() => {
    const echo = window.Echo;
    if (!echo) {
      setConnection('offline');
      return;
    }
    const channel = echo.private(`user.${window.BI_KUBE_VIEWER_ID ?? ''}`);
    channel.listen(SUPPORT_REPLY_EVENT, (payload: unknown) => {
      const event = payload as {
        ticket_id: number;
        message_id: number;
        preview: string;
        notification_id: string | null;
      };
      if (event.ticket_id !== ticketIdNum) return;
      if (latestMessageId.current !== null && event.message_id <= latestMessageId.current) return;
      if (event.notification_id) void markNotificationRead(event.notification_id);
      void refresh();
      if (!atBottom.current) {
        setNotice(t('support.newReply'));
        sound.play();
      } else {
        sound.play();
      }
    });

    const conn = echo.connector?.pusher?.connection;
    const onState = (states: { previous: string; current: string }) => {
      if (states.current === 'connected') setConnection('live');
      else if (states.current === 'connecting' || states.current === 'unavailable') setConnection('reconnecting');
      else if (states.current === 'disconnected' || states.current === 'failed') setConnection('offline');
    };
    conn?.bind('state_change', onState);
    const connState = (conn as unknown as { state?: string } | undefined)?.state;
    if (connState === 'connected') setConnection('live');

    return () => {
      echo.leave(`user.${window.BI_KUBE_VIEWER_ID ?? ''}`);
    };
  }, [ticketIdNum, refresh, markNotificationRead, sound]);

  useEffect(() => {
    threadEnd.current?.scrollIntoView({ block: 'nearest' });
  }, [ticket?.messages.length]);

  if (error && !ticket) return <ErrorState retry={() => void refresh()} />;
  if (!ticket) return <LoadingState />;

  const onScroll = () => {
    const el = threadEnd.current;
    if (!el) return;
    atBottom.current = el.getBoundingClientRect().bottom - window.innerHeight < 80;
  };

  const reply = async (event: React.FormEvent) => {
    event.preventDefault();
    if (!body.trim()) return;
    setSending(true);
    setSendError('');
    try {
      const message = await replyToSupportTicket(ticketId, body.trim());
      latestMessageId.current = message.id;
      setBody('');
      await refresh();
    } catch {
      setSendError(t('error.body'));
    } finally {
      setSending(false);
    }
  };

  const statusLabelText =
    connection === 'live' ? t('support.liveConnected')
      : connection === 'reconnecting' ? t('support.reconnecting')
        : t('support.offlineRetrying');

  return <div className="cos-stack">
    <button className="cos-back" onClick={() => navigate(paths.support)}>← {t('back')}</button>
    <PageHeader eyebrow={ticket.number} title={ticket.subject}><StatusBadge tone={ticket.status === 'resolved' || ticket.status === 'closed' ? 'success' : 'info'}>{statusLabel(ticket.status)}</StatusBadge></PageHeader>
    <div className="cos-support-tools">
      <span className={`cos-live-dot cos-live-${connection}`} aria-hidden="true" />
      <span>{statusLabelText}</span>
      <span className="cos-notif-icon" title={t('support.notificationsEnabled')} aria-hidden="true">🔔</span>
    </div>
    {notice && <div className="cos-support-notice" role="status"><span>{notice}</span><button aria-label={t('support.dismiss')} onClick={() => setNotice('')}>×</button></div>}
    <ContentCard className="cos-thread-wrap" aria-live="polite">
      <div className="cos-thread" onScroll={onScroll}>{ticket.messages.map(message => <article className={`cos-message ${message.author === 'customer' ? 'is-customer' : ''}`} key={message.id}><small>{message.author === 'customer' ? t('support.you') : t('support.team')} · {formatDate(message.createdAt)}</small><p>{message.body}</p></article>)}<div ref={threadEnd} /></div>
    </ContentCard>
    {ticket.canReply ? <form className="cos-form cos-support-composer" onSubmit={reply}><label className="cos-composer-field"><span>{t('support.reply')}</span><textarea value={body} onChange={event => setBody(event.target.value)} required rows={3} /></label>{sendError && <p className="cos-form-error" role="alert">{sendError}</p>}<div className="cos-composer-actions"><small>{t('support.team')}</small><ActionButton variant="primary" busy={sending} disabled={sending || !body.trim()}>{t('support.send')}</ActionButton></div></form> : <p className="cos-alert">{t('support.closed')}</p>}
  </div>;
}
