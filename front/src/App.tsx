import { useEffect, useState } from 'react'
import { Link, NavLink, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth/AuthContext'
import { ProtectedRoute } from './auth/ProtectedRoute'
import { Button } from './components/Button'
import { HomePage } from './pages/HomePage'
import { LoginPage } from './pages/LoginPage'
import { PrivatePage } from './pages/PrivatePage'
import { SecondPage } from './pages/SecondPage'

type Theme = 'light' | 'dark'

export default function App() {
  const { user } = useAuth()
  const [theme, setTheme] = useState<Theme>(() => {
    const saved = localStorage.getItem('theme')
    if (saved === 'light' || saved === 'dark') return saved
    return matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
  })

  useEffect(() => {
    document.documentElement.dataset.theme = theme
    localStorage.setItem('theme', theme)
  }, [theme])

  return (
    <div className="app">
      <header className="header">
        <div className="container header__inner">
          <Link className="logo" to="/">
            base
          </Link>

          <nav className="nav">
            <NavLink to="/" end>
              Главная
            </NavLink>
            <NavLink to="/second">Вторая</NavLink>
            <NavLink to="/private">Закрытая</NavLink>
          </nav>

          <span className="header__spacer" />

          {user ? (
            <span className="badge badge--ok">{user.name}</span>
          ) : (
            <Link className="btn" to="/login">
              Войти
            </Link>
          )}

          <Button onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')}>
            {theme === 'dark' ? 'Светлая' : 'Тёмная'}
          </Button>
        </div>
      </header>

      <main className="main">
        <div className="container">
          <Routes>
            <Route path="/" element={<HomePage />} />
            <Route path="/second" element={<SecondPage />} />
            <Route path="/login" element={<LoginPage />} />
            <Route
              path="/private"
              element={
                <ProtectedRoute>
                  <PrivatePage />
                </ProtectedRoute>
              }
            />
          </Routes>
        </div>
      </main>

      <footer className="footer">
        <div className="container">React + Laravel · база готова</div>
      </footer>
    </div>
  )
}
