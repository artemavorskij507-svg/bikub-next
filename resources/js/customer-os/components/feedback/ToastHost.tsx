import { useNotifications } from '../../app/NotificationProvider';
import { navigate } from '../../app/routes';
import { t } from '../../i18n';

/**
 * Global, shared Customer OS notification toast host.
 *
 * Mounted once at the app root (inside NotificationProvider). Shows support
 * replies (and any future realtime notifications) on every Customer OS route.
 *
 * Accessibility:
 * - region is aria-live=polite so screen readers announce new toasts;
 * - toasts are keyboard-focusable buttons that open the exact ticket;
 * - auto-dismiss is visual only; focus/ESC dismiss keeps control with the user;
 * - respects reduced-motion (handled in scoped CSS via [data-reduced-motion]).
 */
export function ToastHost() {
  const { toasts, dismissToast, markNotificationRead } = useNotifications();

  if (toasts.length === 0) return null;

  const open = (ticketId: number, href: string, notificationId: string | null) => {
    if (notificationId) void markNotificationRead(notificationId);
    dismissToast(`toast-${ticketId}`);
    navigate(href);
  };

  return (
    <div className="cos-toast-host" role="region" aria-label={t('notifications.toasts')} aria-live="polite">
      {toasts.map(toast => (
        <article key={toast.id} className="cos-toast" data-toast>
          <span className="cos-toast-icon" aria-hidden="true">💬</span>
          <div className="cos-toast-body">
            <strong>{t('notifications.supportReplyTitle')}</strong>
            <p>{toast.body}</p>
            <small>{toast.ticketNumber}</small>
          </div>
          <div className="cos-toast-actions">
            <button
              type="button"
              className="cos-toast-open"
              onClick={() => open(toast.ticketId, toast.href, toast.notificationId)}
            >
              {t('support.open')}
            </button>
            <button
              type="button"
              className="cos-toast-dismiss"
              aria-label={t('support.dismiss')}
              onClick={() => dismissToast(toast.id)}
            >
              ×
            </button>
          </div>
        </article>
      ))}
    </div>
  );
}
