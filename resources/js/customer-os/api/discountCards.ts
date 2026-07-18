import { api, jsonBody } from './client';

export type DiscountCard = {
  id: number;
  storeName: string;
  cardLabel: string | null;
  cardNumber: string | null;
  barcode: string | null;
  note: string | null;
  hasImage: boolean;
  imageUrl: string | null;
  createdAt: string | null;
};

export type DiscountCardsResponse = { cards: DiscountCard[] };

export const getDiscountCards = () => api<DiscountCardsResponse>('/account/api/discount-cards');

export async function createDiscountCard(form: FormData) {
  const res = await fetch('/account/api/discount-cards', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '' },
    body: form,
  });
  if (!res.ok) throw new Error('upload_failed');
  const payload = await res.json();
  return payload.data as DiscountCard;
}

export const deleteDiscountCard = (id: number) =>
  api<{ deleted: boolean }>(`/account/api/discount-cards/${id}`, { method: 'DELETE' });
