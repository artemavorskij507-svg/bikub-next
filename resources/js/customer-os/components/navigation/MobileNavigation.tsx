import { navigate, paths } from '../../app/routes';
import { t } from '../../i18n';
import { Icon, type IconName } from '../shared/Icon';
const items:Array<[string,IconName,string]>=[[paths.dashboard,'home','nav.home'],[paths.orders,'box','nav.orders'],[paths.newOrder,'plus','nav.newOrder'],[paths.support,'support','nav.support'],[paths.profile,'user','nav.profile']];
const isActive=(path:string,target:string)=>target===paths.dashboard?path===target:path===target||path.startsWith(target+'/');
export function MobileNavigation({path}:{path:string}){return <nav className='cos-mobile-nav' aria-label={t('navigation.label')}>{items.map(([p,icon,key])=><button key={p} className={isActive(path,p)?'active':''} aria-current={isActive(path,p)?'page':undefined} onClick={()=>navigate(p)}><span><Icon name={icon}/></span>{t(key as any)}</button>)}</nav>}
