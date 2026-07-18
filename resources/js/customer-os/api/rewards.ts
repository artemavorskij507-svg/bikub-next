import { api } from './client';

export type RewardLedgerEntry = {
  id: number;
  type: string;
  delta: number;
  reason: string | null;
  createdAt: string | null;
};

export type RewardBonus = {
  id: number;
  name: string;
  points: number;
  status: string;
  createdAt: string | null;
};

export type RewardReferral = {
  code: string;
  link: string;
  uses: number;
  referees: Array<{ id: number; status: string; createdAt: string | null }>;
};

export type RewardCoupon = {
  id: number;
  uuid: string;
  title: string;
  store: string | null;
  status: string;
  expiresAt: string | null;
};

export type RewardBenefit = {
  activated: boolean;
  catalog: Array<{
    key: string;
    name: string;
    pointsCost: number;
    kind: string | null;
    percentageBps: number | null;
    amountOre: number | null;
    capOre: number | null;
  }>;
  balance: number;
  entitlements: Array<{ id: number; benefitKey: string; status: string; createdAt: string | null }>;
};

export type RewardsData = {
  capabilities: { referrals: boolean; coupons: boolean; benefits: boolean; loyalty: boolean; bonus: boolean };
  balance: number;
  pending: number;
  total: number;
  lifetime: { earned: number; spent: number; expired: number };
  ledger: RewardLedgerEntry[];
  bonuses: RewardBonus[];
  referral: RewardReferral | null;
  coupons: RewardCoupon[];
  benefits: RewardBenefit | null;
  disclaimers: { loyalty: string; referral: string; coupon: string };
};

export const getRewards = () => api<RewardsData>('/account/api/rewards/api');
