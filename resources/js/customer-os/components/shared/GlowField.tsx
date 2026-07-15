import { useId, type InputHTMLAttributes } from 'react';
import { TextInput } from './design-system';
import type { TextInputStatus } from './design-system';

export type GlowFieldState = 'idle' | 'success' | 'error' | 'loading';

/**
 * Accessible BiKuBe adaptation of the Uiverse glowing-input pattern.
 * Visual inspiration: Uiverse.io community input patterns (MIT License).
 */
export function GlowField({
  label,
  state = 'idle',
  message,
  className = '',
  id,
  value,
  onChange,
  type,
  disabled,
  required,
  name,
  placeholder,
}: InputHTMLAttributes<HTMLInputElement> & {
  label: string;
  state?: GlowFieldState;
  message?: string;
}) {
  const generatedId = useId();
  const inputId = id ?? generatedId;
  const status: TextInputStatus | undefined = state === 'idle' || state === 'loading'
    ? undefined
    : { type: state, message };

  return <div className={`cos-glow-field is-${state} ${className}`.trim()}>
    <TextInput
      className="cos-glow-field__control"
      label={label}
      isLabelHidden
      value={String(value ?? '')}
      type={type === 'password' ? 'password' : type === 'email' ? 'email' : 'text'}
      htmlName={name}
      placeholder={placeholder ?? ' '}
      isDisabled={disabled}
      isRequired={required}
      isLoading={state === 'loading'}
      status={status}
      aria-invalid={state === 'error' || undefined}
      aria-busy={state === 'loading' || undefined}
      onChange={(_, event) => onChange?.(event)}
      width="100%"
      id={inputId}
    />
    <label className="cos-glow-field__floating-label" htmlFor={inputId}>{label}</label>
    <span className="cos-glow-field__halo" aria-hidden="true" />
  </div>;
}
