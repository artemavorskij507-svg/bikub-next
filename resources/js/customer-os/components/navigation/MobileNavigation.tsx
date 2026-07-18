import { useEffect, useState } from 'react';
import { navigate, paths } from '../../app/routes';
import { t } from '../../i18n';
import { Icon, type IconName } from '../shared/Icon';

const items: Array<[string, IconName, string]> = [
  [paths.dashboard, 'home', 'nav.home'], [paths.orders, 'box', 'nav.orders'], [paths.newOrder, 'plus', 'nav.newOrder'], [paths.support, 'support', 'nav.support'], [paths.profile, 'user', 'nav.profile'],
];
const accountChildren: ReadonlySet<string> = new Set([paths.moneyDocuments, paths.notifications, paths.rewards, paths.discountCards, paths.settings, paths.security]);
const isActive = (path: string, target: string) => target === paths.dashboard
  ? path === target
  : target === paths.profile
    ? path === target || path.startsWith(`${target}/`) || accountChildren.has(path)
    : path === target || path.startsWith(`${target}/`);

export function MobileNavigation({ path }: { path: string }) {
  const [isMobile, setIsMobile] = useState(() => window.matchMedia('(max-width: 700px)').matches);
  useEffect(() => {
    const media = window.matchMedia('(max-width: 700px)');
    const update = () => setIsMobile(media.matches);
    media.addEventListener('change', update);
    return () => media.removeEventListener('change', update);
  }, []);
  return <nav className="cos-mobile-nav" aria-label={t('navigation.label')}>{items.map(([route, icon, key]) => {
    const active = isActive(path, route);
    return <button key={route} className={active ? 'active' : ''} aria-current={isMobile && active ? 'page' : undefined} onClick={() => navigate(route)}><span><Icon name={icon} /></span>{t(key as any)}</button>;
  })}</nav>;
}
