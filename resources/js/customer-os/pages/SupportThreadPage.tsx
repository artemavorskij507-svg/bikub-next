import{useCallback,useEffect,useRef,useState}from'react';
import{getSupportTicket,replyToSupportTicket,type SupportTicketDetail}from'../api/support';
import{navigate,paths}from'../app/routes';
import{ErrorState}from'../components/feedback/ErrorState';
import{LoadingState}from'../components/feedback/LoadingState';
import{PageHeader}from'../components/shared/PageHeader';
import{Surface}from'../components/shared/Surface';
import{t}from'../i18n';
import{formatDate}from'../utilities/formatDate';
import{statusLabel}from'../utilities/status';
import{useSupportSounds}from'../utilities/supportSound';

const SUPPORT_POLL_MS=5000;
export function SupportThreadPage({ticketId}:{ticketId:string}){
 const[ticket,setTicket]=useState<SupportTicketDetail|null>(null),[error,setError]=useState(false),[body,setBody]=useState(''),[sending,setSending]=useState(false),[sendError,setSendError]=useState('');
 const latestMessageId=useRef<number|null>(null),threadEnd=useRef<HTMLDivElement|null>(null),{enabled,toggle,playReceive,playSend}=useSupportSounds();
 const refresh=useCallback(async(notify=false)=>{try{const next=await getSupportTicket(ticketId),latest=next.messages.at(-1)?.id??0;if(notify&&latestMessageId.current!==null&&latest>latestMessageId.current)playReceive();latestMessageId.current=latest;setTicket(next);setError(false)}catch{setError(true)}},[ticketId,playReceive]);
 useEffect(()=>{setTicket(null);latestMessageId.current=null;void refresh();const poll=()=>{if(document.visibilityState==='visible')void refresh(true)};const timer=window.setInterval(poll,SUPPORT_POLL_MS);document.addEventListener('visibilitychange',poll);return()=>{window.clearInterval(timer);document.removeEventListener('visibilitychange',poll)}},[refresh]);
 useEffect(()=>threadEnd.current?.scrollIntoView({block:'nearest'}),[ticket?.messages.length]);
 if(error&&!ticket)return <ErrorState retry={()=>void refresh()}/>;
 if(!ticket)return <LoadingState/>;
 const reply=async(e:React.FormEvent)=>{e.preventDefault();if(!body.trim())return;setSending(true);setSendError('');try{const message=await replyToSupportTicket(ticketId,body.trim());latestMessageId.current=message.id;playSend();setBody('');await refresh()}catch{setSendError(t('error.body'))}finally{setSending(false)}};
 return <div className='cos-stack'>
  <button className='cos-back' onClick={()=>navigate(paths.support)}>← {t('back')}</button>
  <PageHeader eyebrow={ticket.number} title={ticket.subject}>
   <div className='cos-support-tools'><span>{t('support.refreshing')}</span><button className='cos-secondary' type='button' aria-pressed={enabled} onClick={()=>void toggle()}>{enabled?t('support.soundOn'):t('support.soundOff')}</button><span className={'cos-status s-'+ticket.status}>{statusLabel(ticket.status)}</span></div>
  </PageHeader>
  <Surface><div className='cos-thread'>{ticket.messages.map(message=><article className={'cos-message '+(message.author==='customer'?'is-customer':'is-support')} key={message.id}><small>{message.author==='customer'?t('support.you'):t('support.team')} · {formatDate(message.createdAt)}</small><p>{message.body}</p></article>)}<div ref={threadEnd}/></div></Surface>
  <Surface>{ticket.canReply?<form className='cos-form' onSubmit={reply}><label>{t('support.reply')}<textarea required rows={5} maxLength={10000} value={body} onChange={e=>setBody(e.target.value)}/></label>{sendError&&<p role='alert' className='cos-form-error'>{sendError}</p>}<button className='cos-primary' disabled={sending}>{sending?t('form.sending'):t('support.reply')}</button></form>:<p>{t('support.closed')}</p>}</Surface>
 </div>
}
