import { api, jsonBody } from './client';
import type { OrderSummary, OrderDetail, Tracking } from '../types/order';

export const getOrders = () => api<OrderSummary[]>('/account/api/orders');
export const getOrder = (id: string) => api<OrderDetail>('/account/api/orders/' + encodeURIComponent(id));
export const getTracking = (id: string) => api<Tracking>('/account/api/orders/' + encodeURIComponent(id) + '/tracking');
export const acceptProof = (proofId: number, note = '') => api<unknown>('/account/api/completion-proofs/' + proofId + '/accept', { method: 'POST', body: jsonBody({ note }) });
export const disputeProof = (proofId: number, reason: string) => api<unknown>('/account/api/completion-proofs/' + proofId + '/dispute', { method: 'POST', body: jsonBody({ reason }) });
