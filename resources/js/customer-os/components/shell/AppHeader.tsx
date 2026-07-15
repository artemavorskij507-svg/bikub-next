import { navigate, paths } from '../../app/routes';
import { t } from '../../i18n';
import { Icon } from '../shared/Icon';
export function AppHeader(){return <header className='cos-mobile-head'><button className='cos-brand' onClick={()=>navigate(paths.dashboard)}><span>B</span>BiKuBe</button><button className='cos-header-notifications' onClick={()=>navigate(paths.notifications)} aria-label={t('nav.notifications')}><Icon name='bell'/></button></header>}
