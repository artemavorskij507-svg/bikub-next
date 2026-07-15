import type { ReactNode, SVGProps } from 'react';

export type IconName = 'arrow-left' | 'chevron-right' | 'box' | 'card' | 'check' | 'clock' | 'document' | 'eye' | 'eye-off' | 'history' | 'key' | 'location' | 'lock' | 'passkey' | 'receipt' | 'shield' | 'support' | 'user-check' | 'devices' | 'bell' | 'home' | 'plus' | 'user';

const paths: Record<IconName, ReactNode> = {
  'arrow-left': <><path d="m15 18-6-6 6-6"/><path d="M9 12h10"/></>,
  'chevron-right': <path d="m9 18 6-6-6-6"/>,
  box: <><path d="m21 8-9 5-9-5"/><path d="m3 8 9-5 9 5v8l-9 5-9-5Z"/><path d="M12 13v8"/></>,
  card: <><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19"/></>,
  check: <path d="m5 12 4 4L19 6"/>,
  clock: <><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></>,
  document: <><path d="M6 2.5h8l4 4V21H6Z"/><path d="M14 2.5V7h4M9 12h6M9 16h6"/></>,
  eye: <><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/></>,
  'eye-off': <><path d="m3 3 18 18M10.5 6.2A10 10 0 0 1 12 6c6 0 9.5 6 9.5 6a15 15 0 0 1-2.1 2.8M6.2 6.2C3.8 7.8 2.5 12 2.5 12s3.5 6 9.5 6a9 9 0 0 0 3-.5"/></>,
  history: <><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></>,
  key: <><circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l2 2M14 9l2 2"/></>,
  location: <><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></>,
  lock: <><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></>,
  passkey: <><circle cx="8" cy="15" r="3.5"/><path d="m11 13 8-8M15 9l2 2M17 7l2 2"/><path d="M7 15h2"/></>,
  receipt: <><path d="M5 3v18l3-2 4 2 4-2 3 2V3l-3 2-4-2-4 2Z"/><path d="M9 9h6M9 13h6"/></>,
  shield: <><path d="M12 2.5 20 6v5c0 5-3.4 8.5-8 10.5C7.4 19.5 4 16 4 11V6Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></>,
  support: <><circle cx="12" cy="12" r="9"/><path d="M9.7 9a2.5 2.5 0 1 1 3.3 2.4c-.7.3-1 1-1 1.6M12 17h.01"/></>,
  'user-check': <><circle cx="9" cy="8" r="4"/><path d="M2.5 21a7 7 0 0 1 13 0M16 11l2 2 4-4"/></>,
  devices: <><rect x="3" y="4" width="14" height="11" rx="2"/><path d="M8 20h4M10 15v5"/><rect x="17" y="9" width="4" height="10" rx="1"/></>,
  bell: <><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></>,
  home: <><path d="m3 11 9-8 9 8"/><path d="M5 10v11h14V10M9 21v-7h6v7"/></>,
  plus: <path d="M12 5v14M5 12h14"/>,
  user: <><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></>,
};

export function Icon({ name, ...props }: { name: IconName } & SVGProps<SVGSVGElement>) {
  return <svg {...props} className={`cos-icon ${props.className || ''}`.trim()} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden={props['aria-label'] ? undefined : true}>{paths[name]}</svg>;
}
