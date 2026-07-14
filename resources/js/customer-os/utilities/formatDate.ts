import{getLocale}from'../i18n';export const formatDate=(value?:string|null,locale=getLocale())=>value?new Intl.DateTimeFormat(locale,{dateStyle:'medium'}).format(new Date(value)):'';
