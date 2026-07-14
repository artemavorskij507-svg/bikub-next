import{api}from'./client';export type Rewards={state:'inactive'|'read_only';wallet:null;capabilities:Record<string,boolean>};export const getRewards=()=>api<Rewards>('/account/api/rewards');
