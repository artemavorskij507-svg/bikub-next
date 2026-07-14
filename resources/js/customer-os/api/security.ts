import { api, jsonBody } from './client';

export type Passkey = { id: number; name: string; authenticator: string | null; lastUsedAt: string | null; createdAt: string | null };
export type CustomerSession = { id: string; device: string | null; lastActiveAt: string | null; current: boolean }; export type SecurityEvent = { type: string; device: string | null; createdAt: string | null }; export type Security = { emailVerified: boolean; passwordChange: boolean; twoFactor: { enabled: boolean; confirmed: boolean }; passkeys: Passkey[]; sessionManagement: boolean; sessions: CustomerSession[]; loginHistory: boolean; history: SecurityEvent[] };

const csrf = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
async function request<T>(path: string, method = 'GET', body?: unknown): Promise<T> {
  const response = await fetch(path, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(method !== 'GET' ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() } : {}) }, body: body === undefined ? undefined : JSON.stringify(body) });
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(payload.message || 'request_failed');
  return payload as T;
}

export const getSecurity = () => api<Security>('/account/api/security');
export const updatePassword = (current_password: string, password: string, password_confirmation: string) => api<{ updated: boolean }>('/account/api/security/password', { method: 'PUT', body: jsonBody({ current_password, password, password_confirmation }) });
export const revokeSession = (id: string, password: string) => request(`/account/api/security/sessions/${id}`, 'DELETE', { password });
export const revokeOtherSessions = (password: string) => request('/account/api/security/sessions', 'DELETE', { password });

export const confirmPassword = (password: string) => request('/user/confirm-password', 'POST', { password });
export const enableTwoFactor = () => request('/user/two-factor-authentication', 'POST');
export const confirmTwoFactor = (code: string) => request('/user/confirmed-two-factor-authentication', 'POST', { code });
export const disableTwoFactor = () => request('/user/two-factor-authentication', 'DELETE');
export const regenerateRecoveryCodes = () => request('/user/two-factor-recovery-codes', 'POST');
export const getRecoveryCodes = () => request<string[]>('/user/two-factor-recovery-codes');
export const getQrCode = () => request<{ svg: string }>('/user/two-factor-qr-code');
export const getTwoFactorSecret = () => request<{ secretKey: string }>('/user/two-factor-secret-key');
export const removePasskey = (id: number) => request(`/user/passkeys/${id}`, 'DELETE');
