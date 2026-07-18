import type { ButtonHTMLAttributes, InputHTMLAttributes, ReactNode } from 'react';
import { Badge as CustomerBadge, Button as CustomerButton, Card as CustomerCard, Section as CustomerSection } from './design-system';
import { Icon } from './Icon';

export function CustomerPage({ children, className = '' }: { children: ReactNode; className?: string }) {
  return <main className={`cos-page ${className}`.trim()}>{children}</main>;
}

export function SectionHeader({ title, description, action }: { title: string; description?: string; action?: ReactNode }) {
  return <header className="cos-section-header"><div><h2>{title}</h2>{description && <p>{description}</p>}</div>{action}</header>;
}

export function HeroCard({ children, tone = 'default', className = '' }: { children: ReactNode; tone?: 'default'|'action'|'success'; className?: string }) {
  return <CustomerSection padding={0} className={`cos-hero-card is-${tone} ${className}`.trim()}>{children}</CustomerSection>;
}

export function ContentCard({ children, className = '', interactive = false }: { children: ReactNode; className?: string; interactive?: boolean }) {
  return <CustomerCard padding={0} className={`cos-content-card ${interactive ? 'is-interactive' : ''} ${className}`.trim()}>{children}</CustomerCard>;
}

export function CompactListRow({ icon, title, description, meta, badge, action, onClick }: { icon?: ReactNode; title: ReactNode; description?: ReactNode; meta?: ReactNode; badge?: ReactNode; action?: ReactNode; onClick?: () => void }) {
  const content = <><span className="cos-list-icon" aria-hidden="true">{icon}</span><span className="cos-list-copy"><strong>{title}</strong>{description && <span>{description}</span>}</span>{meta && <span className="cos-list-meta">{meta}</span>}{badge}{action ?? (onClick && <span className="cos-chevron" aria-hidden="true"><Icon name="chevron-right" /></span>)}</>;
  return onClick ? <button className="cos-compact-row" onClick={onClick}>{content}</button> : <div className="cos-compact-row">{content}</div>;
}

export function MetadataRow({ label, value, accent = false }: { label: string; value: ReactNode; accent?: boolean }) {
  return <div className="cos-metadata-row"><dt>{label}</dt><dd className={accent ? 'is-accent' : ''}>{value}</dd></div>;
}

export function StatusBadge({ children, tone = 'neutral' }: { children: ReactNode; tone?: 'neutral'|'success'|'warning'|'danger'|'info' }) {
  const variant = tone === 'danger' ? 'error' : tone;
  return <CustomerBadge variant={variant} label={children} className={`cos-status-badge is-${tone}`} />;
}

export function PaymentBadge({ children, settled = false }: { children: ReactNode; settled?: boolean }) {
  return <StatusBadge tone={settled ? 'success' : 'warning'}>{children}</StatusBadge>;
}

export function ActionButton({ variant = 'secondary', busy = false, children, className = '', ...props }: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary'|'secondary'|'ghost'|'danger'; busy?: boolean }) {
  const label = typeof children === 'string' ? children : 'Action';
  return <CustomerButton
    label={label}
    variant={variant === 'danger' ? 'destructive' : variant}
    type={props.type}
    name={props.name}
    value={props.value}
    form={props.form}
    onClick={props.onClick}
    isDisabled={props.disabled}
    isLoading={busy}
    aria-busy={busy || undefined}
    className={`cos-action is-${variant} ${className}`.trim()}
  >{children}</CustomerButton>;
}

export function SegmentedControl<T extends string>({ value, options, onChange, label }: { value: T; options: { value: T; label: string }[]; onChange: (value: T) => void; label: string }) {
  return <div className="cos-segments" role="group" aria-label={label}>{options.map(option => <button key={option.value} aria-pressed={option.value === value} className={option.value === value ? 'is-active' : ''} onClick={() => onChange(option.value)}>{option.label}</button>)}</div>;
}

export function SearchField({ label, ...props }: InputHTMLAttributes<HTMLInputElement> & { label: string }) {
  return <label className="cos-search">
    <span className="cos-sr-only">{label}</span>
    <span className="cos-search-glow" aria-hidden="true" />
    <span className="cos-search-control">
      <svg className="cos-search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5" /><path d="m16 16 4 4" /></svg>
      <input type="search" aria-label={label} {...props} />
      <span className="cos-search-filter" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4" /></svg></span>
      <kbd aria-hidden="true">/</kbd>
    </span>
  </label>;
}

export function ServiceCard({ icon, title, description, meta, state, action }: { icon: ReactNode; title: string; description: string; meta: ReactNode; state?: ReactNode; action: ReactNode }) {
  return <article className="cos-service-card"><div className="cos-service-icon" aria-hidden="true">{icon}</div><div className="cos-service-copy"><h2>{title}</h2><p>{description}</p></div><div className="cos-service-meta">{meta}{state}</div>{action}</article>;
}

export function IdentityCard({ initial, avatarUrl, name, email, details }: { initial: string; avatarUrl?: string | null; name: string; email?: string; details?: ReactNode }) {
  return <section className="cos-identity-card"><div className="cos-avatar" aria-hidden="true">{avatarUrl ? <img src={avatarUrl} alt="" /> : initial}</div><div><span className="cos-eyebrow">BiKuBe ID</span><h2>{name}</h2>{email && <p>{email}</p>}{details}</div></section>;
}

export function CapabilityCard({ icon, title, description, state, action }: { icon?: ReactNode; title: string; description: string; state?: ReactNode; action?: ReactNode }) {
  return <article className="cos-capability-card"><span className="cos-capability-icon" aria-hidden="true">{icon}</span><div><h3>{title}</h3><p>{description}</p>{state}</div>{action}</article>;
}

export function SecurityFeatureCard(props: Parameters<typeof CapabilityCard>[0]) {
  return <CapabilityCard {...props} />;
}

export function SessionCard({ title, detail, current, action }: { title: string; detail?: ReactNode; current?: ReactNode; action?: ReactNode }) {
  return <article className="cos-session-card"><span className="cos-device-icon" aria-hidden="true"><Icon name="devices" /></span><div><h3>{title}</h3>{detail && <p>{detail}</p>}{current}</div>{action}</article>;
}
