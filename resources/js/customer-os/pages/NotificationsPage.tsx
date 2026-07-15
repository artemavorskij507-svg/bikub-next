import { useState } from 'react';
import { getNotifications, markNotificationRead, type NotificationItem } from '../api/notifications';
import { useAsync } from '../hooks/useAsync';
import { LoadingState } from '../components/feedback/LoadingState';
import { ErrorState } from '../components/feedback/ErrorState';
import { EmptyState } from '../components/feedback/EmptyState';
import { PageHeader } from '../components/shared/PageHeader';
import { ActionButton, CompactListRow, ContentCard, StatusBadge } from '../components/shared/ProductUI';
import { formatDate } from '../utilities/formatDate';
import { getLocale, t } from '../i18n';

const categoryIcon = (category:string) => category.includes('security') ? '⌾' : category.includes('order') ? '◇' : category.includes('support') ? '?' : '•';
export function NotificationsPage() {
  const {data,error,retry}=useAsync(getNotifications), [items,setItems]=useState<NotificationItem[]|null>(null);
  if(error)return <ErrorState retry={retry}/>;
  if(!data)return <LoadingState/>;
  const list=items??data.items;
  return <div className="cos-stack"><PageHeader title={t('notifications.title')} />
    {list.length ? <ContentCard className="cos-notification-list">{list.map(item => {
      const title=item.legacyFallback?t('notifications.fallbackTitle'):item.title;
      const body=item.legacyFallback?t('notifications.fallbackBody'):item.body;
      const read=async()=>{const result=await markNotificationRead(item.id);setItems(list.map(entry=>entry.id===item.id?{...entry,readAt:result.readAt}:entry));window.dispatchEvent(new CustomEvent('customer:notifications',{detail:result.unreadCount}));};
      return <CompactListRow key={item.id} icon={categoryIcon(item.category)} title={<>{!item.readAt&&<span className="cos-unread-dot" aria-hidden="true"/>} {title}</>} description={body} meta={formatDate(item.createdAt,getLocale())} badge={<StatusBadge>{t(`notificationCategory.${item.category}` as keyof typeof import('../i18n/en').default)}</StatusBadge>} action={<span className="cos-row-actions">{item.href&&<a className="cos-link" href={item.href}>{t('actions.open')}</a>}{!item.readAt&&<ActionButton variant="ghost" onClick={read}>{t('notifications.markRead')}</ActionButton>}</span>} />;
    })}</ContentCard> : <EmptyState title={t('notifications.emptyTitle')} body={t('notifications.emptyBody')} />}
  </div>;
}
