import { api } from './client';

export type RewardsSummary = {
  availablePoints: number;
  pendingEarningPoints: number;
  reservedRedemptionPoints: number;
  expiringPoints: number;
  nextExpiryAt: string | null;
  debtPoints: number;
};

export type RewardEarningHistory = {
  id: string;
  orderNumber: string | null;
  state: string;
  pointsAwarded: number;
  pointsRemaining: number;
  maturesAt: string | null;
  expiresAt: string | null;
  createdAt: string | null;
};

export type RewardRedemptionHistory = {
  id: string;
  orderNumber: string | null;
  status: string;
  requestedPoints: number;
  allocatedPoints: number;
  allocations: Array<{ grantId: string | null; points: number; sequence: number }>;
  createdAt: string | null;
};

export type RewardReversalHistory = {
  id: number;
  orderNumber: string | null;
  scope: string;
  pointsReversed: number;
  debtPointsCreated: number;
  createdAt: string | null;
};

export type RewardsData = {
  capabilities: {
    policy: { program: boolean; earning: boolean; redemption: boolean; referrals: boolean };
    customerRedemption: false;
  };
  summary: RewardsSummary;
  earningHistory: RewardEarningHistory[];
  redemptionHistory: RewardRedemptionHistory[];
  reversalHistory: RewardReversalHistory[];
};

export const getRewards = () => api<RewardsData>('/account/api/rewards/api');
