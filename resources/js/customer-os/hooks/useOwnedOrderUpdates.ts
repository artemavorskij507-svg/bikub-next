import { useEffect, useRef, useState } from 'react';

export const POLL_INTERVAL_MS = 15_000;

type EchoChannel = { listen: (event: string, callback: (payload: unknown) => void) => EchoChannel };
type EchoClient = { private: (channel: string) => EchoChannel; leave: (channel: string) => void };

declare global { interface Window { Echo?: EchoClient } }

/** Reverb/Echo when the client is present; visibility-aware polling is correctness fallback. */
export function useOwnedOrderUpdates(orderId: string, version: string | undefined, refetch: () => void) {
  const lastVersion = useRef(version);
  const [transport, setTransport] = useState<'reverb'|'polling'>('polling');

  useEffect(() => { lastVersion.current = version; }, [version]);
  useEffect(() => {
    let timer: number | undefined;
    let active = true;
    const channelName = `order.${orderId}`;
    const schedule = () => {
      window.clearInterval(timer);
      timer = window.setInterval(() => {
        if (active && navigator.onLine && !document.hidden) refetch();
      }, POLL_INTERVAL_MS);
    };
    const onVisibleOrOnline = () => {
      if (navigator.onLine && !document.hidden) refetch();
    };

    if (window.Echo) {
      try {
        setTransport('reverb');
        window.Echo.private(channelName).listen('.OrderStatusChanged.v1', () => refetch());
      } catch {
        // Realtime subscription failed; polling fallback still covers updates.
        setTransport('polling');
        window.Echo = undefined;
      }
    } else {
      setTransport('polling');
    }
    schedule();
    document.addEventListener('visibilitychange', onVisibleOrOnline);
    window.addEventListener('online', onVisibleOrOnline);
    return () => {
      active = false;
      window.clearInterval(timer);
      document.removeEventListener('visibilitychange', onVisibleOrOnline);
      window.removeEventListener('online', onVisibleOrOnline);
      window.Echo?.leave(channelName);
    };
  }, [orderId, refetch]);

  return { transport, lastVersion: lastVersion.current };
}
