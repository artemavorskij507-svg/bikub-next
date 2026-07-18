import { api, jsonBody } from './client';

export type Profile = {
  name: string;
  email: string;
  emailVerified: boolean;
  phone: string | null;
  phoneVerified: boolean;
  locale: string;
  memberSince: string | null;
  initial: string;
  hasAvatar: boolean;
  avatarUrl: string | null;
  editable: { name: boolean; email: boolean; phone: boolean };
  unavailable: string[];
};

export type PhoneRequest = {
  sent: boolean;
  phone: string;
  pending: boolean;
  expiresIn: number;
  resendAfter: number;
};

export const getProfile = () => api<Profile>('/account/api/profile');
export const updateProfile = (name: string) => api<Profile>('/account/api/profile', { method: 'PATCH', body: jsonBody({ name }) });
export const uploadAvatar = (avatar: File) => {
  const body = new FormData();
  body.append('avatar', avatar);
  return api<{ hasAvatar: boolean; avatarUrl: string }>('/account/api/profile/avatar', { method: 'POST', body });
};
export const requestPhoneVerification = (phone: string) => api<PhoneRequest>('/account/api/profile/phone/request', { method: 'POST', body: jsonBody({ phone }) });
export const confirmPhoneVerification = (code: string) => api<{ phone: string; phoneVerified: boolean; pending: boolean }>('/account/api/profile/phone/confirm', { method: 'POST', body: jsonBody({ code }) });
