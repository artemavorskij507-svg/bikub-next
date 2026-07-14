export const formatDate=(value?:string|null,locale='nb')=>value?new Intl.DateTimeFormat(locale,{dateStyle:'medium'}).format(new Date(value)):'';
