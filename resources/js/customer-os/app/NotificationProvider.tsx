import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ReactNode,
} from 'react';
import { getBootstrap } from '../api/bootstrap';
import type { Bootstrap, Viewer } from '../types/api';
import { useNotificationSound } from '../utilities/notificationSound';
import { t } from '../i18n';

export type SupportReplyEvent = {
  version: string;
  notification_type: 'support_reply';
  customer_id: number;
  ticket_id: number;
  ticket_number: string;
  message_id: number;
  preview: string;
  sender_type: string;
  created_at: string;
  destination_url: string;
  notification_id: string | null;
};

export type ToastItem = {
  id: string;
  title: string;
  body: string;
  ticketNumber: string;
  href: string;
  createdAt: string;
  ticketId: number;
  notificationId: string | null;
};

type ConnectionState = 'connecting' | 'live' | 'reconnecting' | 'offline';

type NotificationContextValue = {
  toasts: ToastItem[];
  dismissToast: (id: string) => void;
  connection: ConnectionState;
  sound: ReturnType<typeof useNotificationSound>;
  markNotificationRead: (notificationId: string) => Promise<void>;
  refetchUnread: () => Promise<void>;
};

const NotificationContext = createContext<NotificationContextValue | null>(null);

// A leading dot tells Laravel Echo this is the exact broadcastAs() event name,
// without its default App\\Events namespace prefix.
const SUPPORT_REPLY_EVENT = '.SupportReplyCreated.v1';
const TOAST_TTL_MS = 9000;
const MAX_TOASTS = 4;

export function NotificationProvider({ viewer, children }: { viewer: Viewer; children: ReactNode }) {
  const [toasts, setToasts] = useState<ToastItem[]>([]);
  const [connection, setConnection] = useState<ConnectionState>('connecting');
  const sound = useNotificationSound();
  const soundRef = useRef(sound);
  soundRef.current = sound;
  const seenMessageIds = useRef<Set<number>>(new Set());
  const echoRef = useRef<typeof window.Echo | undefined>(undefined);

  const dispatchBadge = useCallback((count: number) => {
    window.dispatchEvent(new CustomEvent<number>('customer:notifications', { detail: count }));
  }, []);

  const refetchUnread = useCallback(async () => {
    try {
      const boot: Bootstrap = await getBootstrap();
      dispatchBadge(boot.viewer.unreadNotifications);
    } catch {
      /* non-fatal */
    }
  }, [dispatchBadge]);

  const markNotificationRead = useCallback(
    async (notificationId: string) => {
      if (!notificationId) return;
      try {
        const res = await fetch(`/account/api/notifications/${notificationId}/read`, {
          method: 'POST',
          headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          credentials: 'same-origin',
        });
        const payload = await res.json().catch(() => null);
        if (payload?.data?.unreadCount != null) {
          dispatchBadge(payload.data.unreadCount);
        } else {
          await refetchUnread();
        }
      } catch {
        /* non-fatal */
      }
    },
    [dispatchBadge, refetchUnread],
  );

  const pushToast = useCallback(
    (event: SupportReplyEvent) => {
      if (seenMessageIds.current.has(event.message_id)) return;
      seenMessageIds.current.add(event.message_id);

      const item: ToastItem = {
        id: `toast-${event.message_id}-${Date.now()}`,
        title: t('notifications.supportReplyTitle'),
        body: event.preview,
        ticketNumber: event.ticket_number,
        href: event.destination_url,
        createdAt: event.created_at,
        ticketId: event.ticket_id,
        notificationId: event.notification_id,
      };

      setToasts(current => [item, ...current].slice(0, MAX_TOASTS));

      // Sound only after the user explicitly enabled it (no autoplay on load).
      soundRef.current.play();

      // Keep the sidebar badge truthful without a full refetch storm.
      void refetchUnread();
    },
    [refetchUnread],
  );

  const dismissToast = useCallback((id: string) => {
    setToasts(current => current.filter(t => t.id !== id));
  }, []);

  useEffect(() => {
    const echo = window.Echo;
    if (!echo) {
      setConnection('offline');
      return;
    }
    echoRef.current = echo;
    const channel = echo.private(`user.${viewer.id}`);
    setConnection('connecting');

    channel.listen(SUPPORT_REPLY_EVENT, (payload: unknown) => {
      const event = payload as SupportReplyEvent;
      if (event.customer_id !== viewer.id) return;
      pushToast(event);
    });

    const connection = echo.connector?.pusher?.connection;
    const onState = (states: { previous: string; current: string }) => {
      if (states.current === 'connected') {
        setConnection('live');
      } else if (states.current === 'connecting' || states.current === 'unavailable') {
        setConnection('reconnecting');
      } else if (states.current === 'disconnected' || states.current === 'failed') {
        setConnection('offline');
      }
    };
    connection?.bind('state_change', onState);
    const connState = (connection as unknown as { state?: string } | undefined)?.state;
    if (connState === 'connected') setConnection('live');

    const onOnline = () => setConnection(c => (c === 'offline' ? 'reconnecting' : c));
    const onOffline = () => setConnection('offline');
    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);

    return () => {
      window.removeEventListener('online', onOnline);
      window.removeEventListener('offline', onOffline);
      echo.leave(`user.${viewer.id}`);
    };
  }, [viewer.id, pushToast]);

  // Auto-dismiss toasts; respects reduced-motion via CSS only (no JS timer reliance for a11y).
  useEffect(() => {
    if (toasts.length === 0) return;
    const timers = toasts.map(t =>
      window.setTimeout(() => dismissToast(t.id), TOAST_TTL_MS),
    );
    return () => timers.forEach(clearTimeout);
  }, [toasts, dismissToast]);

  const value = useMemo<NotificationContextValue>(
    () => ({ toasts, dismissToast, connection, sound, markNotificationRead, refetchUnread }),
    [toasts, dismissToast, connection, sound, markNotificationRead, refetchUnread],
  );

  return <NotificationContext.Provider value={value}>{children}</NotificationContext.Provider>;
}

export function useNotifications(): NotificationContextValue {
  const ctx = useContext(NotificationContext);
  if (!ctx) throw new Error('useNotifications must be used within NotificationProvider');
  return ctx;
}
