import{navigate,paths}from'../../app/routes';import{t}from'../../i18n';
const items=[[paths.dashboard,'⌂','nav.home'],[paths.orders,'▤','nav.orders'],[paths.newOrder,'＋','nav.newOrder'],[paths.support,'?','nav.support'],[paths.profile,'◉','nav.profile']]as const;
const isActive=(path:string,target:string)=>target===paths.dashboard?path===target:path===target||path.startsWith(target+'/');
export function MobileNavigation({path}:{path:string}){return <nav className='cos-mobile-nav' aria-label={t('navigation.label')}>{items.map(([p,icon,key])=><button key={p} className={isActive(path,p)?'active':''} aria-current={isActive(path,p)?'page':undefined} onClick={()=>navigate(p)}><span aria-hidden='true'>{icon}</span>{t(key)}</button>)}</nav>}
