import type { ReactNode } from 'react'

export function Alert({ variant = 'error', children }: { variant?: 'error' | 'ok'; children: ReactNode }) {
  return (
    <p className={variant === 'ok' ? 'alert alert--ok' : 'alert'} role="alert">
      {children}
    </p>
  )
}
