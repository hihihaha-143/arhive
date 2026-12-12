import { useState, type FormEvent } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'
import { errorMessage } from '../api/types'
import { Alert } from '../components/Alert'
import { Button } from '../components/Button'
import { Field } from '../components/Field'

export function LoginPage() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const from = (location.state as { from?: string } | null)?.from ?? '/'

  const [email, setEmail] = useState('demo@example.com')
  const [password, setPassword] = useState('password123')
  const [errors, setErrors] = useState<{ email?: string; password?: string }>({})
  const [serverError, setServerError] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  async function onSubmit(event: FormEvent) {
    event.preventDefault()

    const next: { email?: string; password?: string } = {}
    if (!email.includes('@')) next.email = 'Нужен email'
    if (password.length < 8) next.password = 'Минимум 8 символов'
    setErrors(next)
    if (Object.keys(next).length > 0) return

    setLoading(true)
    setServerError(null)
    try {
      await login(email, password)
      navigate(from, { replace: true })
    } catch (error) {
      setServerError(errorMessage(error))
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="auth">
      <h1>Вход</h1>
      <p className="lead">Демо-пользователь уже вписан: demo@example.com / password123</p>

      {serverError && <Alert>{serverError}</Alert>}

      <form className="form" onSubmit={onSubmit} noValidate>
        <Field
          label="Email"
          type="email"
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          error={errors.email}
          autoComplete="email"
        />
        <Field
          label="Пароль"
          type="password"
          value={password}
          onChange={(event) => setPassword(event.target.value)}
          error={errors.password}
          autoComplete="current-password"
        />
        <Button variant="primary" type="submit" disabled={loading}>
          {loading ? 'Входим…' : 'Войти'}
        </Button>
      </form>

      <p className="lead">
        <Link to="/">← На главную</Link>
      </p>
    </div>
  )
}
