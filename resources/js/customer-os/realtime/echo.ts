import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

type ReverbEnv = {
  key?: string;
  host?: string;
  port?: string | number;
  scheme?: string;
  appId?: string;
};

function readEnv(): ReverbEnv {
  const env = (import.meta as any).env as Record<string, string | undefined>;
  return {
    key: env.VITE_REVERB_APP_KEY,
    host: env.VITE_REVERB_HOST,
    port: env.VITE_REVERB_PORT,
    scheme: env.VITE_REVERB_SCHEME,
    appId: env.VITE_REVERB_APP_ID,
  };
}

/**
 * Initializes the Reverb (Laravel Echo) WebSocket client for the Customer OS.
 * Reads ONLY public, non-secret client configuration from Vite env vars.
 * No GPS, payment, or internal payloads are sent over the socket from here.
 *
 * Reverb speaks the Pusher WebSocket protocol, so we pass pusher-js as the
 * underlying client via the capital-P "Pusher" option (laravel-echo v2
 * instantiates it as `new Pusher(key, options)`). The lowercase "client"
 * option would be assigned as the raw class and break .subscribe(), so we use
 * "Pusher". appId falls back to the public Reverb app id when the VITE_ var is
 * absent (it is a non-secret public value).
 * CRITICAL: this must never throw — if config is missing or the client fails
 * to construct, we silently no-op and let the SPA's polling fallback
 * (useOwnedOrderUpdates) handle realtime.
 */
export function initCustomerEcho(): void {
  if (typeof window === 'undefined' || window.Echo) return;

  try {
    const { key, host, port, scheme, appId } = readEnv();
    if (!key || !host) return;

    const useTLS = (scheme ?? 'https') === 'https';
    const resolvedPort = port ? Number(port) : useTLS ? 443 : 80;

    window.Echo = new Echo({
      broadcaster: 'reverb',
      key,
      appId: appId ?? '877895',
      wsHost: host,
      wsPort: resolvedPort,
      wssPort: resolvedPort,
      forceTLS: useTLS,
      scheme,
      disableStats: true,
      enabledTransports: ['ws', 'wss'],
      Pusher,
    }) as any;
  } catch {
    window.Echo = undefined;
  }
}
