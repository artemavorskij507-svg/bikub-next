import { useCallback, useEffect, useRef, useState } from 'react';
import { getSupportTicket, replyToSupportTicket, type SupportTicketDetail } from '../api/support';
import { navigate, paths } from '../app/routes';
import { ErrorState } from '../components/feedback/ErrorState';
import { LoadingState } from '../components/feedback/LoadingState';
import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, ContentCard, StatusBadge } from '../components/shared/ProductUI';
import { t } from '../i18n';
import { formatDate } from '../utilities/formatDate';
import { statusLabel } from '../utilities/status';
import { useSupportSounds } from '../utilities/supportSound';

const SUPPORT_POLL_MS = 3000;
export function SupportThreadPage({ ticketId }: { ticketId: string }) {
  const [ticket,setTicket] = useState<SupportTicketDetail|null>(null), [error,setError] = useState(false), [body,setBody] = useState(''), [sending,setSending] = useState(false), [sendError,setSendError] = useState(''), [notice,setNotice] = useState('');
  const latestMessageId = useRef<number|null>(null), threadEnd = useRef<HTMLDivElement|null>(null);
  const { enabled,toggle,playReceive,playSend } = useSupportSounds();
  const refresh = useCallback(async (notify=false) => { try { const next=await getSupportTicket(ticketId), latest=next.messages.length ? next.messages[next.messages.length-1] : undefined, changed=notify&&latestMessageId.current!==null&&Boolean(latest&&latest.id>latestMessageId.current); if(changed&&latest){playReceive(t('support.newReply'),latest.body);setNotice(t('support.newReply'));} latestMessageId.current=latest?.id??0;setTicket(next);setError(false); } catch { setError(true); } },[ticketId,playReceive]);
  useEffect(()=>{setTicket(null);latestMessageId.current=null;void refresh();const poll=()=>{if(document.visibilityState==='visible')void refresh(true)};const timer=window.setInterval(poll,SUPPORT_POLL_MS);document.addEventListener('visibilitychange',poll);return()=>{window.clearInterval(timer);document.removeEventListener('visibilitychange',poll)}},[refresh]);
  useEffect(()=>threadEnd.current?.scrollIntoView({block:'nearest'}),[ticket?.messages.length]);
  if(error&&!ticket)return <ErrorState retry={()=>void refresh()}/>;
  if(!ticket)return <LoadingState/>;
  const reply=async(event:React.FormEvent)=>{event.preventDefault();if(!body.trim())return;setSending(true);setSendError('');try{const message=await replyToSupportTicket(ticketId,body.trim());latestMessageId.current=message.id;playSend();setBody('');await refresh()}catch{setSendError(t('error.body'))}finally{setSending(false)}};
  return <div className="cos-stack">
    <button className="cos-back" onClick={()=>navigate(paths.support)}>← {t('back')}</button>
    <PageHeader eyebrow={ticket.number} title={ticket.subject}><StatusBadge tone={ticket.status==='resolved'||ticket.status==='closed'?'success':'info'}>{statusLabel(ticket.status)}</StatusBadge></PageHeader>
    <div className="cos-support-tools"><span>{t('support.refreshing')}</span><button className="cos-secondary" aria-pressed={enabled} onClick={toggle}>{enabled?t('support.soundOn'):t('support.soundOff')}</button></div>
    {notice&&<div className="cos-support-notice" role="status"><span>{notice}</span><button aria-label={t('support.dismiss')} onClick={()=>setNotice('')}>×</button></div>}
    <ContentCard className="cos-thread" aria-live="polite">{ticket.messages.map(message=><article className={`cos-message ${message.author==='customer'?'is-customer':''}`} key={message.id}><small>{message.author==='customer'?t('support.you'):t('support.team')} · {formatDate(message.createdAt)}</small><p>{message.body}</p></article>)}<div ref={threadEnd}/></ContentCard>
    {ticket.canReply ? <form className="cos-form cos-support-composer" onSubmit={reply}><label className="cos-composer-field"><span>{t('support.reply')}</span><textarea value={body} onChange={event=>setBody(event.target.value)} required rows={3}/></label>{sendError&&<p className="cos-form-error" role="alert">{sendError}</p>}<div className="cos-composer-actions"><small>{t('support.team')}</small><ActionButton variant="primary" busy={sending} disabled={sending||!body.trim()}>{t('support.send')}</ActionButton></div></form> : <p className="cos-alert">{t('support.closed')}</p>}
  </div>;
}
