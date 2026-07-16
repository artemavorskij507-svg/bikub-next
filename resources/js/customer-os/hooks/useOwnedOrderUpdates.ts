import { useEffect, useRef, useState } from 'react';

export const POLL_INTERVAL_MS = 15_000;

type EchoChannel = { listen: (event: string, callback: (payload: unknown) => void) => EchoChannel };
type EchoConnection = {
  bind: (event: 'state_change', callback: (state: { previous: string; current: string }) => void) => void;
  unbind: (event: 'state_change', callback: (state: { previous: string; current: string }) => void) => void;
};
type EchoClient = {
  private: (channel: string) => EchoChannel;
  leave: (channel: string) => void;
  connector?: { pusher?: { connection?: EchoConnection } };
};

declare global { interface Window { Echo?: EchoClient } }

/** Reverb is authoritative; visibility-aware polling runs only if it is unavailable. */
export function useOwnedOrderUpdates(orderIds: readonly string[] | string, version: string | undefined, refetch: () => void) {
  const lastVersion = useRef(version);
  const refetchRef = useRef(refetch);
  const [transport, setTransport] = useState<'reverb' | 'polling'>('polling');
  const orderKey = (Array.isArray(orderIds) ? orderIds : [orderIds]).filter(Boolean).join(',');

  useEffect(() => { lastVersion.current = version; }, [version]);
  useEffect(() => { refetchRef.current = refetch; }, [refetch]);
  useEffect(() => {
    const ids = orderKey ? orderKey.split(',') : [];
    if (!ids.length) return;

    let active = true;
    let timer: number | undefined;
    let queued = false;
    let connectedOnce = false;
    const refetchOnce = () => {
      if (!active || queued) return;
      queued = true;
      queueMicrotask(() => {
        queued = false;
        if (active) refetchRef.current();
      });
    };
    const poll = () => {
      if (navigator.onLine && !document.hidden) refetchOnce();
    };
    const startPolling = () => {
      timer = window.setInterval(poll, POLL_INTERVAL_MS);
      document.addEventListener('visibilitychange', poll);
      window.addEventListener('online', poll);
    };

    const echo = window.Echo;
    const channels = ids.map(id => `order.${id}`);
    const connection = echo?.connector?.pusher?.connection;
    const onStateChange = ({ previous, current }: { previous: string; current: string }) => {
      if (current !== 'connected') return;
      if (connectedOnce && previous !== 'connected') refetchOnce();
      connectedOnce = true;
    };

    if (echo) {
      try {
        channels.forEach(channel => echo.private(channel).listen('.OrderStatusChanged.v1', refetchOnce));
        connection?.bind('state_change', onStateChange);
        setTransport('reverb');
      } catch {
        startPolling();
        setTransport('polling');
      }
    } else {
      startPolling();
      setTransport('polling');
    }

    return () => {
      active = false;
      window.clearInterval(timer);
      document.removeEventListener('visibilitychange', poll);
      window.removeEventListener('online', poll);
      connection?.unbind('state_change', onStateChange);
      channels.forEach(channel => echo?.leave(channel));
    };
  }, [orderKey]);

  return { transport, lastVersion: lastVersion.current };
}
