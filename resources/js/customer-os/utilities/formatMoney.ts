export const formatMoney=(value?:string|null,currency='NOK',locale='nb')=>value?new Intl.NumberFormat(locale,{style:'currency',currency}).format(Number(value)):'';
