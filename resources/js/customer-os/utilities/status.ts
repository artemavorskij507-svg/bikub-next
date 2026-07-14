import{t}from'../i18n';export const isActiveStatus=(s:string)=>!['completed','cancelled'].includes(s);export const statusLabel=(s?:string|null)=>t(('status.'+(s||'unknown')) as any);
