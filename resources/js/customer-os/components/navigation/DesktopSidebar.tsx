import { useEffect, useState } from 'react';
import { navigate, paths } from '../../app/routes';
import { t } from '../../i18n';
import type { Viewer } from '../../types/api';

const main = [[paths.dashboard, 'nav.home'], [paths.orders, 'nav.orders'], [paths.moneyDocuments, 'nav.moneyDocuments'], [paths.support, 'nav.support']] as const;
const account = [[paths.profile, 'nav.profile'], [paths.notifications, 'nav.notifications'], [paths.rewards, 'nav.rewards'], [paths.discountCards, 'nav.discountCards'], [paths.settings, 'nav.settings'], [paths.security, 'nav.security']] as const;
const moneyAliases = new Set(['/account/finance', '/account/documents', '/account/payment-methods', '/account/billing']);

const isActive = (path: string, target: string) => target === paths.dashboard
  ? path === target
  : target === paths.moneyDocuments
    ? path === target || moneyAliases.has(path)
    : path === target || path.startsWith(`${target}/`);

export function DesktopSidebar({ path, viewer }: { path: string; viewer: Viewer }) {
  const [isDesktop, setIsDesktop] = useState(() => window.matchMedia('(min-width: 701px)').matches);

  useEffect(() => {
    const media = window.matchMedia('(min-width: 701px)');
    const update = () => setIsDesktop(media.matches);
    media.addEventListener('change', update);
    return () => media.removeEventListener('change', update);
  }, []);

  const item = ([route, key]: readonly [string, any]) => {
    const active = isActive(path, route);
    return <button key={route} className={active ? 'active' : ''} aria-current={isDesktop && active ? 'page' : undefined} onClick={() => navigate(route)}>{t(key)}{route === paths.notifications && viewer.unreadNotifications > 0 ? <i>{viewer.unreadNotifications}</i> : null}</button>;
  };

  return <aside className="cos-sidebar"><button className="cos-brand" onClick={() => navigate(paths.dashboard)}><span>B</span>BiKuBe</button><nav>{main.map(item)}<button className="cos-new" onClick={() => navigate(paths.newOrder)}>＋ {t('nav.newOrder')}</button><div className="cos-nav-divider" />{account.map(item)}</nav><button className="cos-user" onClick={() => navigate(paths.profile)}><span>{viewer.initial}</span><div><b>{viewer.name}</b><small>{viewer.locale.toUpperCase()}</small></div></button></aside>;
}
