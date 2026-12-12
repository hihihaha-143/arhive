import type { ButtonHTMLAttributes } from 'react'

interface Props extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: 'default' | 'primary'
}

export function Button({ variant = 'default', className = '', ...rest }: Props) {
  const base = variant === 'primary' ? 'btn btn--primary' : 'btn'
  return <button className={`${base} ${className}`.trim()} {...rest} />
}
