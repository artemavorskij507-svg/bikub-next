import { api } from './client';

export type ProviderReadiness = {selected:string;enabled:boolean;externalRequestsEnabled:boolean;credentialsAvailable:boolean};
export type MethodReadiness = {
  configPresent: boolean;
  accountReady: boolean;
  sandboxReady: boolean;
  productionReady: boolean;
  missingExactItems: string[];
};
export type PaymentProviders = Record<'card'|'vipps'|'applePay'|'googlePay', MethodReadiness>;
export type PaymentMethodsData = {providers: PaymentProviders; methods: never[]; canAddMethod: false};
export type PaymentItem={id:number;number:string;status:string;amount:string;currency:string|null;createdAt:string|null;orderNumber:string|null};
export type FinanceData={provider:ProviderReadiness;summary:{documentCount:number;paymentCount:number};recentDocuments:import('./documents').DocumentItem[];payments:PaymentItem[]};
export const getFinance=()=>api<FinanceData>('/account/api/finance');
export const getPaymentMethods=()=>api<PaymentMethodsData>('/account/api/payment-methods');
