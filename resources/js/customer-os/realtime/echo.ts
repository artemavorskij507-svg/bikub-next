import Echo from 'laravel-echo';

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
 * Reads only public, non-secret client configuration from Vite env vars.
 * No GPS, payment, or internal payloads are ever sent over the socket from here.
 * If the client is already present or config is missing, it is a safe no-op so
 * the SPA transparently falls back to the polling layer in useOwnedOrderUpdates.
 */
export function initCustomerEcho(): void {
  if (typeof window === 'undefined' || window.Echo) return;

  const { key, host, port, scheme, appId } = readEnv();
  if (!key || !host) return;

  const useTLS = (scheme ?? 'https') === 'https';
  const resolvedPort = port ? Number(port) : useTLS ? 443 : 80;

  window.Echo = new Echo({
    broadcaster: 'reverb',
    key,
    appId,
    wsHost: host,
    wsPort: resolvedPort,
    wssPort: resolvedPort,
    forceTLS: useTLS,
    scheme,
    disableStats: true,
    enabledTransports: ['ws', 'wss'],
  }) as any;
}
