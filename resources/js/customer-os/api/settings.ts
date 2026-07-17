import { api, jsonBody } from './client';
export type Settings={locale:string;locales:Record<string,string>;editable:{locale:boolean};preferences:{email:boolean;sms:boolean;push:boolean;marketing:boolean;sound:boolean};unavailable:string[];push?:{publicKey:string|null;available:boolean;subscribed:boolean}};
export const getSettings=()=>api<Settings>('/account/api/settings');
export const updateSettings=(locale:string, preferences:Record<string,boolean>={})=>api<Settings>('/account/api/settings',{method:'PATCH',body:jsonBody({locale,...preferences})});
