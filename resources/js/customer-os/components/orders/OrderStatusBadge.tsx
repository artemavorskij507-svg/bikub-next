import{statusLabel}from'../../utilities/status';export function OrderStatusBadge({status}:{status:string}){return <span className={'cos-status s-'+status}>{statusLabel(status)}</span>}
