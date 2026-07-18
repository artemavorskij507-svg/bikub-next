import { navigate, paths } from '../../app/routes';
import { t } from '../../i18n';
import { Icon } from '../shared/Icon';
import type { Viewer } from '../../types/api';

export function AppHeader({ viewer }: { viewer?: Viewer }) {
  const unread = viewer?.unreadNotifications ?? 0;
  return (
    <header className='cos-mobile-head'>
      <button className='cos-brand' onClick={() => navigate(paths.dashboard)}><span>B</span>BiKuBe</button>
      <button className='cos-header-notifications' onClick={() => navigate(paths.notifications)} aria-label={t('nav.notifications')}>
        <Icon name='bell' />
        {unread > 0 && <i className='cos-bell-badge' aria-hidden='true'>{unread > 99 ? '99+' : unread}</i>}
      </button>
    </header>
  );
}
