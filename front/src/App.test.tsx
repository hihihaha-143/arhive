import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import App from './App'
import { AuthProvider } from './auth/AuthContext'

beforeEach(() => {
  vi.stubGlobal(
    'fetch',
    vi.fn(async () => ({
      ok: true,
      status: 200,
      text: async () => '{"ok":true}',
    })),
  )
})

function renderApp(path = '/') {
  return render(
    <MemoryRouter initialEntries={[path]}>
      <AuthProvider>
        <App />
      </AuthProvider>
    </MemoryRouter>,
  )
}

describe('App', () => {
  it('открывает главную страницу', () => {
    renderApp('/')
    expect(screen.getByText('Всё на месте')).toBeInTheDocument()
  })

  it('открывает вторую страницу по адресу', () => {
    renderApp('/second')
    expect(screen.getByText('Вторая страница работает')).toBeInTheDocument()
  })

  it('показывает форму входа', () => {
    renderApp('/login')
    expect(screen.getByText('Вход')).toBeInTheDocument()
    expect(screen.getByLabelText('Email')).toBeInTheDocument()
  })
})
